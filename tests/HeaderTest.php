<?php

declare(strict_types=1);

namespace Componenta\Http\Tests;

use Componenta\Http\Header;
use PHPUnit\Framework\TestCase;

final class HeaderTest extends TestCase
{
    public function testClassifiesFieldNamesWithoutRegardToAsciiCase(): void
    {
        self::assertTrue(Header::isRequestHeader('authorization'));
        self::assertTrue(Header::isResponseHeader('cOnTeNt-TyPe'));
        self::assertFalse(Header::isRequestHeader('Set-Cookie'));
        self::assertFalse(Header::isResponseHeader('Content-Type '));
    }

    public function testClassifiesCommonHeaderGroups(): void
    {
        self::assertTrue(Header::isRequestHeader(Header::AUTHORIZATION));
        self::assertTrue(Header::isResponseHeader(Header::CONTENT_TYPE));
        self::assertContains(Header::STRICT_TRANSPORT_SECURITY, Header::getSecurityHeaders());
        self::assertContains(Header::CACHE_CONTROL, Header::getCachingHeaders());
        self::assertContains(Header::ORIGIN, Header::getCorsHeaders());
    }
}
