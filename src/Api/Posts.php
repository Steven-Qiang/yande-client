<?php

declare(strict_types=1);

namespace StevenQiang\Yande\Api;

use InvalidArgumentException;
use StevenQiang\Yande\Config;
use StevenQiang\Yande\Request;
use StevenQiang\Yande\Support;

/**
 * Post endpoints.
 */
final class Posts
{
    /** Path of the post endpoints */
    private const PATH = '/post.json';

    private function __construct()
    {
    }

    /**
     * Fetch posts from the front page.
     *
     * @param int $page page number, values below 1 are clamped to 1
     * @param int $limit page size, capped at 100
     * @return array{message: string, data: array<int, array<string, mixed>>} the posts of the requested page
     */
    public static function index(int $page = 1, int $limit = Support::DEFAULT_LIMIT): array
    {
        $rows = Request::get(self::PATH, [
            'page' => Support::normalizePage($page),
            'limit' => Support::normalizeLimit($limit),
        ]);

        return self::mapped($rows);
    }

    /**
     * Fetch posts carrying a tag.
     *
     * @param string $tag tag name, may not be empty
     * @param int $page page number, values below 1 are clamped to 1
     * @param int $limit page size, capped at 100
     * @throws InvalidArgumentException when the tag is empty
     * @return array{message: string, data: array<int, array<string, mixed>>} the posts carrying that tag
     */
    public static function tag(string $tag, int $page = 1, int $limit = Support::DEFAULT_LIMIT): array
    {
        $trimmed = trim($tag);
        if ($trimmed === '') {
            throw new InvalidArgumentException('tag must not be empty');
        }

        $rows = Request::get(self::PATH, [
            'tags' => $trimmed,
            'page' => Support::normalizePage($page),
            'limit' => Support::normalizeLimit($limit),
        ]);

        return self::mapped($rows);
    }

    /**
     * Fetch a single post by id.
     *
     * @param int|string $id post id, must be positive
     * @throws InvalidArgumentException when the id is not a positive integer
     * @return array{message: string, data: array<string, mixed>|null} the post, or null when it does not exist
     */
    public static function get($id): array
    {
        $rows = Request::get(self::PATH, [
            'tags' => 'id:' . Support::requireId($id, 'id'),
            'limit' => 1,
        ]);
        $data = Support::mapPosts(Config::endpoint(), $rows);

        return ['message' => '', 'data' => $data[0] ?? null];
    }

    /**
     * List posts with any search expression the web site accepts.
     *
     * @param array<string, mixed> $options tags, page, limit, apiVersion, includeTags and includePools
     * @throws InvalidArgumentException when apiVersion is neither 1 nor 2
     * @return array{message: string, data: mixed} mapped posts, or the raw v2 payload when apiVersion is 2
     */
    public static function list(array $options = []): array
    {
        $query = [];
        if (isset($options['tags']) && $options['tags'] !== '') {
            $query['tags'] = $options['tags'];
        }
        if (isset($options['page'])) {
            $query['page'] = Support::normalizePage((int) $options['page']);
        }
        if (isset($options['limit'])) {
            $query['limit'] = Support::normalizeLimit((int) $options['limit']);
        }

        $apiVersion = (int) ($options['apiVersion'] ?? 1);
        if ($apiVersion === 2) {
            $query['api_version'] = 2;
            if (!empty($options['includeTags'])) {
                $query['include_tags'] = 1;
            }
            if (!empty($options['includePools'])) {
                $query['include_pools'] = 1;
            }
        } elseif ($apiVersion !== 1) {
            throw new InvalidArgumentException('apiVersion must be 1 or 2');
        }

        $payload = Request::get(self::PATH, $query);

        if ($apiVersion === 2) {
            return ['message' => '', 'data' => $payload];
        }

        return self::mapped($payload);
    }

    /**
     * Map raw rows and wrap them in a success response.
     *
     * @param array<int, mixed> $rows raw posts from the API
     * @return array{message: string, data: array<int, array<string, mixed>>} the mapped posts
     */
    private static function mapped(array $rows): array
    {
        return ['message' => '', 'data' => Support::mapPosts(Config::endpoint(), $rows)];
    }
}
