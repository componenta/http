<?php

namespace Componenta\Http\Exception;

use Throwable;

/**
 * 422 Unprocessable Entity
 *
 * The request was well-formed but contains semantic errors.
 * Common for validation failures.
 */
class UnprocessableEntityException extends HttpException
{
    /** @var array<string, list<string>> */
    public private(set) readonly array $errors;

    /**
     * @param array<string, list<string>> $errors Validation errors by field
     */
    public function __construct(
        array      $errors = [],
        string     $message = '',
        ?Throwable $previous = null,
    )
    {
        $snapshot = [];
        foreach ($errors as $field => $messages) {
            $owned = [];
            foreach ($messages as $key => $value) {
                $owned[$key] = $value;
            }
            $snapshot[$field] = $owned;
        }
        $this->errors = $snapshot;
        parent::__construct($message, $previous);
    }

    public int $statusCode {
        get => 422;
    }

    protected string $defaultMessage {
        get => 'Unprocessable Entity';
    }
}
