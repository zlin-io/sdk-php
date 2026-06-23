<?php

declare(strict_types=1);

namespace Zlinio\Sdk\Tests;

use Zlinio\Sdk\Exception\TransportException;
use Zlinio\Sdk\Http\Response;
use Zlinio\Sdk\Http\Transport;

/**
 * A {@see Transport} that always fails, to exercise the transport-error path.
 */
final class ThrowingTransport implements Transport
{
    public function send(string $method, string $url, array $headers, ?string $body): Response
    {
        throw new TransportException('Request to ' . $url . ' failed: simulated network error');
    }
}
