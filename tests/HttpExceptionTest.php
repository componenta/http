<?php

declare(strict_types=1);

namespace Componenta\Http\Tests;

use Componenta\Http\Exception\ContentTooLargeException;
use Componenta\Http\Exception\HttpExceptionFactory;
use Componenta\Http\Exception\MethodNotAllowedException;
use Componenta\Http\Exception\RangeNotSatisfiableException;
use Componenta\Http\Exception\ServiceUnavailableException;
use Componenta\Http\Exception\TooManyRequestsException;
use Componenta\Http\Exception\UnauthorizedException;
use Componenta\Http\Exception\UnprocessableEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HttpExceptionTest extends TestCase
{
    public static function negativeProtocolNumbers(): iterable
    {
        yield '413 delay' => [static fn() => new ContentTooLargeException(retryAfter: -1)];
        yield '429 delay' => [static fn() => new TooManyRequestsException(-1)];
        yield '503 delay' => [static fn() => new ServiceUnavailableException(-1)];
        yield '416 size' => [static fn() => new RangeNotSatisfiableException(-1)];
    }

    #[DataProvider('negativeProtocolNumbers')]
    public function testRejectsNegativeProtocolNumbers(\Closure $create): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $create();
    }

    public function testChallengeRealmEscapesQuotesAndBackslashesWithoutChangingTheRealm(): void
    {
        $exception = UnauthorizedException::basic('Team "A" \\ B');

        self::assertSame('Team "A" \\ B', $exception->realm);
        self::assertSame('Basic realm="Team \\"A\\" \\\\ B"', $exception->headers['WWW-Authenticate']);
    }

    public function testStoresHeaderLinesAsAListOfStrings(): void
    {
        $exception = new TooManyRequestsException();
        $exception->withHeader('X-Quota', ['primary' => 'first', 4 => 'second']);

        self::assertSame(['first', 'second'], $exception->headers['X-Quota']);
        $this->expectException(\InvalidArgumentException::class);
        $exception->withHeader('X-Quota', ['valid', 7]);
    }

    public function testExposesStatusCodeAndHeadersAsProperties(): void
    {
        $exception = new MethodNotAllowedException(['GET', 'POST']);

        self::assertSame(405, $exception->statusCode);
        self::assertSame(405, $exception->getCode());
        self::assertSame(['Allow' => 'GET, POST'], $exception->headers);
    }

    public function testExposesPayloadProperties(): void
    {
        $validation = new UnprocessableEntityException(['email' => ['Invalid email']]);
        $rateLimit = new TooManyRequestsException(retryAfter: 60);
        $auth = UnauthorizedException::basic('Admin');

        self::assertSame(['email' => ['Invalid email']], $validation->errors);
        self::assertSame(60, $rateLimit->retryAfter);
        self::assertSame(['Retry-After' => '60'], $rateLimit->headers);
        self::assertSame('Basic', $auth->scheme);
        self::assertSame('Admin', $auth->realm);
        self::assertSame(['WWW-Authenticate' => 'Basic realm="Admin"'], $auth->headers);
    }

    public function testReplacesAHeaderRegardlessOfCase(): void
    {
        $cause = new \RuntimeException('Request quota exhausted.');
        $exception = new TooManyRequestsException(retryAfter: 10, previous: $cause);
        $exception->withHeader('X-Quota', 'available');
        self::assertSame($exception, $exception->withHeader('retry-after', '30'));
        self::assertSame(['Retry-After' => '30', 'X-Quota' => 'available'], $exception->headers);
        $exception->withHeader('Retry-After', '60');
        self::assertSame(['Retry-After' => '60', 'X-Quota' => 'available'], $exception->headers);
        self::assertSame($cause, $exception->getPrevious());
    }

    public function testTakesOwnershipOfHeaderValues(): void
    {
        $value = 'first';
        $exception = new TooManyRequestsException();
        $exception->withHeader('X-Quota', [&$value, 'second']);
        $value = 'changed by caller';
        $snapshot = $exception->headers;
        $snapshot['X-Quota'][0] = 'changed through snapshot';

        self::assertSame('changed by caller', $value);
        self::assertSame(['X-Quota' => ['first', 'second']], $exception->headers);
    }

    public function testFactoryUsesStatusCodeProperty(): void
    {
        self::assertTrue(HttpExceptionFactory::isClientError(HttpExceptionFactory::fromStatusCode(404)));
        self::assertTrue(HttpExceptionFactory::isServerError(HttpExceptionFactory::fromStatusCode(503)));
    }

    public function testMethodNotAllowedPreservesCaseAndAllowsEmptyList(): void
    {
        $exception = new MethodNotAllowedException(['GET', 'get', 'M-SEARCH']);
        self::assertSame(['Allow' => 'GET, get, M-SEARCH'], $exception->headers);
        self::assertSame(['Allow' => ''], HttpExceptionFactory::fromStatusCode(405)->headers);
    }

    public function testMethodNotAllowedDetachesCallerOwnedReferences(): void
    {
        $method = 'GET';
        $other = 'get';
        $exception = new MethodNotAllowedException([&$method, &$other]);
        $method = 'POST';
        $other = "invalid method";

        self::assertSame(['GET', 'get'], $exception->allowedMethods);
        self::assertSame(['Allow' => 'GET, get'], $exception->headers);
    }

    #[DataProvider('invalidAllowedMethods')]
    public function testMethodNotAllowedRejectsInvalidTokens(mixed $method): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new MethodNotAllowedException(['GET', $method]);
    }

    public static function invalidAllowedMethods(): iterable
    {
        foreach (['', ' GET', 'GET, POST', "GET\r\nX-Injected: yes", 123, null] as $method) {
            yield [$method];
        }
    }
}
