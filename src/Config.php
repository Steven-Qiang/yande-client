<?php

declare(strict_types=1);

namespace StevenQiang\Yande;

/**
 * Connection settings shared by every module.
 *
 * The defaults target yande.re with a 20 second timeout. Call configure()
 * once when a different endpoint, timeout, proxy or CA bundle is needed.
 */
final class Config
{
    /** API base URL */
    private const DEFAULT_ENDPOINT = 'https://yande.re';

    /** Request timeout in seconds */
    private const DEFAULT_TIMEOUT = 20;

    /** @var string */
    private static $endpoint = self::DEFAULT_ENDPOINT;

    /** @var int */
    private static $timeout = self::DEFAULT_TIMEOUT;

    /** @var string|null */
    private static $proxy;

    /** @var string|null */
    private static $caBundle;

    /** @var string|null */
    private static $userAgent;

    /** @var HttpClient|null */
    private static $httpClient;

    /** @var string */
    private static $transport = 'auto';

    private function __construct()
    {
    }

    /**
     * Override the defaults used by every module.
     *
     * @param array{endpoint?: string, timeout?: int, proxy?: string|null, ca_bundle?: string|null, user_agent?: string} $options
     *        connection overrides, unknown keys are ignored
     * @return void
     */
    public static function configure(array $options): void
    {
        if (isset($options['endpoint'])) {
            self::$endpoint = rtrim((string) $options['endpoint'], '/');
        }
        if (isset($options['timeout'])) {
            self::$timeout = (int) $options['timeout'];
        }
        if (array_key_exists('proxy', $options)) {
            self::$proxy = $options['proxy'] === null ? null : (string) $options['proxy'];
        }
        if (array_key_exists('ca_bundle', $options)) {
            self::$caBundle = $options['ca_bundle'] === null ? null : (string) $options['ca_bundle'];
        }
        if (array_key_exists('user_agent', $options)) {
            self::$userAgent = $options['user_agent'] === null ? null : (string) $options['user_agent'];
        }
        if (isset($options['transport'])) {
            self::$transport = (string) $options['transport'];
        }
    }

    /**
     * Restore every setting to its default.
     *
     * @return void
     */
    public static function reset(): void
    {
        self::$endpoint = self::DEFAULT_ENDPOINT;
        self::$timeout = self::DEFAULT_TIMEOUT;
        self::$proxy = null;
        self::$caBundle = null;
        self::$userAgent = null;
        self::$httpClient = null;
    }

    /**
     * The HTTP client used for every request.
     *
     * A custom client set through {@see Config::setHttpClient()} wins, otherwise
     * one is built from the current connection settings.
     *
     * @return HttpClient the client to use
     */
    public static function httpClient(): HttpClient
    {
        if (self::$httpClient !== null) {
            return self::$httpClient;
        }

        return new HttpClient([
            'timeout' => self::$timeout,
            'proxy' => self::$proxy,
            'ca_bundle' => self::$caBundle,
            'user_agent' => self::$userAgent,
            'transport' => self::$transport,
        ]);
    }

    /**
     * Replace the HTTP client, mainly for tests.
     *
     * @param HttpClient|null $client client to use, null to rebuild the default
     * @return void
     */
    public static function setHttpClient(?HttpClient $client): void
    {
        self::$httpClient = $client;
    }

    /**
     * @return string API base URL without a trailing slash
     */
    public static function endpoint(): string
    {
        return self::$endpoint;
    }
}
