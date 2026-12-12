<?php

declare(strict_types=1);

namespace Componenta\Http\Tests;

use Componenta\Http\Vary;
use PHPUnit\Framework\TestCase;

final class VaryTest extends TestCase
{
    public function testMergesLinesAndFieldsInOrderKeepingTheFirstSpelling(): void
    {
        self::assertSame(
            ['Accept-Encoding', 'oRiGin', 'X-Locale', 'Referer'],
            Vary::merge(['Accept-Encoding, oRiGin, ', 'accept-encoding, , X-Locale'], 'Origin', 'Referer', 'x-locale'),
        );
    }

    public function testKeysCannotOverwriteExistingLines(): void
    {
        self::assertSame(['Accept', 'Origin'], Vary::merge(['key' => 'Accept'], ...['key' => 'Origin']));
    }

    public function testWildcardSupersedesAllExistingAndAddedNames(): void
    {
        self::assertSame(['*'], Vary::merge(['Origin', 'Referer, *, X-Locale'], 'Accept'));
        self::assertSame(['*'], Vary::merge(['Accept'], 'Origin', ' * ', 'Referer'));
    }

    public function testIgnoresEmptyElementsAndTrimsWhitespace(): void
    {
        self::assertSame([], Vary::merge([]));
        self::assertSame([], Vary::merge(['', ", \t,"], ' '));
        self::assertSame(['Origin', 'Accept'], Vary::merge(["\tOrigin , "], ' Accept '));
    }
}
