<?php

declare(strict_types=1);

namespace Zlinio\Sdk;

/**
 * Immutable configuration for the API client.
 */
final class Config
{
    /** @var string */
    private $token;

    /** @var string */
    private $baseUrl;

    /** @var int */
    private $timeout;

    /**
     * @param string $token   Pro-plan API token (prefixed `zlx_`).
     * @param string $baseUrl API root URL. Defaults to https://zlinio.com.
     * @param int    $timeout Per-request timeout in seconds.
     */
    public function __construct(string $token, string $baseUrl = 'https://zlinio.com', int $timeout = 30)
    {
        if ($token === '') {
            throw new \InvalidArgumentException('A zlin.io API token is required.');
        }
        $this->token = $token;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $timeout;
    }

    /** Pro-plan API token. */
    public function token(): string
    {
        return $this->token;
    }

    /** API root URL, without a trailing slash. */
    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /** Per-request timeout in seconds. */
    public function timeout(): int
    {
        return $this->timeout;
    }
}
