<?php

declare(strict_types=1);

namespace Zlinio\Sdk;

use Zlinio\Sdk\Exception\ApiException;
use Zlinio\Sdk\Http\CurlTransport;
use Zlinio\Sdk\Http\Response;
use Zlinio\Sdk\Http\Transport;

/**
 * Client for the public zlin.io API.
 *
 * Example:
 *   $client = new Client('zlx_...');
 *   $link = $client->createLink(['longUrl' => 'https://example.com']);
 */
final class Client
{
    const API_PREFIX = '/api';

    /** @var Config */
    private $config;

    /** @var Transport */
    private $transport;

    /**
     * @param string               $token     Pro-plan API token (prefixed `zlx_`).
     * @param array<string, mixed> $options   Optional 'base_url' (string) and 'timeout' (int seconds).
     * @param Transport|null       $transport Custom transport; defaults to a cURL transport.
     */
    public function __construct(string $token, array $options = [], ?Transport $transport = null)
    {
        $baseUrl = isset($options['base_url']) ? (string) $options['base_url'] : 'https://zlinio.com';
        $timeout = isset($options['timeout']) ? (int) $options['timeout'] : 30;
        $this->config = new Config($token, $baseUrl, $timeout);
        $this->transport = $transport ?? new CurlTransport($this->config->timeout());
    }

    /**
     * Create a new short link.
     *
     * @param array{longUrl: string, customAlias?: string} $input
     *
     * @return array<string, mixed> The created link.
     */
    public function createLink(array $input): array
    {
        $response = $this->request('POST', '/links', [], $input);

        return $response['link'];
    }

    /**
     * List the links owned by the authenticated account.
     *
     * @param array{search?: string, sort?: string, limit?: int, offset?: int} $query
     *
     * @return array{links: array<int, array<string, mixed>>, total: int}
     */
    public function listLinks(array $query = []): array
    {
        return $this->request('GET', '/links', $query, null);
    }

    /**
     * Fetch a single link by its short code (slug).
     *
     * @return array<string, mixed> The link.
     */
    public function getLink(string $slug): array
    {
        $response = $this->request('GET', '/links/' . rawurlencode($slug), [], null);

        return $response['link'];
    }

    /**
     * Delete a link by its short code (slug).
     */
    public function deleteLink(string $slug): void
    {
        $this->request('DELETE', '/links/' . rawurlencode($slug), [], null);
    }

    /**
     * Fetch detailed analytics for a link over a date range.
     *
     * @param array{from: string, to: string, granularity?: string} $query
     *
     * @return array<string, mixed> The analytics payload.
     */
    public function getLinkStats(string $slug, array $query): array
    {
        return $this->request('GET', '/links/' . rawurlencode($slug) . '/stats', $query, null);
    }

    /**
     * Fetch the account-wide click summary.
     *
     * @return array{totalClicks: int, clicks30d: int, deltaPct: float|null, topLink: array{shortCode: string, clicks: int}|null}
     */
    public function getOverview(): array
    {
        return $this->request('GET', '/stats/overview', [], null);
    }

    /**
     * Perform an authenticated request and return the decoded JSON body.
     *
     * @param array<string, mixed> $query
     * @param mixed                $body
     *
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $query, $body): array
    {
        $url = $this->config->baseUrl() . self::API_PREFIX . $path;
        $queryString = $this->buildQuery($query);
        if ($queryString !== '') {
            $url .= '?' . $queryString;
        }

        $headers = [
            'Authorization' => 'Bearer ' . $this->config->token(),
            'Accept' => 'application/json',
        ];

        $encodedBody = null;
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
            $encodedBody = (string) json_encode($body);
        }

        return $this->parse($this->transport->send($method, $url, $headers, $encodedBody));
    }

    /**
     * Build a query string, skipping entries whose value is null.
     *
     * @param array<string, mixed> $query
     */
    private function buildQuery(array $query): string
    {
        $filtered = [];
        foreach ($query as $key => $value) {
            if ($value !== null) {
                $filtered[$key] = $value;
            }
        }

        return http_build_query($filtered);
    }

    /**
     * Decode a response, raising an {@see ApiException} for non-2xx statuses.
     *
     * @return array<string, mixed>
     */
    private function parse(Response $response): array
    {
        $status = $response->status();
        $raw = $response->body();
        $decoded = $raw === '' ? null : json_decode($raw, true);

        if ($status < 200 || $status >= 300) {
            throw $this->toApiException($status, $decoded);
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Map a non-2xx response body to an {@see ApiException}.
     *
     * @param mixed $body
     */
    private function toApiException(int $status, $body): ApiException
    {
        $code = 'internal_error';
        $message = 'Request failed with status ' . $status;

        if (is_array($body) && isset($body['error']) && is_array($body['error'])) {
            $error = $body['error'];
            if (isset($error['code']) && is_string($error['code'])) {
                $code = $error['code'];
            }
            if (isset($error['message']) && is_string($error['message'])) {
                $message = $error['message'];
            }
        }

        return new ApiException($status, $code, $message, $body);
    }
}
