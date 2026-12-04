<?php

declare(strict_types=1);

namespace StevenQiang\Yande\Api;

use StevenQiang\Yande\Config;
use StevenQiang\Yande\Request;
use StevenQiang\Yande\Support;

/**
 * Pool endpoints.
 */
final class Pools
{
    /** Path of the pool list endpoint */
    private const PATH = '/pool.json';

    /** Path of the pool detail endpoint */
    private const DETAIL_PATH = '/pool/show.json';

    private function __construct()
    {
    }

    /**
     * List pools.
     *
     * @param array<string, mixed> $options title fragment and page
     * @return array{message: string, data: array<int, array<string, mixed>>} the matching pools
     */
    public static function list(array $options = []): array
    {
        $rows = Request::get(self::PATH, Support::pick($options, [
            'query' => 'query',
            'page' => 'page',
        ]));

        return ['message' => '', 'data' => $rows];
    }

    /**
     * Fetch a pool together with its posts.
     *
     * @param int|string $id pool id, must be positive
     * @param int $page page of the pool
     * @throws \InvalidArgumentException when the id is not a positive integer
     * @return array{message: string, data: array<string, mixed>} the pool and its mapped posts
     */
    public static function get($id, int $page = 1): array
    {
        $payload = Request::get(self::DETAIL_PATH, [
            'id' => Support::requireId($id, 'id'),
            'page' => Support::normalizePage($page),
        ]);

        if (isset($payload['posts']) && is_array($payload['posts'])) {
            $payload['posts'] = Support::mapPosts(Config::endpoint(), $payload['posts']);
        }

        return ['message' => '', 'data' => $payload];
    }
}
