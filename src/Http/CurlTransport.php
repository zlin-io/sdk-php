<?php

declare(strict_types=1);

namespace Zlinio\Sdk\Http;

use Zlinio\Sdk\Exception\TransportException;

/**
 * Default {@see Transport} backed by the cURL extension. Has no third-party dependencies.
 */
final class CurlTransport implements Transport
{
    /** @var int */
    private $timeout;

    /**
     * @param int $timeout Per-request timeout in seconds.
     */
    public function __construct(int $timeout = 30)
    {
        $this->timeout = $timeout;
    }

    public function send(string $method, string $url, array $headers, ?string $body): Response
    {
        $handle = curl_init();

        $formattedHeaders = [];
        foreach ($headers as $name => $value) {
            $formattedHeaders[] = $name . ': ' . $value;
        }

        curl_setopt($handle, CURLOPT_URL, $url);
        curl_setopt($handle, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($handle, CURLOPT_HTTPHEADER, $formattedHeaders);
        curl_setopt($handle, CURLOPT_TIMEOUT, $this->timeout);
        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }

        $responseBody = curl_exec($handle);
        if ($responseBody === false) {
            $error = curl_error($handle);
            curl_close($handle);
            throw new TransportException('Request to ' . $url . ' failed: ' . $error);
        }

        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        return new Response($status, (string) $responseBody);
    }
}
