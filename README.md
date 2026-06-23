# zlinio/sdk

Official PHP client for the [zlin.io](https://zlinio.com) URL shortener API.

- **No runtime dependencies** — uses the bundled cURL extension.
- **PHP 7.4+** — version-agnostic, no exotic language features.
- Pluggable transport, so you can swap in your own HTTP stack for tests or PSR-18.

> Using Laravel? See [`zlinio/laravel`](../laravel) for a drop-in service provider and facade.

## Install

```bash
composer require zlinio/sdk
```

## Authentication

The API is authenticated with a **Pro-plan API token** (prefixed `zlx_`), created from the
zlin.io dashboard.

```php
use Zlinio\Sdk\Client;

$client = new Client(getenv('ZLINIO_TOKEN'));
```

### Options

```php
$client = new Client($token, [
    'base_url' => 'https://zlinio.com', // default
    'timeout'  => 30,                   // seconds, default
]);
```

## Usage

```php
// Create a short link
$link = $client->createLink([
    'longUrl'     => 'https://example.com/very/long/path',
    'customAlias' => 'promo', // optional, 3–32 chars
]);
echo $link['shortUrl'];

// List your links (paginated, searchable, sortable)
$page = $client->listLinks(['sort' => 'clicks', 'limit' => 20, 'offset' => 0]);
// $page['links'], $page['total']

// Get a single link
$found = $client->getLink('promo');

// Detailed analytics for a link
$stats = $client->getLinkStats('promo', [
    'from'        => '2026-01-01',
    'to'          => '2026-01-31',
    'granularity' => 'day',
]);

// Account-wide click summary
$overview = $client->getOverview();

// Delete a link
$client->deleteLink('promo');
```

All responses are returned as associative arrays. Method PHPDoc describes the exact shape, so
IDEs and static analysers (PHPStan, Psalm) still autocomplete the fields.

## Error handling

Non-2xx responses throw `ApiException`. Branch on the stable, language-neutral `errorCode()`
rather than the human-readable message:

```php
use Zlinio\Sdk\Exception\ApiException;
use Zlinio\Sdk\Exception\TransportException;
use Zlinio\Sdk\Exception\ZlinioException;

try {
    $client->getLink('does-not-exist');
} catch (ApiException $error) {
    // $error->status(), $error->errorCode(), $error->getMessage(), $error->body()
    if ($error->errorCode() === 'link_not_found') {
        // handle 404
    }
} catch (TransportException $error) {
    // network failure or timeout
}

// Or catch everything the SDK can throw:
// catch (ZlinioException $error) { ... }
```

Error codes: `validation_error`, `unauthorized`, `plan_required`, `plan_limit_reached`,
`link_not_found`, `short_code_taken`, `internal_error`.

## Custom transport

The client talks to the network through a small `Transport` interface. Inject your own to use
a different HTTP stack or to unit-test without real requests:

```php
use Zlinio\Sdk\Client;
use Zlinio\Sdk\Http\Transport;

$client = new Client($token, [], new MyTransport());
```

## Development

```bash
composer install
composer test           # phpunit
composer test:coverage  # phpunit with coverage (requires Xdebug or pcov)
```
