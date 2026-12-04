<?php

declare(strict_types=1);

namespace StevenQiang\Yande;

/**
 * Minimal HTTP client: GET plus JSON decoding, no third-party dependencies.
 *
 * Uses PHP streams instead of the curl extension: the Windows build of the curl
 * extension ships without a CA bundle, which makes every HTTPS request fail,
 * while openssl on PHP 7.4+ picks up the system certificate store out of the box.
 *
 * TLS verification is always on and there is no switch to disable it.
 */
class HttpClient
{
    /** @var string */
    private $userAgent;

    /** @var int */
    private $timeout;

    /** @var string|null */
    private $proxy;

    /** @var string|null */
    private $caBundle;

    /**
     * @param array{user_agent?: string, timeout?: int, proxy?: string|null, ca_bundle?: string|null} $options
     */
    public function __construct(array $options = [])
    {
        $this->userAgent = $options['user_agent']
            ?? 'yande-client/2.0 (+https://github.com/Steven-Qiang/yande-client)';
        $this->timeout = (int) ($options['timeout'] ?? 20);
        $this->proxy = $options['proxy'] ?? null;
        $this->caBundle = $options['ca_bundle'] ?? null;
    }

    /**
     * GET a URL and decode the body as JSON.
     *
     * @param array<string, scalar> $query
     * @return array<int|string, mixed>
     */
    public function getJson(string $url, array $query = []): array
    {
        $body = $this->get($url, $query);

        $decoded = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new YandeException('response is not valid JSON: ' . json_last_error_msg());
        }
        if (!is_array($decoded)) {
            throw new YandeException('response JSON is not an array');
        }

        return $decoded;
    }

    /**
     * GET a URL and return the raw body.
     *
     * @param array<string, scalar> $query
     */
    public function get(string $url, array $query = []): string
    {
        if ($query !== []) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }

        $context = stream_context_create($this->buildContextOptions());
        $body = @file_get_contents($url, false, $context);

        // file_get_contents writes the response headers into the current scope
        $responseHeaders = isset($http_response_header) ? $http_response_header : [];
        $status = $this->resolveStatusCode($responseHeaders);

        if ($body === false) {
            $error = error_get_last();
            $message = is_array($error) && isset($error['message']) ? $error['message'] : 'unknown error';
            throw new YandeException('request failed: ' . $message, $status > 0 ? $status : null);
        }

        if ($status < 200 || $status >= 300) {
            throw new YandeException('unexpected HTTP status: ' . $status, $status);
        }

        return $body;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function buildContextOptions(): array
    {
        $headers = [
            'User-Agent: ' . $this->userAgent,
            'Accept: application/json',
        ];

        $http = [
            'method' => 'GET',
            'header' => implode("\r\n", $headers),
            'timeout' => $this->timeout,
            'ignore_errors' => true,
        ];

        if ($this->proxy !== null && $this->proxy !== '') {
            $http['proxy'] = $this->normalizeProxy($this->proxy);
            $http['request_fulluri'] = true;
        }

        $ssl = [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ];

        if ($this->caBundle !== null && $this->caBundle !== '') {
            if (!is_file($this->caBundle)) {
                throw new YandeException('CA bundle not found: ' . $this->caBundle);
            }
            $ssl['cafile'] = $this->caBundle;
        }

        return ['http' => $http, 'ssl' => $ssl];
    }

    /**
     * Read the status code from the headers returned by file_get_contents.
     *
     * @param array<int, string> $headers
     */
    private function resolveStatusCode(array $headers): int
    {
        $status = 0;
        foreach ($headers as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#i', (string) $header, $matches) === 1) {
                $status = (int) $matches[1];
            }
        }

        return $status;
    }

    private function normalizeProxy(string $proxy): string
    {
        if (strpos($proxy, '://') === false) {
            return 'tcp://' . $proxy;
        }

        return (string) preg_replace('#^https?://#i', 'tcp://', $proxy);
    }
}
