import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import {
  artists,
  comments,
  configure,
  favorites,
  notes,
  pools,
  posts,
  tags,
  threads,
  users,
  wiki,
  YandeError,
} from '../dist/index.js';

const readFixture = (name) =>
  JSON.parse(readFileSync(new URL(`../../tests/fixtures/${name}`, import.meta.url), 'utf8'));

const postFixtures = readFixture('post.json');
const tagFixtures = readFixture('tag.json');

/**
 * Build a fetch that records calls and serves the given route table.
 *
 * A route value of type string is returned verbatim, anything else is
 * JSON-encoded, which lets the tests exercise the HTML fallback path.
 */
function fakeFetch(routes, calls = []) {
  return async (url) => {
    const parsed = new URL(String(url));
    calls.push({ url: parsed, path: parsed.pathname });

    const payload = routes[parsed.pathname];
    if (payload === undefined) {
      throw new Error(`unexpected path in test: ${parsed.pathname}`);
    }

    const body = typeof payload === 'string' ? payload : JSON.stringify(payload);
    return new Response(body, {
      status: 200,
      headers: { 'content-type': 'application/json' },
    });
  };
}

const routes = {
  '/post.json': postFixtures,
  '/tag.json': tagFixtures,
  '/tag/related.json': { cat: [{ name: 'neko', type: 'general' }] },
  '/artist.json': [{ id: 7, name: 'some_artist', alias_id: null, group_id: null, urls: '' }],
  '/comment.json': [{ id: 11, post_id: 1273284, body: 'nice', creator: 'moonian' }],
  '/pool.json': [{ id: 20, name: 'Fortune_Arterial_Chronicle', post_count: 115 }],
  '/pool/show.json': { id: 20, name: 'Fortune_Arterial_Chronicle', posts: [postFixtures[0]] },
  '/wiki.json': [{ id: 344, title: '&love', body: 'text' }],
  '/note.json': [{ id: 5, post_id: 1273284, body: 'translation' }],
  '/note/search.json': [{ id: 5, body: 'translation' }],
  '/note/history.json': [{ id: 5, version: 2, body: 'translation' }],
  '/user.json': [{ id: 1, name: 'moonian' }],
  '/forum.json': [{ id: 9, title: 'topic', body: '', parent_id: null }],
  '/favorite/list_users.json': { favorited_users: '' },
};

/**
 * Point the modules at a fake fetch serving the given routes.
 *
 * @param overrides - route overrides for the current test
 * @returns the recorded calls and a helper returning the last one
 */
function setup(overrides = {}) {
  const calls = [];
  configure({ endpoint: 'https://yande.re', fetch: fakeFetch({ ...routes, ...overrides }, calls) });
  return { calls, last: () => calls[calls.length - 1] };
}

test('posts.index maps post fields', async () => {
  const { last } = setup();
  const result = await posts.index(1);

  assert.equal(result.data.length, 3);
  assert.equal(result.message, '');

  const first = result.data[0];
  assert.equal(first.id, '1273284');
  assert.equal(first.show, 'https://yande.re/post/show/1273284');
  assert.equal(first.thumb, postFixtures[0].preview_url);
  assert.equal(first.large, postFixtures[0].file_url);
  assert.equal(first.sample, postFixtures[0].sample_url);
  assert.equal(first.score, 22);
  assert.equal(first.width, 3960);
  assert.equal(first.fileExt, 'jpg');
  assert.equal(
    first.alt,
    'Rating: Safe Score: 22 Tags: asian_clothes crossover dress kuonji_alice mahou_tsukai_no_yoru neko no_bra rover_(female) tagme wuthering_waves User: moonian',
  );

  assert.equal(last().path, '/post.json');
  assert.equal(last().url.searchParams.get('page'), '1');
  assert.equal(last().url.searchParams.get('limit'), '40');
});

test('posts.list builds query params', async () => {
  const { last } = setup();

  await posts.list({ tags: 'cat', page: 2, limit: 10 });
  assert.equal(last().url.searchParams.get('tags'), 'cat');
  assert.equal(last().url.searchParams.get('page'), '2');
  assert.equal(last().url.searchParams.get('limit'), '10');

  await posts.list({ tags: 'cat', apiVersion: 2, includeTags: true, includePools: true });
  assert.equal(last().url.searchParams.get('api_version'), '2');
  assert.equal(last().url.searchParams.get('include_tags'), '1');
  assert.equal(last().url.searchParams.get('include_pools'), '1');
});

test('posts.get queries by id meta tag', async () => {
  const { last } = setup();
  const result = await posts.get(1273284);

  assert.equal(last().url.searchParams.get('tags'), 'id:1273284');
  assert.equal(last().url.searchParams.get('limit'), '1');
  assert.equal(result.data.id, '1273284');
});

test('posts.tag forwards the tag', async () => {
  const { last } = setup();
  const result = await posts.tag('cat', 2);

  assert.equal(last().url.searchParams.get('tags'), 'cat');
  assert.equal(last().url.searchParams.get('page'), '2');
  assert.equal(result.data.length, 3);
});

test('tags.list and tags.search', async () => {
  const { last } = setup();

  await tags.list({ namePattern: 'miku', afterId: 100, order: 'date' });
  assert.equal(last().path, '/tag.json');
  assert.equal(last().url.searchParams.get('name_pattern'), 'miku');
  assert.equal(last().url.searchParams.get('after_id'), '100');
  assert.equal(last().url.searchParams.get('order'), 'date');

  const filtered = await tags.search('miku', 'name', 1);
  assert.equal(last().url.searchParams.get('name_pattern'), 'miku');
  assert.equal(filtered.data.length, 2);
});

test('tags.related returns the raw map', async () => {
  const { last } = setup();
  const result = await tags.related('cat', 'general');

  assert.equal(last().path, '/tag/related.json');
  assert.equal(last().url.searchParams.get('tags'), 'cat');
  assert.equal(last().url.searchParams.get('type'), 'general');
  assert.ok(result.data.cat);
});

test('artists, comments, pools', async () => {
  const { last } = setup();

  await artists.list({ name: 'some', order: 'name' });
  assert.equal(last().path, '/artist.json');
  assert.equal(last().url.searchParams.get('name'), 'some');

  const commentRows = await comments.list(1273284);
  assert.equal(last().path, '/comment.json');
  assert.equal(last().url.searchParams.get('post_id'), '1273284');
  assert.equal(commentRows.data[0].body, 'nice');

  await pools.list({ query: 'Fortune' });
  assert.equal(last().path, '/pool.json');
  assert.equal(last().url.searchParams.get('query'), 'Fortune');

  const pool = await pools.get(20);
  assert.equal(last().path, '/pool/show.json');
  assert.equal(last().url.searchParams.get('id'), '20');
  assert.equal(pool.data.posts[0].id, '1273284');
});

test('wiki, notes, users, threads, favorites', async () => {
  const { last } = setup();

  await wiki.list({ query: 'api', order: 'title' });
  assert.equal(last().path, '/wiki.json');
  assert.equal(last().url.searchParams.get('query'), 'api');

  const noteRows = await notes.list(1273284);
  assert.equal(last().path, '/note.json');
  assert.equal(last().url.searchParams.get('post_id'), '1273284');
  assert.equal(noteRows.data[0].body, 'translation');

  await notes.search('translation');
  assert.equal(last().path, '/note/search.json');

  await notes.history({ postId: 1273284, limit: 5 });
  assert.equal(last().path, '/note/history.json');
  assert.equal(last().url.searchParams.get('post_id'), '1273284');
  assert.equal(last().url.searchParams.get('limit'), '5');

  await users.list({ name: 'moonian' });
  assert.equal(last().path, '/user.json');
  assert.equal(last().url.searchParams.get('name'), 'moonian');

  await threads.list(9);
  assert.equal(last().path, '/forum.json');
  assert.equal(last().url.searchParams.get('parent_id'), '9');

  await favorites.list(1273284);
  assert.equal(last().path, '/favorite/list_users.json');
  assert.equal(last().url.searchParams.get('id'), '1273284');
});

test('argument validation', async () => {
  setup();

  await assert.rejects(() => posts.tag('   '), /tag must not be empty/);
  await assert.rejects(() => tags.search(''), /keyword must not be empty/);
  await assert.rejects(() => tags.search('miku', 'unknown'), /order must be one of/);
  await assert.rejects(() => tags.search('miku', 'name', 2), /type must be one of/);
  await assert.rejects(() => posts.get(0), /id must be a positive integer/);
  await assert.rejects(() => tags.related(''), /tags must not be empty/);
  await assert.rejects(() => tags.related('cat', 'unknown'), /type must be one of/);
  await assert.rejects(() => posts.list({ apiVersion: 3 }), /apiVersion must be 1 or 2/);
});

test('edge cases', async () => {
  const { last } = setup();

  await posts.index(0, 1000);
  assert.equal(last().url.searchParams.get('page'), '1');
  assert.equal(last().url.searchParams.get('limit'), '100');

  setup({ '/post.json': [] });
  const result = await posts.index(1);
  assert.deepEqual(result.data, []);
  assert.equal(result.message, '');
});

test('HTML fallback raises YandeError', async () => {
  setup({ '/pool/show.json': '<!DOCTYPE html><html></html>' });

  await assert.rejects(
    () => pools.get(999999),
    (error) => {
      assert.ok(error instanceof YandeError);
      assert.match(error.message, /unexpected HTML response/);
      return true;
    },
  );
});

test('non-2xx raises YandeError with status code', async () => {
  configure({ endpoint: 'https://yande.re', fetch: async () => new Response('', { status: 429 }) });

  await assert.rejects(
    () => posts.index(1),
    (error) => {
      assert.ok(error instanceof YandeError);
      assert.equal(error.statusCode, 429);
      return true;
    },
  );
});
