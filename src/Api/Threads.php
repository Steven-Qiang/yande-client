<?php

declare(strict_types=1);

namespace StevenQiang\Yande\Api;

use StevenQiang\Yande\Request;

/**
 * Forum endpoints.
 */
final class Threads
{
    /** Path of the forum endpoint */
    private const PATH = '/forum.json';

    private function __construct()
    {
    }

    /**
     * List forum topics, or the replies to one topic.
     *
     * @param int|null $parentId topic to list replies of, null for top level topics
     * @return array{message: string, data: array<int, array<string, mixed>>} the topics or replies
     */
    public static function list(?int $parentId = null): array
    {
        $query = $parentId === null ? [] : ['parent_id' => $parentId];

        $rows = Request::get(self::PATH, $query);

        return ['message' => '', 'data' => $rows];
    }
}
