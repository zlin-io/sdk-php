<?php

declare(strict_types=1);

namespace Zlinio\Sdk\Tests;

use PHPUnit\Framework\TestCase;
use Zlinio\Sdk\Client;
use Zlinio\Sdk\Exception\ApiException;
use Zlinio\Sdk\Exception\TransportException;
use Zlinio\Sdk\Exception\ZlinioException;
use Zlinio\Sdk\Http\Response;

final class ClientTest extends TestCase
{
    private const SAMPLE_LINK = [
        'id' => 1,
        'shortCode' => 'abc123',
        'shortUrl' => 'https://zlin.io/abc123',
        'longUrl' => 'https://example.com',
        'title' => null,
        'createdAt' => '2026-01-01T00:00:00.000Z',
        'qrCodeUrl' => 'https://zlin.io/qr/abc123.png',
    ];

    /**
     * Build a client whose transport replays a single canned response.
     *
     * @param array<string, mixed> $options
     */
    private function clientFor(FakeTransport $transport, array $options = []): Client
    {
        return new Client('zlx_test', $options, $transport);
    }

    public function testCreateLinkUnwrapsEnvelope(): void
    {
        $transport = new FakeTransport(new Response(201, (string) json_encode(['link' => self::SAMPLE_LINK])));
        $client = $this->clientFor($transport);

        $link = $client->createLink(['longUrl' => 'https://example.com', 'customAlias' => 'abc123']);

        $this->assertSame(self::SAMPLE_LINK, $link);
        $this->assertSame('POST', $transport->lastRequest['method']);
        $this->assertSame('https://zlinio.com/api/links', $transport->lastRequest['url']);
        $this->assertSame('Bearer zlx_test', $transport->lastRequest['headers']['Authorization']);
        $this->assertSame('application/json', $transport->lastRequest['headers']['Content-Type']);
        $this->assertSame(
            (string) json_encode(['longUrl' => 'https://example.com', 'customAlias' => 'abc123']),
            $transport->lastRequest['body']
        );
    }

    public function testListLinksWithQuery(): void
    {
        $payload = ['links' => [self::SAMPLE_LINK], 'total' => 1];
        $transport = new FakeTransport(new Response(200, (string) json_encode($payload)));
        $client = $this->clientFor($transport);

        $result = $client->listLinks(['search' => 'ex', 'sort' => 'clicks', 'limit' => 10, 'offset' => 20]);

        $this->assertSame($payload, $result);
        $url = $transport->lastRequest['url'];
        $this->assertStringContainsString('/api/links?', $url);
        $this->assertStringContainsString('search=ex', $url);
        $this->assertStringContainsString('sort=clicks', $url);
        $this->assertStringContainsString('limit=10', $url);
        $this->assertStringContainsString('offset=20', $url);
        $this->assertNull($transport->lastRequest['body']);
        $this->assertArrayNotHasKey('Content-Type', $transport->lastRequest['headers']);
    }

    public function testListLinksSkipsNullQueryValues(): void
    {
        $transport = new FakeTransport(new Response(200, (string) json_encode(['links' => [], 'total' => 0])));
        $client = $this->clientFor($transport);

        $client->listLinks(['search' => 'a', 'sort' => null]);

        $url = $transport->lastRequest['url'];
        $this->assertStringContainsString('search=a', $url);
        $this->assertStringNotContainsString('sort=', $url);
    }

    public function testListLinksWithoutQuery(): void
    {
        $transport = new FakeTransport(new Response(200, (string) json_encode(['links' => [], 'total' => 0])));
        $client = $this->clientFor($transport);

        $client->listLinks();

        $this->assertSame('https://zlinio.com/api/links', $transport->lastRequest['url']);
    }

    public function testGetLinkEncodesSlug(): void
    {
        $transport = new FakeTransport(new Response(200, (string) json_encode(['link' => self::SAMPLE_LINK])));
        $client = $this->clientFor($transport);

        $link = $client->getLink('a/b c');

        $this->assertSame(self::SAMPLE_LINK, $link);
        $this->assertSame('GET', $transport->lastRequest['method']);
        $this->assertSame('https://zlinio.com/api/links/a%2Fb%20c', $transport->lastRequest['url']);
    }

    public function testDeleteLink(): void
    {
        $transport = new FakeTransport(new Response(200, (string) json_encode(['ok' => true])));
        $client = $this->clientFor($transport);

        $client->deleteLink('abc123');

        $this->assertSame('DELETE', $transport->lastRequest['method']);
        $this->assertSame('https://zlinio.com/api/links/abc123', $transport->lastRequest['url']);
    }

    public function testDeleteLinkHandlesEmptyBody(): void
    {
        $transport = new FakeTransport(new Response(200, ''));
        $client = $this->clientFor($transport);

        $client->deleteLink('abc123');

        $this->assertSame('https://zlinio.com/api/links/abc123', $transport->lastRequest['url']);
    }

    public function testGetLinkStatsWithGranularity(): void
    {
        $stats = [
            'link' => self::SAMPLE_LINK,
            'series' => [['bucket' => '2026-01-01', 'clicks' => 3]],
            'summary' => ['clicks' => 3, 'dailyAvg' => 3, 'peak' => 3, 'deltaPct' => null],
            'countries' => [['value' => 'BR', 'clicks' => 3]],
            'referrers' => [['value' => '(direct)', 'clicks' => 3]],
            'devices' => [['value' => 'Mobile', 'clicks' => 3]],
        ];
        $transport = new FakeTransport(new Response(200, (string) json_encode($stats)));
        $client = $this->clientFor($transport);

        $result = $client->getLinkStats('abc123', ['from' => '2026-01-01', 'to' => '2026-01-31', 'granularity' => 'week']);

        $this->assertSame($stats, $result);
        $url = $transport->lastRequest['url'];
        $this->assertStringContainsString('/api/links/abc123/stats?', $url);
        $this->assertStringContainsString('from=2026-01-01', $url);
        $this->assertStringContainsString('to=2026-01-31', $url);
        $this->assertStringContainsString('granularity=week', $url);
    }

    public function testGetOverview(): void
    {
        $overview = [
            'totalClicks' => 42,
            'clicks30d' => 10,
            'deltaPct' => 5,
            'topLink' => ['shortCode' => 'abc123', 'clicks' => 30],
        ];
        $transport = new FakeTransport(new Response(200, (string) json_encode($overview)));
        $client = $this->clientFor($transport);

        $result = $client->getOverview();

        $this->assertSame($overview, $result);
        $this->assertSame('https://zlinio.com/api/stats/overview', $transport->lastRequest['url']);
        $this->assertArrayNotHasKey('Content-Type', $transport->lastRequest['headers']);
    }

    public function testHonoursCustomBaseUrlAndTimeout(): void
    {
        $transport = new FakeTransport(new Response(200, (string) json_encode(['link' => self::SAMPLE_LINK])));
        $client = $this->clientFor($transport, ['base_url' => 'http://localhost:8787/', 'timeout' => 5]);

        $client->getLink('abc123');

        $this->assertSame('http://localhost:8787/api/links/abc123', $transport->lastRequest['url']);
    }

    public function testDefaultsToCurlTransport(): void
    {
        $client = new Client('zlx_test');

        $this->assertInstanceOf(Client::class, $client);
    }

    public function testEmptyTokenIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Client('');
    }

    public function testMapsJsonErrorEnvelope(): void
    {
        $envelope = ['error' => ['code' => 'link_not_found', 'message' => 'Link não encontrado']];
        $transport = new FakeTransport(new Response(404, (string) json_encode($envelope)));
        $client = $this->clientFor($transport);

        try {
            $client->getLink('missing');
            $this->fail('Expected an ApiException.');
        } catch (ApiException $error) {
            $this->assertInstanceOf(ZlinioException::class, $error);
            $this->assertSame(404, $error->status());
            $this->assertSame('link_not_found', $error->errorCode());
            $this->assertSame('Link não encontrado', $error->getMessage());
            $this->assertSame($envelope, $error->body());
        }
    }

    public function testMapsNonJsonErrorBody(): void
    {
        $transport = new FakeTransport(new Response(500, 'Boom'));
        $client = $this->clientFor($transport);

        try {
            $client->getOverview();
            $this->fail('Expected an ApiException.');
        } catch (ApiException $error) {
            $this->assertSame(500, $error->status());
            $this->assertSame('internal_error', $error->errorCode());
            $this->assertSame('Request failed with status 500', $error->getMessage());
            $this->assertNull($error->body());
        }
    }

    public function testMapsJsonBodyWithoutErrorKey(): void
    {
        $transport = new FakeTransport(new Response(400, (string) json_encode(['oops' => true])));
        $client = $this->clientFor($transport);

        try {
            $client->getOverview();
            $this->fail('Expected an ApiException.');
        } catch (ApiException $error) {
            $this->assertSame('internal_error', $error->errorCode());
            $this->assertSame('Request failed with status 400', $error->getMessage());
        }
    }

    public function testMapsErrorWithNonArrayErrorValue(): void
    {
        $transport = new FakeTransport(new Response(422, (string) json_encode(['error' => 'nope'])));
        $client = $this->clientFor($transport);

        try {
            $client->getOverview();
            $this->fail('Expected an ApiException.');
        } catch (ApiException $error) {
            $this->assertSame('internal_error', $error->errorCode());
        }
    }

    public function testMapsErrorWithEmptyErrorObject(): void
    {
        $transport = new FakeTransport(new Response(403, (string) json_encode(['error' => []])));
        $client = $this->clientFor($transport);

        try {
            $client->getOverview();
            $this->fail('Expected an ApiException.');
        } catch (ApiException $error) {
            $this->assertSame('internal_error', $error->errorCode());
            $this->assertSame('Request failed with status 403', $error->getMessage());
        }
    }

    public function testMapsErrorWithNonStringCodeAndMessage(): void
    {
        $transport = new FakeTransport(new Response(409, (string) json_encode(['error' => ['code' => 123, 'message' => 456]])));
        $client = $this->clientFor($transport);

        try {
            $client->getOverview();
            $this->fail('Expected an ApiException.');
        } catch (ApiException $error) {
            $this->assertSame('internal_error', $error->errorCode());
            $this->assertSame('Request failed with status 409', $error->getMessage());
        }
    }

    public function testTransportFailurePropagates(): void
    {
        $client = new Client('zlx_test', [], new ThrowingTransport());

        $this->expectException(TransportException::class);

        $client->getOverview();
    }
}
