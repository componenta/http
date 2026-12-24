<?php

declare(strict_types=1);

namespace Componenta\Http\Exception;

use Componenta\Http\HttpMethod;
use InvalidArgumentException;
use Throwable;

/**
 * 405 Method Not Allowed
 *
 * The request method is not supported for the resource.
 * Must include Allow header with permitted methods.
 */
class MethodNotAllowedException extends HttpException
{
    /** @var list<string> */
    public private(set) readonly array $allowedMethods;

    /**
     * @param array<array-key, mixed> $allowedMethods Each entry must be an HTTP method token.
     */
    public function __construct(
        array $allowedMethods,
        string $message = '',
        ?Throwable $previous = null,
    ) {
        $snapshot = [];
        foreach ($allowedMethods as $method) {
            if (!is_string($method) || !HttpMethod::isValid($method)) {
                throw new InvalidArgumentException('Allowed methods must be valid case-sensitive HTTP method tokens.');
            }

            // Detach caller-owned reference slots before storing the validated list.
            $snapshot[] = $method;
        }
        $this->allowedMethods = $snapshot;

        parent::__construct($message, $previous);

        $this->withHeader('Allow', implode(', ', $this->allowedMethods));
    }

    public int $statusCode {
        get => 405;
    }

    protected string $defaultMessage {
        get => 'Method Not Allowed';
    }
}
