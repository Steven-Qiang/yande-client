<?php

/**
 * Dependency-free test runner: php tests/run.php
 *
 * Covers parsing and argument validation only, no network access.
 * For real requests use `php tests/integration.php`.
 */

declare(strict_types=1);

require __DIR__ . '/../autoload.php';

use StevenQiang\Yande\Api\Artists;
use StevenQiang\Yande\Api\Comments;
use StevenQiang\Yande\Api\Favorites;
use StevenQiang\Yande\Api\Notes;
use StevenQiang\Yande\Api\Pools;
use StevenQiang\Yande\Api\Posts;
use StevenQiang\Yande\Api\Tags;
use StevenQiang\Yande\Api\Threads;
use StevenQiang\Yande\Api\Users;
use StevenQiang\Yande\Api\Wiki;
use StevenQiang\Yande\Config;
use StevenQiang\Yande\HttpClient;
use StevenQiang\Yande\YandeException;

$total = 0;
$failures = 0;

function assertSame($expected, $actual, string $label): void
{
    global $total, $failures;
    $total++;
    if ($expected === $actual) {
        echo "  ok   {$label}\n";
        return;
    }
    $failures++;
    echo "  FAIL {$label}\n";
    echo '        expected: ' . var_export($expected, true) . PHP_EOL;
    echo '        actual:   ' . var_export($actual, true) . PHP_EOL;
}

function assertThrows(string $class, callable $callable, string $label): void
{
    $thrown = false;
    try {
        $callable();
    } catch (Throwable $e) {
        $thrown = $e instanceof $class;
    }
    assertSame(true, $thrown, $label);
}

/**
 * Replaces the real HTTP client with a route table.
 */
final class FakeHttpClient extends HttpClient
{
    /** @var array<int, array{url: string, query: array<string, mixed>}> */
    public $requests = [];

    /** @var array<string, mixed> */
    private $routes;

    /**
     * @param array<string, mixed> $routes path => payload (array) or raw body (string)
     */
    public function __construct(array $routes)
    {
        $this->routes = $routes;
    }

    public function get(string $url, array $query = []): string
    {
        $this->requests[] = ['url' => $url, 'query' => $query];
        $path = (string) parse_url($url, PHP_URL_PATH);

        if (!array_key_exists($path, $this->routes)) {
            throw new YandeException('unexpected path in test: ' . $path);
        }

        $payload = $this->routes[$path];

        return is_string($payload) ? $payload : (string) json_encode($payload);
    }
}

$posts = json_decode((string) file_get_contents(__DIR__ . '/fixtures/post.json'), true);
$tags = json_decode((string) file_get_contents(__DIR__ . '/fixtures/tag.json'), true);

$routes = [
    '/post.json' => $posts,
    '/tag.json' => $tags,
    '/tag/related.json' => ['cat' => [['name' => 'neko', 'type' => 'general']]],
    '/artist.json' => [['id' => 7, 'name' => 'some_artist', 'alias_id' => null, 'group_id' => null, 'urls' => '']],
    '/comment.json' => [['id' => 11, 'post_id' => 1273284, 'body' => 'nice', 'creator' => 'moonian']],
    '/pool.json' => [['id' => 20, 'name' => 'Fortune_Arterial_Chronicle', 'post_count' => 115]],
    '/pool/show.json' => ['id' => 20, 'name' => 'Fortune_Arterial_Chronicle', 'posts' => [$posts[0]]],
    '/wiki.json' => [['id' => 344, 'title' => '&love', 'body' => 'text']],
    '/note.json' => [['id' => 5, 'post_id' => 1273284, 'body' => 'translation']],
    '/note/search.json' => [['id' => 5, 'body' => 'translation']],
    '/note/history.json' => [['id' => 5, 'version' => 2, 'body' => 'translation']],
    '/user.json' => [['id' => 1, 'name' => 'moonian']],
    '/forum.json' => [['id' => 9, 'title' => 'topic', 'body' => '', 'parent_id' => null]],
    '/favorite/list_users.json' => ['favorited_users' => ''],
];

$http = new FakeHttpClient($routes);
Config::setHttpClient($http);

$lastQuery = function () use ($http): array {
    $last = $http->requests[count($http->requests) - 1];

    return $last['query'];
};
$lastPath = function () use ($http): string {
    $last = $http->requests[count($http->requests) - 1];

    return (string) parse_url($last['url'], PHP_URL_PATH);
};

echo "Posts\n";

$result = Posts::index(1);
assertSame(3, count($result['data']), 'index returns 3 posts');
assertSame('', $result['message'], 'message is empty on success');
assertSame('1273284', $result['data'][0]['id'], 'id is a string');
assertSame('https://yande.re/post/show/1273284', $result['data'][0]['show'], 'show points at the post page');
assertSame($posts[0]['preview_url'], $result['data'][0]['thumb'], 'thumb comes from preview_url');
assertSame($posts[0]['file_url'], $result['data'][0]['large'], 'large comes from file_url');
assertSame($posts[0]['sample_url'], $result['data'][0]['sample'], 'sample comes from sample_url');
assertSame(22, $result['data'][0]['score'], 'score is an int');
assertSame(3960, $result['data'][0]['width'], 'width is an int');
assertSame('jpg', $result['data'][0]['fileExt'], 'fileExt comes from file_ext');
assertSame(
    'Rating: Safe Score: 22 Tags: asian_clothes crossover dress kuonji_alice mahou_tsukai_no_yoru neko no_bra rover_(female) tagme wuthering_waves User: moonian',
    $result['data'][0]['alt'],
    'alt is built from rating / score / tags / author'
);
assertSame('/post.json', $lastPath(), 'request goes to /post.json');
assertSame(1, $lastQuery()['page'], 'page is passed through');
assertSame(40, $lastQuery()['limit'], 'limit defaults to 40');

Posts::index(0, 1000);
assertSame(1, $lastQuery()['page'], 'page below 1 is clamped to 1');
assertSame(100, $lastQuery()['limit'], 'limit is clamped to 100');

$single = Posts::get(1273284);
assertSame('id:1273284', $lastQuery()['tags'], 'get() queries by id meta tag');
assertSame('1273284', $single['data']['id'], 'get() returns the first post');

Posts::list(['tags' => 'cat', 'page' => 2, 'limit' => 10]);
assertSame('cat', $lastQuery()['tags'], 'list() forwards tags');
assertSame(2, $lastQuery()['page'], 'list() forwards page');

Posts::list(['tags' => 'cat', 'apiVersion' => 2, 'includeTags' => true, 'includePools' => true]);
assertSame(2, $lastQuery()['api_version'], 'apiVersion 2 sets api_version');
assertSame(1, $lastQuery()['include_tags'], 'includeTags sets include_tags');
assertSame(1, $lastQuery()['include_pools'], 'includePools sets include_pools');

echo "\nTags\n";

Tags::search('miku', 'count', 4);
assertSame('/tag.json', $lastPath(), 'search goes to /tag.json');
assertSame('miku', $lastQuery()['name_pattern'], 'search uses name_pattern');
assertSame('count', $lastQuery()['order'], 'search forwards order');
$filtered = Tags::search('miku', 'name', 1);
assertSame(2, count($filtered['data']), 'search keeps only the requested type');

Tags::list(['namePattern' => 'miku', 'afterId' => 100, 'order' => 'date']);
assertSame('miku', $lastQuery()['name_pattern'], 'list() maps namePattern');
assertSame(100, $lastQuery()['after_id'], 'list() maps afterId');

$related = Tags::related('cat', 'general');
assertSame('cat', $lastQuery()['tags'], 'related() forwards tags');
assertSame('general', $lastQuery()['type'], 'related() forwards type');
assertSame(true, isset($related['data']['cat']), 'related() returns the raw map');

echo "\nArtists, comments, pools\n";

Artists::list(['name' => 'some', 'order' => 'name']);
assertSame('/artist.json', $lastPath(), 'artists goes to /artist.json');
assertSame('some', $lastQuery()['name'], 'artists forwards name');

$comments = Comments::list(1273284);
assertSame('/comment.json', $lastPath(), 'comments goes to /comment.json');
assertSame(1273284, $lastQuery()['post_id'], 'comments forwards post_id');
assertSame('nice', $comments['data'][0]['body'], 'comments returns rows');

Pools::list(['query' => 'Fortune']);
assertSame('/pool.json', $lastPath(), 'pools goes to /pool.json');
assertSame('Fortune', $lastQuery()['query'], 'pools forwards query');

$pool = Pools::get(20);
assertSame('/pool/show.json', $lastPath(), 'pools->get goes to /pool/show.json');
assertSame(20, $lastQuery()['id'], 'pools->get forwards id');
assertSame('1273284', $pool['data']['posts'][0]['id'], 'pools->get maps its posts');

echo "\nWiki, notes, users, forum, favorites\n";

Wiki::list(['query' => 'api', 'order' => 'title']);
assertSame('/wiki.json', $lastPath(), 'wiki goes to /wiki.json');
assertSame('api', $lastQuery()['query'], 'wiki forwards query');

$notes = Notes::list(1273284);
assertSame('/note.json', $lastPath(), 'notes goes to /note.json');
assertSame(1273284, $lastQuery()['post_id'], 'notes forwards post_id');
assertSame('translation', $notes['data'][0]['body'], 'notes returns rows');

Notes::search('translation');
assertSame('/note/search.json', $lastPath(), 'notes->search goes to /note/search.json');

Notes::history(['postId' => 1273284, 'limit' => 5]);
assertSame('/note/history.json', $lastPath(), 'notes->history goes to /note/history.json');
assertSame(1273284, $lastQuery()['post_id'], 'notes->history maps postId');
assertSame(5, $lastQuery()['limit'], 'notes->history forwards limit');

Users::list(['name' => 'moonian']);
assertSame('/user.json', $lastPath(), 'users goes to /user.json');
assertSame('moonian', $lastQuery()['name'], 'users forwards name');

Threads::list(9);
assertSame('/forum.json', $lastPath(), 'threads goes to /forum.json');
assertSame(9, $lastQuery()['parent_id'], 'threads forwards parent_id');

Favorites::list(1273284);
assertSame('/favorite/list_users.json', $lastPath(), 'favorites goes to /favorite/list_users.json');
assertSame(1273284, $lastQuery()['id'], 'favorites forwards id');

echo "\nArgument validation\n";

assertThrows(InvalidArgumentException::class, function () {
    Posts::tag('   ');
}, 'empty tag throws');
assertThrows(InvalidArgumentException::class, function () {
    Tags::search('');
}, 'empty keyword throws');
assertThrows(InvalidArgumentException::class, function () {
    Tags::search('miku', 'unknown');
}, 'invalid order throws');
assertThrows(InvalidArgumentException::class, function () {
    Tags::search('miku', 'name', 2);
}, 'invalid tag type throws');
assertThrows(InvalidArgumentException::class, function () {
    Posts::get(0);
}, 'get() rejects a non positive id');
assertThrows(InvalidArgumentException::class, function () {
    Tags::related('', null);
}, 'related() rejects empty tags');
assertThrows(InvalidArgumentException::class, function () {
    Tags::related('cat', 'unknown');
}, 'related() rejects an unknown type');
assertThrows(InvalidArgumentException::class, function () {
    Posts::list(['apiVersion' => 3]);
}, 'list() rejects an unknown apiVersion');

echo "\nUnexpected upstream responses\n";

Config::setHttpClient(new FakeHttpClient(['/pool/show.json' => '<!DOCTYPE html><html></html>']));
assertThrows(YandeException::class, function () {
    Pools::get(999999);
}, 'HTML fallback raises YandeException');

Config::setHttpClient(new FakeHttpClient(['/post.json' => []]));
$empty = Posts::index(1);
assertSame([], $empty['data'], 'empty result has an empty data array');
assertSame('', $empty['message'], 'empty result keeps an empty message');

echo "\n";
if ($failures > 0) {
    echo "Failed: {$failures} / {$total}\n";
    exit(1);
}

echo "All passed: {$total} assertions\n";
exit(0);
