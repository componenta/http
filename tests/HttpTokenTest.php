<?php

declare(strict_types=1);

namespace Componenta\Http\Tests;

use Componenta\Http\HttpToken;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HttpTokenTest extends TestCase
{
    public function testReadsOnlyTokenBytesFromTheRequestedOffset(): void
    {
        self::assertSame(5, HttpToken::prefixLength(" \xff:A+0^z;next", 3));
        self::assertSame(3, HttpToken::prefixLength('abc/def'));
    }

    public function testAnEmptySuffixOrDelimiterHasNoTokenPrefix(): void
    {
        self::assertSame(0, HttpToken::prefixLength('abc;def', 3));
        self::assertSame(0, HttpToken::prefixLength('abc', 3));
        self::assertSame(0, HttpToken::prefixLength(''));
        self::assertFalse(HttpToken::isValid(''));
    }

    public function testWholeTokensAndPrefixesAtAnOffsetFollowTheSameRfcGrammar(): void
    {
        for ($byte = 0; $byte < 256; ++$byte) {
            $character = chr($byte);
            $valid = preg_match('/\A[!#$%&\x27*+.^_\x60|~0-9A-Za-z-]\z/D', $character) === 1;
            $token = 'a' . $character . 'z';
            self::assertSame($valid, HttpToken::isValid($token), "Byte $byte");
            self::assertSame($valid ? 3 : 1, HttpToken::prefixLength(';' . $token . '=', 1), "Byte $byte");
        }
    }

    #[DataProvider('invalidOffsets')]
    public function testRejectsOffsetsOutsideTheString(int $offset): void
    {
        $this->expectException(InvalidArgumentException::class);
        HttpToken::prefixLength('abc', $offset);
    }

    /** @return iterable<string, array{int}> */
    public static function invalidOffsets(): iterable
    {
        yield 'negative' => [-1];
        yield 'past the end' => [4];
    }
}
