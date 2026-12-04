<?php

declare(strict_types=1);

namespace StevenQiang\Yande\Api;

use StevenQiang\Yande\Request;
use StevenQiang\Yande\Support;

/**
 * Comment endpoints.
 */
final class Comments
{
    /** Path of the comment list endpoint */
    private const PATH = '/comment.json';

    private function __construct()
    {
    }

    /**
     * List comments of a post.
     *
     * @param int|string $postId post the comments belong to
     * @throws \InvalidArgumentException when the id is not a positive integer
     * @return array{message: string, data: array<int, array<string, mixed>>} the comments of that post
     */
    public static function list($postId): array
    {
        $rows = Request::get(self::PATH, [
            'post_id' => Support::requireId($postId, 'postId'),
        ]);

        return ['message' => '', 'data' => $rows];
    }
}
