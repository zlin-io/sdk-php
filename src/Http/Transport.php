<?php

declare(strict_types=1);

namespace Zlinio\Sdk\Http;

use Zlinio\Sdk\Exception\TransportException;

/**
 * Sends a single HTTP request and returns the raw response.
 *
 * Implementations must throw a {@see TransportException} when the request cannot be completed
 * (network failure, timeout, DNS error, ...). Swapping the implementation lets advanced users
 * plug in their own HTTP stack (for example a PSR-18 adapter) without the SDK depending on it.
 */
interface Transport
{
    /**
     * @param string                $method  HTTP method (GET, POST, DELETE, ...).
     * @param string                $url     Absolute request URL.
     * @param array<string, string> $headers Request headers as name => value.
     * @param string|null           $body    Raw request body, or null when there is none.
     *
     * @throws TransportException
     */
    public function send(string $method, string $url, array $headers, ?string $body): Response;
}
