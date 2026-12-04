<?php

declare(strict_types=1);

namespace StevenQiang\Yande;

use InvalidArgumentException;

/**
 * yande.re data access.
 */
class Yande
{
    /** Default page size */
    public const DEFAULT_LIMIT = 40;

    /** Upper bound for the page size */
    public const MAX_LIMIT = 100;

    /** Allowed values for tag search ordering */
    public const ORDERS = ['name', 'count', 'date'];

    /** Tag types: 0 General / 1 Artist / 3 Copyright / 4 Character / 5 Circle / 6 Faults */
    public const TYPES = [0, 1, 3, 4, 5, 6];

    /** Single-letter rating to full label */
    private const RATING_LABELS = [
        's' => 'Safe',
        'q' => 'Questionable',
        'e' => 'Explicit',
    ];

    /** @var string */
    private $endpoint;

    /** @var HttpClient */
    private $http;

    /**
     * @param array{endpoint?: string, user_agent?: string, timeout?: int, proxy?: string|null, ca_bundle?: string|null} $options
     * @param HttpClient|null $http custom HTTP client, mainly for tests
     */
    public function __construct(array $options = [], ?HttpClient $http = null)
    {
        $this->endpoint = rtrim($options['endpoint'] ?? 'https://yande.re', '/');
        unset($options['endpoint']);
        $this->http = $http ?? new HttpClient($options);
    }

    /**
     * Fetch the front page posts.
     *
     * @return array{message: string, data: array<int, array<string, string>>}
     */
    public function index(int $page = 1, int $limit = self::DEFAULT_LIMIT): array
    {
        return $this->posts(['page' => $page, 'limit' => $limit]);
    }

    /**
     * Fetch posts for a tag.
     *
     * @return array{message: string, data: array<int, array<string, string>>}
     */
    public function tag(string $tag, int $page = 1, int $limit = self::DEFAULT_LIMIT): array
    {
        $tag = trim($tag);
        if ($tag === '') {
            throw new InvalidArgumentException('tag must not be empty');
        }

        return $this->posts(['tags' => $tag, 'page' => $page, 'limit' => $limit]);
    }

    /**
     * Search tags.
     *
     * @param string $order ordering, see ORDERS
     * @param int    $type  tag type, see TYPES
     * @return array{message: string, data: array<int, array<string, mixed>>}
     */
    public function searchTag(
        string $keyword,
        string $order = 'name',
        int $type = 0,
        int $limit = self::DEFAULT_LIMIT
    ): array {
        $keyword = trim($keyword);
        if ($keyword === '') {
            throw new InvalidArgumentException('keyword must not be empty');
        }
        if (!in_array($order, self::ORDERS, true)) {
            throw new InvalidArgumentException('order must be one of: ' . implode(', ', self::ORDERS));
        }
        if (!in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException('type must be one of: ' . implode(', ', self::TYPES));
        }

        $rows = $this->http->getJson($this->endpoint . '/tag.json', [
            'name' => $keyword,
            'order' => $order,
            'type' => $type,
            'limit' => $this->normalizeLimit($limit),
        ]);

        $data = [];
        foreach ($rows as $row) {
            $data[] = [
                'count' => (string) ($row['count'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
                'type' => (string) ($row['type'] ?? ''),
            ];
        }

        return [
            'message' => '',
            'data' => $data,
        ];
    }

    /**
     * Fetch /post.json and map the fields to the public shape.
     *
     * @param array<string, scalar> $query
     * @return array{message: string, data: array<int, array<string, string>>}
     */
    private function posts(array $query): array
    {
        $query['page'] = $this->normalizePage((int) ($query['page'] ?? 1));
        $query['limit'] = $this->normalizeLimit((int) ($query['limit'] ?? self::DEFAULT_LIMIT));

        $rows = $this->http->getJson($this->endpoint . '/post.json', $query);

        $data = [];
        foreach ($rows as $row) {
            $id = (string) ($row['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $data[] = [
                'id' => $id,
                'show' => $this->endpoint . '/post/show/' . $id,
                'alt' => $this->buildAlt($row),
                'thumb' => (string) ($row['preview_url'] ?? ''),
                'large' => (string) ($row['file_url'] ?? ''),
            ];
        }

        if ($data === []) {
            return [
                'message' => 'no data',
                'data' => [],
            ];
        }

        return [
            'message' => '',
            'data' => $data,
        ];
    }

    /**
     * Build the alt text from the API fields: Rating / Score / Tags / User.
     *
     * @param array<string, mixed> $row
     */
    private function buildAlt(array $row): string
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

    private function normalizePage(int $page): int
    {
        return $page < 1 ? 1 : $page;
    }

    private function normalizeLimit(int $limit): int
    {
        if ($limit < 1) {
            return self::DEFAULT_LIMIT;
        }

        return $limit > self::MAX_LIMIT ? self::MAX_LIMIT : $limit;
    }
}
