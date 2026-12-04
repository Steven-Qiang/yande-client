<?php

declare(strict_types=1);

namespace StevenQiang\Yande\Api;

use InvalidArgumentException;
use StevenQiang\Yande\Request;
use StevenQiang\Yande\Support;

/**
 * Note endpoints.
 */
final class Notes
{
    /** Path of the note list endpoint */
    private const PATH = '/note.json';

    /** Path of the note search endpoint */
    private const SEARCH_PATH = '/note/search.json';

    /** Path of the note version endpoint */
    private const HISTORY_PATH = '/note/history.json';

    private function __construct()
    {
    }

    /**
     * List notes attached to a post.
     *
     * @param int|string $postId post the notes belong to
     * @throws InvalidArgumentException when the id is not a positive integer
     * @return array{message: string, data: array<int, array<string, mixed>>} the notes of that post
     */
    public static function list($postId): array
    {
        $rows = Request::get(self::PATH, [
            'post_id' => Support::requireId($postId, 'postId'),
        ]);

        return ['message' => '', 'data' => $rows];
    }

    /**
     * Search notes by body text.
     *
     * @param string $query phrase matched against note bodies
     * @throws InvalidArgumentException when the query is empty
     * @return array{message: string, data: array<int, array<string, mixed>>} the matching notes
     */
    public static function search(string $query): array
    {
        $trimmed = trim($query);
        if ($trimmed === '') {
            throw new InvalidArgumentException('query must not be empty');
        }

        $rows = Request::get(self::SEARCH_PATH, ['query' => $trimmed]);

        return ['message' => '', 'data' => $rows];
    }

    /**
     * List versions of a note.
     *
     * @param array<string, mixed> $options note or post filter and pagination
     * @return array{message: string, data: array<int, array<string, mixed>>} the matching note versions
     */
    public static function history(array $options = []): array
    {
        $rows = Request::get(self::HISTORY_PATH, Support::pick($options, [
            'limit' => 'limit',
            'page' => 'page',
            'postId' => 'post_id',
            'id' => 'id',
        ]));

        return ['message' => '', 'data' => $rows];
    }
}
