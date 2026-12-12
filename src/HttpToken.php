<?php

declare(strict_types=1);

namespace Componenta\Http;

use InvalidArgumentException;

/** Lexical scanner for HTTP tokens as defined in RFC 9110, section 5.6.2. */
final class HttpToken
{
    private function __construct() {}

    public static function isValid(string $value): bool
    {
        return $value !== '' && self::prefixLength($value) === strlen($value);
    }

    /**
     * Return the number of consecutive token bytes starting at the byte offset.
     * An offset at the end of the string or at a non-token byte returns zero.
     *
     * @throws InvalidArgumentException If the offset is negative or exceeds the string length.
     */
    public static function prefixLength(string $value, int $offset = 0): int
    {
        if ($offset < 0 || $offset > strlen($value)) {
            throw new InvalidArgumentException('HTTP token offset is outside the string.');
        }

        return strspn(
            $value,
            "!#$%&'*+-.^_\x60|~0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz",
            $offset,
        );
    }
}
