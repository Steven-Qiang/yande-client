<?php

/**
 * Integration test against the real yande.re API.
 *
 *     php tests/integration.php
 *
 * Requires network access to yande.re. Through a proxy:
 *     YANDE_PROXY=http://127.0.0.1:7897 php tests/integration.php
 *
 * With a custom CA bundle:
 *     YANDE_CA_BUNDLE=/path/to/cacert.pem php tests/integration.php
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
use StevenQiang\Yande\YandeException;

$options = [];
$proxy = getenv('YANDE_PROXY');
if (is_string($proxy) && $proxy !== '') {
    $options['proxy'] = $proxy;
}
$caBundle = getenv('YANDE_CA_BUNDLE');
if (is_string($caBundle) && $caBundle !== '') {
    $options['ca_bundle'] = $caBundle;
}
Config::configure($options);

$failed = false;

function check(bool $condition, string $label): void
{
    global $failed;
    echo ($condition ? '  ok   ' : '  FAIL ') . $label . PHP_EOL;
    if (!$condition) {
        $failed = true;
    }
}

try {
    echo "Posts\n";
    $index = Posts::index(1, 5);
    check(count($index['data']) > 0, 'front page returns posts');
    check($index['data'][0]['id'] !== '', 'first post has an id');
    check($index['data'][0]['show'] !== '', 'first post has a page url');
    check($index['data'][0]['thumb'] !== '', 'first post has a thumb');
    check($index['data'][0]['large'] !== '', 'first post has a large url');
    check($index['data'][0]['fileExt'] !== '', 'first post has a file extension');

    $id = $index['data'][0]['id'];
    $single = Posts::get($id);
    check($single['data'] !== null, 'get finds the same post');
    check((string) $single['data']['id'] === (string) $id, 'get returns the requested id');

    $tagged = Posts::tag('cat', 1, 5);
    check(count($tagged['data']) > 0, 'tag returns posts');

    $v2 = Posts::list(['limit' => 2, 'apiVersion' => 2, 'includeTags' => true]);
    check(isset($v2['data']['posts']), 'apiVersion 2 returns the v2 shape');
    check(isset($v2['data']['tags']), 'apiVersion 2 includes tag types');

    echo "\nTags\n";
    $tags = Tags::list(['limit' => 5, 'order' => 'count']);
    check(count($tags['data']) > 0, 'list returns tags');
    check(isset($tags['data'][0]['name']), 'tag row has a name');

    $search = Tags::search('miku', 'count', 0);
    check(is_array($search['data']), 'search returns rows');

    $related = Tags::related('cat');
    check(is_array($related['data']), 'related returns a map');

    echo "\nArtists\n";
    $artists = Artists::list(['name' => 'miku', 'order' => 'name']);
    check(count($artists['data']) > 0, 'list returns rows');
    check(isset($artists['data'][0]['name']), 'artist row has a name');

    echo "\nComments\n";
    $comments = Comments::list($id);
    check(is_array($comments['data']), 'list returns rows');

    echo "\nPools\n";
    $pools = Pools::list();
    check(count($pools['data']) > 0, 'list returns rows');
    check(isset($pools['data'][0]['post_count']), 'pool row has post_count');

    $poolId = $pools['data'][0]['id'];
    $pool = Pools::get($poolId);
    check(isset($pool['data']['name']), 'get returns the pool');
    check(isset($pool['data']['posts']), 'get returns its posts');

    echo "\nWiki\n";
    $wiki = Wiki::list(['limit' => 3]);
    check(count($wiki['data']) > 0, 'list returns pages');
    check(isset($wiki['data'][0]['title']), 'wiki row has a title');

    echo "\nNotes\n";
    $notes = Notes::list($id);
    check(is_array($notes['data']), 'list returns rows');

    $noteSearch = Notes::search('translation');
    check(is_array($noteSearch['data']), 'search returns rows');

    echo "\nUsers and forum\n";
    $users = Users::list(['name' => 'moonian']);
    check(count($users['data']) > 0, 'list finds a user');
    check(isset($users['data'][0]['name']), 'user row has a name');

    $threads = Threads::list();
    check(count($threads['data']) > 0, 'list returns topics');
    check(isset($threads['data'][0]['title']), 'thread row has a title');

    echo "\nFavorites\n";
    $favorites = Favorites::list($id);
    check(isset($favorites['data']['favorited_users']), 'list returns the field');
} catch (YandeException $e) {
    echo '  FAIL request failed: ' . $e->getMessage() . PHP_EOL;
    $failed = true;
}

exit($failed ? 1 : 0);
