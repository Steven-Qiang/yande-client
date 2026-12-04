<?php

declare(strict_types=1);

namespace StevenQiang\Yande\Api;

use InvalidArgumentException;
use StevenQiang\Yande\Request;
use StevenQiang\Yande\Support;

/**
 * Wiki endpoints.
 */
final class Wiki
{
    /** Path of the wiki list endpoint */
    private const PATH = '/wiki.json';

    private function __construct()
    {
    }

    /**
     * List wiki pages.
     *
     * @param array<string, mixed> $options ordering, search phrase and pagination
     * @throws InvalidArgumentException when order is unknown
     * @return array{message: string, data: array<int, array<string, mixed>>} the matching pages
     */
    public static function list(array $options = []): array
    {
        if (isset($options['order']) && !in_array($options['order'], ['title', 'date'], true)) {
            throw new InvalidArgumentException('order must be title or date');
        }

        $rows = Request::get(self::PATH, Support::pick($options, [
            'order' => 'order',
            'limit' => 'limit',
            'page' => 'page',
            'query' => 'query',
        ]));

        return ['message' => '', 'data' => $rows];
    }
}
