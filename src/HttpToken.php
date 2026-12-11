<?php

declare(strict_types=1);

namespace Componenta\Http;

/** Lexical validator for HTTP tokens as defined in RFC 9110, section 5.6.2. */
final class HttpToken
{
    private function __construct() {}

    public static function isValid(string $value): bool
    {
        return $value !== ''
            && strspn(
                $value,
                "!#$%&'*+-.^_\x60|~0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz",
            ) === strlen($value);
    }
}
