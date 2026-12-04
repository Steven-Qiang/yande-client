import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { YandeClient, YandeError } from '../dist/index.js';

const readFixture = (name) =>
    JSON.parse(readFileSync(new URL(`../../tests/fixtures/${name}`, import.meta.url), 'utf8'));

const posts = readFixture('post.json');
const tags = readFixture('tag.json');

/**
 * Build a fetch that records calls and always returns the given payload.
 */
function fakeFetch(payload, status = 200, calls = []) {
    return async (url) => {
        calls.push(String(url));
        return new Response(JSON.stringify(payload), {
            status,
            headers: { 'content-type': 'application/json' },
        });
    };
}

test('index parses fields', async () => {
    const client = new YandeClient({ fetch: fakeFetch(posts) });
    const result = await client.index(1);

    assert.equal(result.data.length, 3);
    assert.equal(result.message, '');

    const first = result.data[0];
    assert.equal(first.id, '1273284');
    assert.equal(first.show, 'https://yande.re/post/show/1273284');
    assert.equal(first.thumb, posts[0].preview_url);
    assert.equal(first.large, posts[0].file_url);
    assert.equal(
        first.alt,
        'Rating: Safe Score: 22 Tags: asian_clothes crossover dress kuonji_alice mahou_tsukai_no_yoru neko no_bra rover_(female) tagme wuthering_waves User: moonian',
    );
});

test('tag builds query params', async () => {
    const calls = [];
    const client = new YandeClient({ fetch: fakeFetch(posts, 200, calls) });
    await client.tag('cat', 2);

    const url = new URL(calls[0]);
    assert.equal(url.pathname, '/post.json');
    assert.equal(url.searchParams.get('tags'), 'cat');
    assert.equal(url.searchParams.get('page'), '2');
    assert.equal(url.searchParams.get('limit'), '40');
});

test('searchTag parses results', async () => {
    const calls = [];
    const client = new YandeClient({ fetch: fakeFetch(tags, 200, calls) });
    const result = await client.searchTag('miku', 'count', 4);

    const url = new URL(calls[0]);
    assert.equal(url.pathname, '/tag.json');
    assert.equal(url.searchParams.get('name'), 'miku');
    assert.equal(url.searchParams.get('order'), 'count');
    assert.equal(url.searchParams.get('type'), '4');

    assert.deepEqual(result.data[0], { count: '1', name: 'aki_miku', type: '4' });
});

test('argument validation', async () => {
    const client = new YandeClient({ fetch: fakeFetch(posts) });

    await assert.rejects(() => client.tag('   '), /tag must not be empty/);
    await assert.rejects(() => client.searchTag(''), /keyword must not be empty/);
    await assert.rejects(() => client.searchTag('miku', 'unknown'), /order must be one of/);
    await assert.rejects(() => client.searchTag('miku', 'name', 2), /type must be one of/);
});

test('empty result reports no data', async () => {
    const calls = [];
    const client = new YandeClient({ fetch: fakeFetch([], 200, calls) });
    const result = await client.index(0);

    assert.equal(result.message, 'no data');
    assert.deepEqual(result.data, []);
    assert.equal(new URL(calls[0]).searchParams.get('page'), '1');
});

test('limit is clamped to 100', async () => {
    const calls = [];
    const client = new YandeClient({ fetch: fakeFetch([], 200, calls) });
    await client.index(1, 1000);

    assert.equal(new URL(calls[0]).searchParams.get('limit'), '100');
});

test('non-2xx throws YandeError with status code', async () => {
    const client = new YandeClient({ fetch: fakeFetch({}, 429) });

    await assert.rejects(
        () => client.index(1),
        (error) => {
            assert.ok(error instanceof YandeError);
            assert.equal(error.statusCode, 429);
            return true;
        },
    );
});