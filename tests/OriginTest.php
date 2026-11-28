<?php

declare(strict_types=1);

namespace Componenta\Http\Tests;

use Componenta\Http\Origin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OriginTest extends TestCase
{
    #[DataProvider('validOrigins')]
    public function testCanonicalOrigin(string $input, string $expected, string $scheme, string $authority): void
    {
        $origin = Origin::fromSerialized($input);
        self::assertNotNull($origin);
        self::assertFalse($origin->opaque);
        self::assertSame($expected, (string) $origin);
        self::assertSame($scheme, $origin->scheme());
        self::assertSame($authority, $origin->hostWithPort());
        self::assertTrue($origin->equals(Origin::fromSerialized($expected)));
        self::assertTrue($origin->equals(Origin::fromUri($expected . '/path?query=1#fragment')));
    }

    public static function validOrigins(): iterable
    {
        yield ['HTTPS://Example.COM:00443', 'https://example.com', 'https', 'example.com'];
        yield ['http://example.com:80', 'http://example.com', 'http', 'example.com'];
        yield ['https://example.com:80', 'https://example.com:80', 'https', 'example.com:80'];
        yield ['http://example.com:65535', 'http://example.com:65535', 'http', 'example.com:65535'];
        yield ['http://127.0.0.1:8080', 'http://127.0.0.1:8080', 'http', '127.0.0.1:8080'];
        yield ['https://[2001:0DB8:0:0:0:0:0:1]:443', 'https://[2001:db8::1]', 'https', '[2001:db8::1]'];
        yield ['http://[::1]:8080', 'http://[::1]:8080', 'http', '[::1]:8080'];
        yield 'mapped IPv4' => ['https://[::ffff:192.0.2.1]', 'https://[::ffff:c000:201]', 'https', '[::ffff:c000:201]'];
        yield 'compatible IPv4' => ['https://[::192.0.2.1]', 'https://[::c000:201]', 'https', '[::c000:201]'];
        yield 'mapped hexadecimal' => ['http://[0:0:0:0:0:FFFF:C000:0201]:8080', 'http://[::ffff:c000:201]:8080', 'http', '[::ffff:c000:201]:8080'];
        yield 'equal zero runs' => ['https://[1:0:0:2:0:0:3:4]', 'https://[1::2:0:0:3:4]', 'https', '[1::2:0:0:3:4]'];
        yield 'single zero' => ['https://[1:2:3:0:5:6:7:8]', 'https://[1:2:3:0:5:6:7:8]', 'https', '[1:2:3:0:5:6:7:8]'];
        yield 'trailing run' => ['https://[1:2:3:4:0:0:0:0]', 'https://[1:2:3:4::]', 'https', '[1:2:3:4::]'];
        yield 'all zero' => ['https://[0:0:0:0:0:0:0:0]', 'https://[::]', 'https', '[::]'];
        yield ['https://xn--bcher-kva.example', 'https://xn--bcher-kva.example', 'https', 'xn--bcher-kva.example'];
    }

    #[DataProvider('invalidOrigins')]
    public function testMalformedSerializedOrigin(string $value): void
    {
        self::assertNull(Origin::fromSerialized($value));
    }

    public static function invalidOrigins(): iterable
    {
        foreach (['', 'NULL', ' null', 'null ', 'https://', 'https://example.com/', 'https://example.com?x=1',
            'https://example.com#f', 'https://u:p@example.com', 'https://example.com:0',
            'https://example.com:65536', 'https://example.com:+443', 'https://example.com:',
            'https://example.com:443:443', 'https://exa mple.com', "https://example.com\n",
            'https://example.com,https://other.example', 'https://example.com https://other.example',
            'ftp://example.com', 'https://[::zzz]', 'https://[::1%25eth0]', 'https://::1',
            'https://-bad.example', 'https://a..example', 'https://bücher.example'] as $value) {
            yield [$value];
        }
    }

    public function testOpaqueMarkersDoNotEstablishIdentity(): void
    {
        $opaque = Origin::fromSerialized('null');
        self::assertNotNull($opaque);
        self::assertTrue($opaque->opaque);
        self::assertSame('null', (string) $opaque);
        self::assertNull($opaque->scheme());
        self::assertNull($opaque->hostWithPort());
        self::assertFalse($opaque->equals($opaque));
        self::assertFalse($opaque->equals(Origin::fromSerialized('null')));
        self::assertNull(Origin::fromUri('null'));
    }

    public function testComponentsAndUriRespectOriginBoundaries(): void
    {
        $origin = Origin::fromComponents('HTTPS', 'EXAMPLE.COM', 443);
        self::assertNotNull($origin);
        self::assertSame('https://example.com', (string) $origin);
        self::assertFalse($origin->equals(Origin::fromSerialized('http://example.com')));
        self::assertFalse($origin->equals(Origin::fromSerialized('https://example.com:8443')));
        self::assertFalse($origin->equals(Origin::fromSerialized('https://other.example')));
        self::assertNull(Origin::fromComponents('https', '::1', 443));
        self::assertNull(Origin::fromComponents('https', 'example.com', -1));
        self::assertNull(Origin::fromComponents('https', 'example.com', 65536));
        self::assertNull(Origin::fromComponents('ftp', 'example.com'));
        foreach (['/relative', '//example.com/path', 'https://u@example.com/path',
            'https://example.com/a b', "https://example.com/a\tb", 'https://example.com\\@other.example',
            'https://example.com/path\\file', 'https://example.com:0/path'] as $uri) {
            self::assertNull(Origin::fromUri($uri));
        }
    }

    #[DataProvider('ambiguousNumericHosts')]
    public function testRejectsNonCanonicalBrowserIpv4Hosts(string $host): void
    {
        self::assertNull(Origin::fromComponents('https', $host));
        self::assertNull(Origin::fromSerialized('https://' . $host));
        self::assertNull(Origin::fromUri('https://' . $host . '/account'));
    }

    public static function ambiguousNumericHosts(): iterable
    {
        foreach (['127.1', '0127.0.0.1', '2130706433', '0x7f000001', '127.0.0.1.',
            'example.123', 'example.0x12', 'example.0x', 'example.09', '256.0.0.1',
            '0', '0x'] as $host) {
            yield [$host];
        }
    }

    public function testAcceptsUnambiguousAsciiHosts(): void
    {
        foreach (['127.0.0.1', '0.0.0.0', '255.255.255.255', 'localhost',
            'example.test.', '0x12.example', 'example.123a'] as $host) {
            $origin = Origin::fromSerialized('https://' . $host);
            self::assertNotNull($origin);
            self::assertSame('https://' . $host, (string) $origin);
        }
    }

    public function testSerializationPreservesCanonicalValueAndOpacity(): void
    {
        foreach (['https://example.test', 'https://[::1]:8443', 'null'] as $value) {
            $origin = Origin::fromSerialized($value);
            self::assertNotNull($origin);
            $restored = unserialize(serialize($origin), ['allowed_classes' => [Origin::class]]);
            self::assertInstanceOf(Origin::class, $restored);
            self::assertSame($value, (string) $restored);
            self::assertSame($origin->opaque, $restored->opaque);
            self::assertSame(!$origin->opaque, $origin->equals($restored));
        }
    }

    #[DataProvider('invalidSerializedStates')]
    public function testRejectsMalformedSerializedState(array $data): void
    {
        $class = Origin::class;
        $payload = sprintf('O:%d:"%s":%d:{%s}', strlen($class), $class, count($data),
            implode('', array_map(static fn ($key, $value): string => serialize($key) . serialize($value), array_keys($data), $data)));
        $this->expectException(\InvalidArgumentException::class);
        unserialize($payload, ['allowed_classes' => [$class]]);
    }

    public static function invalidSerializedStates(): iterable
    {
        yield 'invalid value' => [['value' => 'https://user@example.test']];
        yield 'forged opacity' => [['value' => 'null', 'opaque' => false]];
        yield 'wrong type' => [['value' => false]];
        yield 'missing origin' => [[]];
    }
}
