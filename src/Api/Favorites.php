<?php

declare(strict_types=1);

namespace StevenQiang\Yande\Api;

use StevenQiang\Yande\Request;
use StevenQiang\Yande\Support;

/**
 * Favorite endpoints.
 */
final class Favorites
{
    /** Path of the favorites endpoint */
    private const PATH = '/favorite/list_users.json';

    private function __construct()
    {
    }

    /**
     * List users who favorited a post.
     *
     * @param int|string $postId post to look up
     * @throws \InvalidArgumentException when the id is not a positive integer
     * @return array{message: string, data: array<string, mixed>} the favorited user names
     */
    public static function list($postId): array
    {
        $payload = Request::get(self::PATH, [
            'id' => Support::requireId($postId, 'postId'),
        ]);

        return ['message' => '', 'data' => $payload];
    }
}
