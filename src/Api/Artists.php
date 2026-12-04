<?php

declare(strict_types=1);

namespace StevenQiang\Yande\Api;

use InvalidArgumentException;
use StevenQiang\Yande\Request;
use StevenQiang\Yande\Support;

/**
 * Artist endpoints.
 */
final class Artists
{
    /** Path of the artist list endpoint */
    private const PATH = '/artist.json';

    private function __construct()
    {
    }

    /**
     * List artists.
     *
     * @param array<string, mixed> $options name fragment, order and page
     * @throws InvalidArgumentException when order is unknown
     * @return array{message: string, data: array<int, array<string, mixed>>} the matching artists
     */
    public static function list(array $options = []): array
    {
        if (isset($options['order']) && !in_array($options['order'], ['date', 'name'], true)) {
            throw new InvalidArgumentException('order must be date or name');
        }

        $rows = Request::get(self::PATH, Support::pick($options, [
            'name' => 'name',
            'order' => 'order',
            'page' => 'page',
        ]));

        return ['message' => '', 'data' => $rows];
    }
}
