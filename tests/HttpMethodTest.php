<?php

declare(strict_types=1);

namespace Componenta\Http\Tests;

use Componenta\Http\HttpMethod;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HttpMethodTest extends TestCase
{
    public function testStandardMethodsAreClassifiedAndCached(): void
    {
        $method = HttpMethod::from('GET');
        self::assertSame(HttpMethod::get(), $method);
        self::assertSame($method, HttpMethod::tryFrom('GET'));
        self::assertSame('GET', (string) $method);
        self::assertTrue($method->isSafe);
        self::assertTrue($method->isIdempotent);
        self::assertTrue($method->isStandard);
        self::assertFalse($method->isCustom);
        self::assertFalse(HttpMethod::post()->isSafe);
        self::assertFalse(HttpMethod::post()->isIdempotent);
        self::assertTrue(HttpMethod::put()->isIdempotent);
        self::assertSame(HttpMethod::standardValues(), array_map(strval(...), HttpMethod::all()));
    }

    public function testStandardMethodNamesMustMatchTheWholeToken(): void
    {
        foreach (HttpMethod::standardValues() as $method) {
            self::assertTrue(HttpMethod::isValid($method), $method);
            self::assertTrue(HttpMethod::from($method . '-X')->isCustom, $method);
            self::assertNull(HttpMethod::tryFrom($method . "\0"), $method);
        }
    }

    public function testCaseAndExtensionTokensArePreserved(): void
    {
        $method = HttpMethod::from('get');
        self::assertSame('get', $method->value);
        self::assertTrue($method->isCustom);
        self::assertFalse($method->isSafe);
        self::assertFalse($method->isIdempotent);
        self::assertFalse($method->equals('GET'));
        self::assertTrue($method->equals(new HttpMethod('get')));
        self::assertTrue(HttpMethod::isValid("A!#$%&'*+-.^_\x60|~0z"));
        HttpMethod::assertValid('M-SEARCH');
        self::assertSame('M-SEARCH', HttpMethod::from('M-SEARCH')->value);
        self::assertNotSame(HttpMethod::from('Custom'), HttpMethod::from('Custom'));
    }

    #[DataProvider('invalidTokens')]
    public function testInvalidTokens(string $token): void
    {
        self::assertFalse(HttpMethod::isValid($token));
        self::assertNull(HttpMethod::tryFrom($token));
        self::assertFalse(HttpMethod::isSafe($token));
        self::assertFalse(HttpMethod::get()->equals($token));
        $this->expectException(InvalidArgumentException::class);
        new HttpMethod($token);
    }

    public static function invalidTokens(): iterable
    {
        foreach (['', ' ', ' GET', 'GET ', "GET\r\n", "GE\0T", "GE\tT", 'GET/POST', 'a:b', 'a,b', 'é', "\x7f"] as $token) {
            yield [$token];
        }
    }

    public function testAllSingleByteTokensMatchRfcGrammar(): void
    {
        for ($i = 0; $i < 256; ++$i) {
            $token = chr($i);
            $expected = preg_match('/\A[!#$%&\x27*+.^_\x60|~0-9A-Za-z-]\z/D', $token) === 1;
            self::assertSame($expected, HttpMethod::isValid($token));
        }
    }

    public function testAssertValidRejectsInsteadOfRepairingInvalidToken(): void
    {
        $this->expectException(InvalidArgumentException::class);
        HttpMethod::assertValid(' GET ');
    }

    public function testSerializationReconstructsDerivedProperties(): void
    {
        foreach (['GET', 'get', 'PUT', 'm-Search'] as $value) {
            $method = HttpMethod::from($value);
            $restored = unserialize(serialize($method), ['allowed_classes' => [HttpMethod::class]]);
            self::assertInstanceOf(HttpMethod::class, $restored);
            self::assertEquals($method, $restored);
        }
    }

    #[DataProvider('invalidSerializedMethods')]
    public function testRejectsMalformedSerializedState(array $data): void
    {
        $class = HttpMethod::class;
        $payload = sprintf('O:%d:"%s":%d:{%s}', strlen($class), $class, count($data),
            implode('', array_map(static fn ($key, $value): string => serialize($key) . serialize($value), array_keys($data), $data)));
        $this->expectException(InvalidArgumentException::class);
        unserialize($payload, ['allowed_classes' => [$class]]);
    }

    public static function invalidSerializedMethods(): iterable
    {
        yield 'invalid token' => [['value' => "GET\n"]];
        yield 'forged classification' => [['value' => 'POST', 'isSafe' => true]];
        yield 'wrong type' => [['value' => 42]];
        yield 'missing token' => [[]];
    }
}
