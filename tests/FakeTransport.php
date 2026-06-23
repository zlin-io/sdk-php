<?php

declare(strict_types=1);

namespace Zlinio\Sdk\Tests;

use Zlinio\Sdk\Http\Response;
use Zlinio\Sdk\Http\Transport;

/**
 * In-memory {@see Transport} used by the test suite. Records the last request and replays a
 * pre-programmed response.
 */
final class FakeTransport implements Transport
{
    /** @var Response */
    private $response;

    /** @var array<string, mixed>|null */
    public $lastRequest;

    public function __construct(Response $response)
    {
        $this->response = $response;
    }

    public function send(string $method, string $url, array $headers, ?string $body): Response
    {
        $this->lastRequest = [
            'method' => $method,
            'url' => $url,
            'headers' => $headers,
            'body' => $body,
        ];

        return $this->response;
    }
}
