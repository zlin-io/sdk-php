<?php

declare(strict_types=1);

namespace Zlinio\Sdk\Exception;

/**
 * Marker interface implemented by every exception thrown by the SDK, so callers can catch all
 * of them with a single `catch (ZlinioException $e)`.
 */
interface ZlinioException extends \Throwable
{
}
