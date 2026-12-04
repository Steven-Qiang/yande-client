<?php

declare(strict_types=1);

namespace StevenQiang\Yande;

use RuntimeException;

/**
 * Thrown when a yande.re request or response cannot be handled.
 */
class YandeException extends RuntimeException
{
    /** @var int|null HTTP status code, null when the failure happened before a response */
    private $statusCode;

    public function __construct(string $message, ?int $statusCode = null, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->statusCode = $statusCode;
    }

    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }
}
