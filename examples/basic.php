<?php

/**
 * Minimal end-to-end example.
 *
 * Run with a real Pro-plan token:
 *   ZLINIO_TOKEN=zlx_... php examples/basic.php
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Zlinio\Sdk\Client;
use Zlinio\Sdk\Exception\ApiException;

$token = getenv('ZLINIO_TOKEN');
if ($token === false || $token === '') {
    fwrite(STDERR, "Set ZLINIO_TOKEN to a Pro-plan API token first.\n");
    exit(1);
}

$client = new Client($token);

try {
    $link = $client->createLink(['longUrl' => 'https://example.com']);
    echo 'Created: ' . $link['shortUrl'] . PHP_EOL;

    $list = $client->listLinks(['sort' => 'recent', 'limit' => 5]);
    echo 'You have ' . $list['total'] . ' links.' . PHP_EOL;

    $overview = $client->getOverview();
    echo 'Total clicks: ' . $overview['totalClicks'] . PHP_EOL;

    $client->deleteLink($link['shortCode']);
    echo 'Deleted: ' . $link['shortCode'] . PHP_EOL;
} catch (ApiException $error) {
    fwrite(STDERR, sprintf("API error [%d %s]: %s\n", $error->status(), $error->errorCode(), $error->getMessage()));
    exit(1);
}
