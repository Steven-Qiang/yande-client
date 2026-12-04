<?php

/**
 * Dependency-free test runner: php tests/run.php
 *
 * Covers parsing and argument validation only, no network access.
 * For real requests use `php tests/integration.php`.
 */

declare(strict_types=1);

require __DIR__ . '/../src/YandeException.php';
require __DIR__ . '/../src/HttpClient.php';
require __DIR__ . '/../src/Yande.php';

use StevenQiang\Yande\HttpClient;
use StevenQiang\Yande\Yande;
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

/**
 * Replaces the real HTTP client with fixed responses.
 */
final class FakeHttpClient extends HttpClient
{
    /** @var array<int, array{url: string, query: array<string, scalar>}> */
    public $requests = [];

    /** @var array<string, array<int, mixed>> */
    private $responses;

    /**
     * @param array<string, array<int, mixed>> $responses
     */
    public function __construct(array $responses)
    {
        $this->responses = $responses;
    }

    public function getJson(string $url, array $query = []): array
    {
        $this->requests[] = ['url' => $url, 'query' => $query];

        if (strpos($url, '/post.json') !== false) {
            return $this->responses['post'];
        }
        if (strpos($url, '/tag.json') !== false) {
            return $this->responses['tag'];
        }

        throw new YandeException('unexpected URL in test: ' . $url);
    }
}

$fixtures = [
    'post' => json_decode((string) file_get_contents(__DIR__ . '/fixtures/post.json'), true),
    'tag' => json_decode((string) file_get_contents(__DIR__ . '/fixtures/tag.json'), true),
];

echo "Parse: post.json\n";

$http = new FakeHttpClient($fixtures);
$yande = new Yande([], $http);
$result = $yande->index(1);

assertSame(3, count($result['data']), 'index returns 3 posts');
assertSame('', $result['message'], 'message is empty on success');

$first = $result['data'][0];
assertSame('1273284', $first['id'], 'id is a string');
assertSame('https://yande.re/post/show/1273284', $first['show'], 'show points at the post page');
assertSame(
    'https://assets.yande.re/data/preview/cf/15/cf15751c492d328ce113fe7638e54174.jpg',
    $first['thumb'],
    'thumb comes from preview_url'
);
assertSame(
    'https://files.yande.re/image/cf15751c492d328ce113fe7638e54174/yande.re%201273284%20sample.jpg',
    $first['large'],
    'large comes from file_url'
);
assertSame(
    'Rating: Safe Score: 22 Tags: asian_clothes crossover dress kuonji_alice mahou_tsukai_no_yoru neko no_bra rover_(female) tagme wuthering_waves User: moonian',
    $first['alt'],
    'alt is built from rating / score / tags / author'
);
assertSame('https://yande.re/post.json', $http->requests[0]['url'], 'request goes to /post.json');
assertSame(1, $http->requests[0]['query']['page'], 'page is passed through');
assertSame(40, $http->requests[0]['query']['limit'], 'limit defaults to 40');

$third = $result['data'][2];
assertSame(
    'Rating: Questionable Score: 73 Tags: neko no_bra ol-chan_(udon.) pantsu udon. User: himeno_nanako',
    $third['alt'],
    'q maps to Questionable'
);

echo "\nParse: tag.json\n";

$search = $yande->searchTag('miku', 'count', 4);

assertSame(3, count($search['data']), 'search returns 3 tags');
assertSame(
    ['count' => '1', 'name' => 'aki_miku', 'type' => '4'],
    $search['data'][0],
    'count / name / type are strings'
);
assertSame('https://yande.re/tag.json', $http->requests[1]['url'], 'request goes to /tag.json');
assertSame('miku', $http->requests[1]['query']['name'], 'keyword is passed as name');
assertSame('count', $http->requests[1]['query']['order'], 'order is passed through');

echo "\nArgument validation\n";

$cases = [
    'empty tag throws' => function () use ($yande) {
        $yande->tag('   ');
    },
    'empty keyword throws' => function () use ($yande) {
        $yande->searchTag('');
    },
    'invalid order throws' => function () use ($yande) {
        $yande->searchTag('miku', 'unknown');
    },
    'invalid type throws' => function () use ($yande) {
        $yande->searchTag('miku', 'name', 2);
    },
];

foreach ($cases as $label => $callable) {
    $thrown = false;
    try {
        $callable();
    } catch (InvalidArgumentException $e) {
        $thrown = true;
    }
    assertSame(true, $thrown, $label);
}

echo "\nEdge cases\n";

$http2 = new FakeHttpClient(['post' => [], 'tag' => []]);
$empty = (new Yande([], $http2))->index(0);

assertSame('no data', $empty['message'], 'empty result reports no data');
assertSame([], $empty['data'], 'empty result has an empty data array');
assertSame(1, $http2->requests[0]['query']['page'], 'page below 1 is clamped to 1');

$http3 = new FakeHttpClient(['post' => [], 'tag' => []]);
(new Yande([], $http3))->index(1, 1000);
assertSame(100, $http3->requests[0]['query']['limit'], 'limit is clamped to 100');

echo "\n";
if ($failures > 0) {
    echo "Failed: {$failures} / {$total}\n";
    exit(1);
}

echo "All passed: {$total} assertions\n";
exit(0);
