<?php

declare(strict_types=1);

namespace Componenta\Http\Exception;

use Throwable;

/**
 * Base HTTP exception
 *
 * All HTTP exceptions extend this class and provide:
 * - HTTP status code
 * - Optional headers to include in response
 * - Standard exception message and previous exception support
 */
abstract class HttpException extends \RuntimeException
{
    /** @var array<array-key, string|list<string>> */
    private array $responseHeaders = [];

    abstract public int $statusCode { get; }

    abstract protected string $defaultMessage { get; }

    /** @var array<array-key, string|list<string>> */
    public array $headers {
        get => $this->responseHeaders;
    }

    public function __construct(
        string $message = '',
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            $message !== '' ? $message : $this->defaultMessage,
            $this->statusCode,
            $previous,
        );
    }

    final protected function setRetryAfter(?int $seconds): void
    {
        if ($seconds === null) {
            return;
        }
        if ($seconds < 0) {
            throw new \InvalidArgumentException('Retry-After cannot be negative.');
        }

        $this->withHeader('Retry-After', (string) $seconds);
    }

    /**
     * Sets a response field, preserving the spelling of its first registration.
     *
     * @param string|array<array-key, mixed> $value
     * @return $this
     */
    public function withHeader(string $name, string|array $value): static
    {
        if (is_array($value)) {
            $snapshot = [];
            foreach ($value as $line) {
                if (!is_string($line)) {
                    throw new \InvalidArgumentException('HTTP header lines must be strings.');
                }
                $snapshot[] = $line;
            }
            $value = $snapshot;
        }

        foreach ($this->responseHeaders as $storedName => $_) {
            if (strcasecmp((string) $storedName, $name) === 0) {
                $name = $storedName;
                break;
            }
        }

        $this->responseHeaders[$name] = $value;

        return $this;
    }
}
