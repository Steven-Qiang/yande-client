<?php

declare(strict_types=1);

namespace StevenQiang\Yande;

/**
 * Minimal HTTP client: GET only, no third-party dependencies.
 *
 * Uses the curl extension when it is loaded and falls back to PHP streams
 * otherwise, so either environment works without configuration.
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

    /** @var string */
    private $transport;

    /**
     * @param array{user_agent?: string, timeout?: int, proxy?: string|null, ca_bundle?: string|null, transport?: string} $options
     *        transport: auto (default, PHP streams and the system certificate store), curl or stream
     */
    public function __construct(array $options = [])
    {
        $this->userAgent = $options['user_agent']
            ?? 'yande-client/2.0 (+https://github.com/Steven-Qiang/yande-client)';
        $this->timeout = (int) ($options['timeout'] ?? 20);
        $this->proxy = $options['proxy'] ?? null;
        $this->caBundle = $options['ca_bundle'] ?? null;
        $this->transport = $options['transport'] ?? 'auto';
    }

    /**
     * GET a URL and return the raw body.
     *
     * @param array<string, scalar> $query
     * @throws YandeException when the request fails or the status is not 2xx
     * @return string the response body
     */
    public function get(string $url, array $query = []): string
    {
        if ($query !== []) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }

        if ($this->transport === 'curl') {
            return $this->requestWithCurl($url);
        }

        if ($this->transport === 'stream' || function_exists('curl_init') === false) {
            return $this->requestWithStream($url);
        }

        // auto: PHP streams rely on the system certificate store, so no CA bundle is needed
        try {
            return $this->requestWithStream($url);
        } catch (YandeException $e) {
            if (stripos($e->getMessage(), 'certificate') === false) {
                throw $e;
            }

            return $this->requestWithCurl($url);
        }
    }

    /**
     * Perform the request with the curl extension.
     *
     * @param string $url absolute url
     * @throws YandeException when curl fails or the status is not 2xx
     * @return string the response body
     */
    private function requestWithCurl(string $url): string
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new YandeException('request failed: curl_init failed');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => min(10, $this->timeout),
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'User-Agent: ' . $this->userAgent,
                'Accept: application/json',
            ],
        ];

        if ($this->proxy !== null && $this->proxy !== '') {
            $options[CURLOPT_PROXY] = $this->proxy;
        }

        if ($this->caBundle !== null && $this->caBundle !== '') {
            if (!is_file($this->caBundle)) {
                curl_close($handle);

                throw new YandeException('CA bundle not found: ' . $this->caBundle);
            }
            $options[CURLOPT_CAINFO] = $this->caBundle;
        }

        curl_setopt_array($handle, $options);

        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        curl_close($handle);

        if ($body === false) {
            throw new YandeException('request failed: ' . ($error !== '' ? $error : 'unknown curl error'));
        }

        if ($status < 200 || $status >= 300) {
            throw new YandeException('unexpected HTTP status: ' . $status, $status);
        }

        return (string) $body;
    }

    /**
     * Perform the request with PHP streams, used when curl is not available.
     *
     * @param string $url absolute url
     * @throws YandeException when the request fails or the status is not 2xx
     * @return string the response body
     */
    private function requestWithStream(string $url): string
    {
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
     * @return int the last status code seen, 0 when there is none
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

    /**
     * Streams expect a tcp:// transport for the proxy option.
     *
     * @param string $proxy configured proxy url
     * @return string the stream transport form
     */
    private function normalizeProxy(string $proxy): string
    {
        if (strpos($proxy, '://') === false) {
            return 'tcp://' . $proxy;
        }

        return (string) preg_replace('#^https?://#i', 'tcp://', $proxy);
    }
}
