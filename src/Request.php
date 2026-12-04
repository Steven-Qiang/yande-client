<?php

declare(strict_types=1);

namespace StevenQiang\Yande;

/**
 * Performs requests against the API and decodes the JSON body.
 *
 * Settings come from {@see Config}, so calling code never passes a client around.
 */
final class Request
{
    private function __construct()
    {
    }

    /**
     * GET an endpoint and decode the JSON body.
     *
     * @param string $path endpoint path such as /post.json
     * @param array<string, mixed> $query query parameters
     * @throws YandeException when the request fails, the status is not 2xx or the body is not JSON
     * @return array<string, mixed>|array<int, mixed> the decoded payload
     */
    public static function get(string $path, array $query = []): array
    {
        $body = Config::httpClient()->get(Config::endpoint() . $path, $query);

        if (strncmp(ltrim($body), '<', 1) === 0) {
            throw new YandeException('unexpected HTML response, the record probably does not exist');
        }

        $decoded = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new YandeException('response is not valid JSON: ' . json_last_error_msg());
        }

        return is_array($decoded) ? $decoded : [];
    }
}
