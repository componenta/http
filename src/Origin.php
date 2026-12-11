<?php

declare(strict_types=1);

namespace Componenta\Http;

/**
 * A single serialized HTTP(S) origin, or the opaque marker "null".
 * Parsing is deliberately restricted to ASCII hostnames and IP literals.
 * An opaque marker does not identify an origin and cannot establish same-origin.
 */
final readonly class Origin implements \Stringable
{
    private function __construct(
        private string $value,
        public bool $opaque,
    ) {}

    /**
     * Parse the single Origin value, falling back to Referer only when Origin
     * is absent. A null array means the corresponding header is absent.
     *
     * @param array<array-key, string>|null $origin
     * @param array<array-key, string>|null $referer
     */
    public static function fromRequestHeaders(?array $origin, ?array $referer): ?self
    {
        $values = $origin ?? $referer;
        if ($values === null || count($values) !== 1) {
            return null;
        }

        $value = array_values($values)[0];

        return $origin === null ? self::fromUri($value) : self::fromSerialized($value);
    }

    /** Parse an Origin field value, not a URI or a list of origins. */
    public static function fromSerialized(string $value): ?self
    {
        if ($value === 'null') {
            return new self('null', true);
        }

        if (preg_match('~\A(https?)://(\[[0-9A-Fa-f:.]+\]|[A-Za-z0-9.-]+)(?::([0-9]{1,5}))?\z~iD', $value, $parts) !== 1) {
            return null;
        }

        return self::fromComponents($parts[1], $parts[2], isset($parts[3]) ? (int) $parts[3] : null);
    }

    /** Extract the origin of an absolute HTTP(S) resource URI. */
    public static function fromUri(string $value): ?self
    {
        if (str_contains($value, '\\')
            || preg_match('/[\x00-\x20\x7f]/', $value) !== 0
            || preg_match('~\A(https?://[^/?#]+)(?:[/?#].*)?\z~iD', $value, $parts) !== 1) {
            return null;
        }

        return self::fromSerialized($parts[1]);
    }

    /** Construct from URI components; IPv6 literals must include brackets. */
    public static function fromComponents(string $scheme, string $host, ?int $port = null): ?self
    {
        $scheme = strtolower($scheme);
        if ($scheme !== 'http' && $scheme !== 'https') {
            return null;
        }

        $host = strtolower($host);
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            $address = substr($host, 1, -1);
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
                return null;
            }
            $binary = inet_pton($address);
            if ($binary === false) {
                return null;
            }
            $host = '[' . self::serializeIpv6($binary) . ']';
        } elseif (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            if (preg_match('/\A[A-Za-z0-9.-]+\z/D', $host) !== 1
                || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
                // A browser interprets a final numeric label as IPv4 syntax, not DNS.
                // Accept only canonical dotted-decimal IPv4 (handled above).
                || preg_match('/(?:\A|\.)(?:[0-9]+|0x[0-9a-f]*)\.?\z/D', $host) !== 0) {
                return null;
            }
        }

        if ($port !== null && ($port < 1 || $port > 65535)) {
            return null;
        }

        if (($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443)) {
            $port = null;
        }

        return new self($scheme . '://' . $host . ($port === null ? '' : ':' . $port), false);
    }

    /** Serialize a validated IPv6 address in the WHATWG URL host format. */
    private static function serializeIpv6(string $binary): string
    {
        $pieces = [];
        $bestStart = 0;
        $bestLength = 1;
        $runLength = 0;

        foreach (str_split(bin2hex($binary), 4) as $index => $piece) {
            $pieces[] = ltrim($piece, '0') ?: '0';
            if ($piece === '0000') {
                ++$runLength;
                if ($runLength > $bestLength) {
                    $bestStart = $index - $runLength + 1;
                    $bestLength = $runLength;
                }
            } else {
                $runLength = 0;
            }
        }

        if ($bestLength === 1) {
            return implode(':', $pieces);
        }

        return implode(':', array_slice($pieces, 0, $bestStart))
            . '::'
            . implode(':', array_slice($pieces, $bestStart + $bestLength));
    }

    /** Whether both values identify the same HTTP(S) origin. Opaque markers never match. */
    public function equals(self $other): bool
    {
        return !$this->opaque && !$other->opaque && $this->value === $other->value;
    }

    public function scheme(): ?string
    {
        return $this->opaque ? null : substr($this->value, 0, strpos($this->value, '://'));
    }

    public function hostWithPort(): ?string
    {
        return $this->opaque ? null : substr($this->value, strpos($this->value, '://') + 3);
    }

    /** @return array{value: string} */
    public function __serialize(): array
    {
        return ['value' => $this->value];
    }

    /** @param array<array-key, mixed> $data */
    public function __unserialize(array $data): void
    {
        $origin = count($data) === 1 && is_string($data['value'] ?? null)
            ? self::fromSerialized($data['value'])
            : null;

        if ($origin === null) {
            throw new \InvalidArgumentException('Invalid serialized HTTP origin.');
        }

        $this->__construct($origin->value, $origin->opaque);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
