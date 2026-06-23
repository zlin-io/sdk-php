<?php

declare(strict_types=1);

namespace Zlinio\Sdk\Exception;

/**
 * Thrown when a request cannot be completed at the transport layer (network failure, timeout,
 * DNS error, ...).
 */
final class TransportException extends \RuntimeException implements ZlinioException
{
}
