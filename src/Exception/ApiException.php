<?php

declare(strict_types=1);

namespace Zlinio\Sdk\Exception;

/**
 * Thrown when the API responds with a non-2xx status. Branch on {@see ApiException::errorCode()}
 * (stable across API languages) rather than the human-readable message.
 */
final class ApiException extends \RuntimeException implements ZlinioException
{
    /** @var int */
    private $status;

    /** @var string */
    private $errorCode;

    /** @var mixed */
    private $body;

    /**
     * @param int    $status    HTTP status code.
     * @param string $errorCode Machine-readable error code (e.g. `link_not_found`).
     * @param string $message   Human-readable error message.
     * @param mixed  $body      Decoded response body.
     */
    public function __construct(int $status, string $errorCode, string $message, $body = null)
    {
        parent::__construct($message, $status);
        $this->status = $status;
        $this->errorCode = $errorCode;
        $this->body = $body;
    }

    /** HTTP status code of the response. */
    public function status(): int
    {
        return $this->status;
    }

    /** Machine-readable error code (e.g. `link_not_found`). */
    public function errorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * Decoded response body, as returned by the API.
     *
     * @return mixed
     */
    public function body()
    {
        return $this->body;
    }
}
