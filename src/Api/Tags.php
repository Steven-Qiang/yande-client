<?php

declare(strict_types=1);

namespace StevenQiang\Yande\Api;

use InvalidArgumentException;
use StevenQiang\Yande\Request;
use StevenQiang\Yande\Support;

/**
 * Tag endpoints.
 */
final class Tags
{
    /** Path of the tag list endpoint */
    private const PATH = '/tag.json';

    /** Path of the related-tags endpoint */
    private const RELATED_PATH = '/tag/related.json';

    private function __construct()
    {
    }

    /**
     * List tags.
     *
     * @param array<string, mixed> $options limit, page, order, id, afterId, name and namePattern
     * @throws InvalidArgumentException when order is unknown
     * @return array{message: string, data: array<int, array<string, mixed>>} the matching tags
     */
    public static function list(array $options = []): array
    {
        if (isset($options['order']) && !in_array($options['order'], Support::ORDERS, true)) {
            throw new InvalidArgumentException('order must be one of: ' . implode(', ', Support::ORDERS));
        }

        $rows = Request::get(self::PATH, Support::pick($options, [
            'order' => 'order',
            'limit' => 'limit',
            'page' => 'page',
            'id' => 'id',
            'afterId' => 'after_id',
            'name' => 'name',
            'namePattern' => 'name_pattern',
        ]));

        return ['message' => '', 'data' => $rows];
    }

    /**
     * Search tags by a name fragment and keep the requested type.
     *
     * @param string $keyword fragment matched against tag names
     * @param string $order ordering accepted by the tag endpoint
     * @param int $type tag type id to keep
     * @param int $limit page size
     * @throws InvalidArgumentException when the keyword is empty or an enum value is unknown
     * @return array{message: string, data: array<int, array<string, mixed>>} the matching tags of that type
     */
    public static function search(
        string $keyword,
        string $order = 'name',
        int $type = 0,
        int $limit = Support::DEFAULT_LIMIT
    ): array {
        $trimmed = trim($keyword);
        if ($trimmed === '') {
            throw new InvalidArgumentException('keyword must not be empty');
        }
        if (!in_array($order, Support::ORDERS, true)) {
            throw new InvalidArgumentException('order must be one of: ' . implode(', ', Support::ORDERS));
        }
        if (!in_array($type, Support::TAG_TYPE_IDS, true)) {
            throw new InvalidArgumentException('type must be one of: ' . implode(', ', Support::TAG_TYPE_IDS));
        }

        $all = self::list([
            'namePattern' => $trimmed,
            'order' => $order,
            'limit' => $limit,
        ]);

        $data = [];
        foreach ($all['data'] as $row) {
            if ((int) ($row['type'] ?? -1) === $type) {
                $data[] = $row;
            }
        }

        return ['message' => $all['message'], 'data' => $data];
    }

    /**
     * Fetch tags related to the given ones.
     *
     * @param array<int, string>|string $tags one tag name or a list of them
     * @param string|null $type restrict relations to one tag type
     * @throws InvalidArgumentException when tags are empty or the type is unknown
     * @return array{message: string, data: array<string, mixed>} a map keyed by the input tag
     */
    public static function related($tags, ?string $type = null): array
    {
        $value = is_array($tags) ? implode(' ', $tags) : (string) $tags;
        $value = trim($value);
        if ($value === '') {
            throw new InvalidArgumentException('tags must not be empty');
        }
        if ($type !== null && !in_array($type, Support::TAG_TYPES, true)) {
            throw new InvalidArgumentException('type must be one of: ' . implode(', ', Support::TAG_TYPES));
        }

        $query = ['tags' => $value];
        if ($type !== null) {
            $query['type'] = $type;
        }

        $payload = Request::get(self::RELATED_PATH, $query);

        return ['message' => '', 'data' => $payload];
    }
}
