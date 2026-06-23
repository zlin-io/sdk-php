<?php

declare(strict_types=1);

namespace Zlinio\Sdk\Http;

/**
 * A minimal HTTP response: the status code and the raw body.
 */
final class Response
{
    /** @var int */
    private $status;

    /** @var string */
    private $body;

    public function __construct(int $status, string $body)
    {
        $this->status = $status;
        $this->body = $body;
    }

    /** HTTP status code. */
    public function status(): int
    {
        return $this->status;
    }

    /** Raw response body. */
    public function body(): string
    {
        return $this->body;
    }
}
