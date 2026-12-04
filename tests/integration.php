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

require __DIR__ . '/../src/YandeException.php';
require __DIR__ . '/../src/HttpClient.php';
require __DIR__ . '/../src/Yande.php';

use StevenQiang\Yande\Yande;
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

$yande = new Yande($options);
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
    echo "GET /post.json\n";
    $index = $yande->index(1);
    check(count($index['data']) > 0, 'front page returns posts');
    check($index['data'][0]['id'] !== '', 'first post has an id');
    check(strpos($index['data'][0]['show'], 'https://yande.re/post/show/') === 0, 'show points at the post page');
    check($index['data'][0]['thumb'] !== '', 'thumb is not empty');
    check($index['data'][0]['large'] !== '', 'large is not empty');
    check(substr($index['data'][0]['alt'], 0, 8) === 'Rating: ', 'alt has the expected prefix');

    echo "GET /post.json?tags=cat\n";
    $byTag = $yande->tag('cat', 1);
    check(count($byTag['data']) > 0, 'tag query returns posts');

    echo "GET /tag.json?name=miku\n";
    $tags = $yande->searchTag('miku', 'count', 0);
    check(count($tags['data']) > 0, 'tag search returns tags');
    check(isset($tags['data'][0]['name']), 'tag result has a name');
} catch (YandeException $e) {
    echo '  FAIL request failed: ' . $e->getMessage() . PHP_EOL;
    $failed = true;
}

exit($failed ? 1 : 0);
