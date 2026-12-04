<?php

declare(strict_types=1);

namespace StevenQiang\Yande\Api;

use StevenQiang\Yande\Request;
use StevenQiang\Yande\Support;

/**
 * User endpoints.
 */
final class Users
{
    /** Path of the user lookup endpoint */
    private const PATH = '/user.json';

    private function __construct()
    {
    }

    /**
     * Look users up by id or name.
     *
     * @param array<string, mixed> $options id or name to look for
     * @return array{message: string, data: array<int, array<string, mixed>>} the matching users
     */
    public static function list(array $options = []): array
    {
        $rows = Request::get(self::PATH, Support::pick($options, ['id' => 'id', 'name' => 'name']));

        return ['message' => '', 'data' => $rows];
    }
}
