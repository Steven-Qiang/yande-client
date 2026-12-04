<?php

/**
 * Example HTTP endpoint for yande-client.
 *
 * Front page:      ./example.php?page=1
 * Tag posts:       ./example.php?do=tag&tag=xxx&page=1
 * Tag search:      ./example.php?do=searchTag&keyword=xxx&order=count&type=0
 *
 * Serve locally with: php -S 127.0.0.1:8000
 */

declare(strict_types=1);

require __DIR__ . '/src/YandeException.php';
require __DIR__ . '/src/HttpClient.php';
require __DIR__ . '/src/Yande.php';

use StevenQiang\Yande\Yande;
use StevenQiang\Yande\YandeException;

header('Content-Type: application/json; charset=utf-8');

/**
 * Build client options from environment variables, so proxy and CA can be set
 * without touching the code.
 *
 * @return array<string, string>
 */
function clientOptions(): array
{
    $options = [];
    foreach (['YANDE_PROXY' => 'proxy', 'YANDE_CA_BUNDLE' => 'ca_bundle'] as $env => $option) {
        $value = getenv($env);
        if (is_string($value) && $value !== '') {
            $options[$option] = $value;
        }
    }

    return $options;
}

/**
 * @param mixed $value
 */
function queryInt($value, int $default): int
{
    if ($value === null || $value === '') {
        return $default;
    }
    if (!is_string($value) || !preg_match('/^\d+$/', $value)) {
        throw new InvalidArgumentException('page must be a positive integer');
    }

    return (int) $value;
}

/**
 * @param mixed $value
 */
function queryString($value, string $name): string
{
    if (!is_string($value) || trim($value) === '') {
        throw new InvalidArgumentException($name . ' must not be empty');
    }

    return trim($value);
}

try {
    $do = isset($_GET['do']) && is_string($_GET['do']) ? $_GET['do'] : '';
    $page = queryInt($_GET['page'] ?? null, 1);
    $client = new Yande(clientOptions());

    switch ($do) {
        case 'tag':
            $result = $client->tag(queryString($_GET['tag'] ?? null, 'tag'), $page);
            break;

        case 'searchTag':
            $order = isset($_GET['order']) && is_string($_GET['order']) ? $_GET['order'] : 'name';
            $type = queryInt($_GET['type'] ?? null, 0);
            $result = $client->searchTag(queryString($_GET['keyword'] ?? null, 'keyword'), $order, $type);
            break;

        case '':
            $result = $client->index($page);
            break;

        default:
            throw new InvalidArgumentException('unknown do value: ' . $do);
    }

    echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (YandeException $e) {
    http_response_code(502);
    echo json_encode(['message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['message' => 'internal error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
