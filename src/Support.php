<?php

declare(strict_types=1);

namespace StevenQiang\Yande;

use InvalidArgumentException;

/**
 * Constants and helpers shared by the resource classes.
 */
final class Support
{
    /** Default page size for list endpoints */
    public const DEFAULT_LIMIT = 40;

    /** Maximum page size the post endpoint returns */
    public const MAX_LIMIT = 100;

    /** Allowed values for tag ordering */
    public const ORDERS = ['name', 'count', 'date'];

    /** Tag types accepted by the related-tags endpoint */
    public const TAG_TYPES = ['general', 'artist', 'copyright', 'character'];

    /** Tag type ids as returned by the API */
    public const TAG_TYPE_IDS = [0, 1, 3, 4, 5, 6];

    /** Single letter rating to the label used in the alt text */
    private const RATING_LABELS = [
        's' => 'Safe',
        'q' => 'Questionable',
        'e' => 'Explicit',
    ];

    private function __construct()
    {
    }

    /**
     * Build the alt text out of the raw post fields.
     *
     * @param array<string, mixed> $row raw post
     * @return string a single line description
     */
    public static function buildAlt(array $row): string
    {
        $rating = self::RATING_LABELS[(string) ($row['rating'] ?? '')] ?? 'Unknown';
        $user = (string) ($row['author'] ?? '');
        if ($user === '') {
            $user = 'anonymous';
        }

        return sprintf(
            'Rating: %s Score: %d Tags: %s User: %s',
            $rating,
            (int) ($row['score'] ?? 0),
            (string) ($row['tags'] ?? ''),
            $user
        );
    }

    /**
     * Map raw post fields to the public shape.
     *
     * @param string $endpoint API base URL, used to build the detail page link
     * @param array<int, mixed> $rows raw posts from the API
     * @return array<int, array<string, mixed>> the mapped posts
     */
    public static function mapPosts(string $endpoint, array $rows): array
    {
        $data = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = (string) ($row['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $data[] = [
                'id' => $id,
                'show' => $endpoint . '/post/show/' . $id,
                'alt' => self::buildAlt($row),
                'thumb' => (string) ($row['preview_url'] ?? ''),
                'large' => (string) ($row['file_url'] ?? ''),
                'sample' => (string) ($row['sample_url'] ?? ''),
                'jpeg' => (string) ($row['jpeg_url'] ?? ''),
                'rating' => (string) ($row['rating'] ?? ''),
                'score' => (int) ($row['score'] ?? 0),
                'tags' => (string) ($row['tags'] ?? ''),
                'width' => (int) ($row['width'] ?? 0),
                'height' => (int) ($row['height'] ?? 0),
                'fileSize' => (int) ($row['file_size'] ?? 0),
                'fileExt' => (string) ($row['file_ext'] ?? ''),
                'source' => (string) ($row['source'] ?? ''),
                'author' => (string) ($row['author'] ?? ''),
                'createdAt' => (int) ($row['created_at'] ?? 0),
                'parentId' => isset($row['parent_id']) ? (int) $row['parent_id'] : null,
                'hasChildren' => (bool) ($row['has_children'] ?? false),
            ];
        }

        return $data;
    }

    /**
     * Collect the present options into query parameters.
     *
     * Entries whose value is null or an empty string are skipped, so callers
     * can pass user input straight through.
     *
     * @param array<string, mixed> $options caller options
     * @param array<string, string> $map option name to query parameter name
     * @return array<string, mixed> the query parameters that were set
     */
    public static function pick(array $options, array $map): array
    {
        $query = [];
        foreach ($map as $from => $to) {
            $value = $options[$from] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            $query[$to] = $value;
        }

        return $query;
    }

    /**
     * Validate an id argument.
     *
     * @param int|string $id value to validate
     * @param string $name argument name used in the error message
     * @throws InvalidArgumentException when the value is not a positive integer
     * @return int the value as a positive integer
     */
    public static function requireId($id, string $name): int
    {
        $normalized = (int) $id;
        if ($normalized <= 0) {
            throw new InvalidArgumentException($name . ' must be a positive integer');
        }

        return $normalized;
    }

    /**
     * Clamp a page number to the smallest allowed value.
     *
     * @param int $page requested page
     * @return int a page number of at least 1
     */
    public static function normalizePage(int $page): int
    {
        return $page < 1 ? 1 : $page;
    }

    /**
     * Clamp a page size to the allowed range.
     *
     * @param int $limit requested page size
     * @return int a page size between 1 and the maximum
     */
    public static function normalizeLimit(int $limit): int
    {
        if ($limit < 1) {
            return self::DEFAULT_LIMIT;
        }

        return $limit > self::MAX_LIMIT ? self::MAX_LIMIT : $limit;
    }
}
