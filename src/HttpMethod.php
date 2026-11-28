<?php

declare(strict_types=1);

namespace Componenta\Http;

use InvalidArgumentException;

/** A case-sensitive HTTP method token (RFC 9110, sections 5.6.2 and 9.1). */
final readonly class HttpMethod implements \Stringable
{
    public const string GET = 'GET';
    public const string POST = 'POST';
    public const string PUT = 'PUT';
    public const string DELETE = 'DELETE';
    public const string PATCH = 'PATCH';
    public const string HEAD = 'HEAD';
    public const string OPTIONS = 'OPTIONS';
    public const string TRACE = 'TRACE';
    public const string CONNECT = 'CONNECT';

    public bool $isSafe;
    public bool $isIdempotent;

    /** Conservative default cache policy, not a guarantee of response cacheability. */
    public bool $isCacheable;

    /** @deprecated This is a heuristic, not an HTTP requirement. */
    public bool $requiresBody;

    public bool $isStandard;
    public bool $isCustom;

    public function __construct(public string $value)
    {
        self::normalize($value);
        $this->isSafe = self::isSafe($value);
        $this->isIdempotent = self::isIdempotent($value);
        $this->isCacheable = self::isCacheable($value);
        $this->requiresBody = self::requiresBody($value);
        $this->isStandard = self::isStandardMethod($value);
        $this->isCustom = !$this->isStandard;
    }

    public static function isValid(string $method): bool
    {
        return $method !== ''
            && strspn($method, "!#$%&'*+-.^_\x60|~0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz") === strlen($method);
    }

    /** Validate a method without changing its spelling. */
    public static function normalize(string $method): string
    {
        if (!self::isValid($method)) {
            throw new InvalidArgumentException('Invalid HTTP method token.');
        }

        return $method;
    }

    public static function from(string $method): self
    {
        return match ($method) {
            self::GET => self::get(),
            self::POST => self::post(),
            self::PUT => self::put(),
            self::DELETE => self::delete(),
            self::PATCH => self::patch(),
            self::HEAD => self::head(),
            self::OPTIONS => self::options(),
            self::TRACE => self::trace(),
            self::CONNECT => self::connect(),
            default => new self($method),
        };
    }

    public static function tryFrom(string $method): ?self
    {
        return self::isValid($method) ? self::from($method) : null;
    }

    public static function get(): self
    {
        static $instance;
        return $instance ??= new self(self::GET);
    }

    public static function post(): self
    {
        static $instance;
        return $instance ??= new self(self::POST);
    }

    public static function put(): self
    {
        static $instance;
        return $instance ??= new self(self::PUT);
    }

    public static function delete(): self
    {
        static $instance;
        return $instance ??= new self(self::DELETE);
    }

    public static function patch(): self
    {
        static $instance;
        return $instance ??= new self(self::PATCH);
    }

    public static function head(): self
    {
        static $instance;
        return $instance ??= new self(self::HEAD);
    }

    public static function options(): self
    {
        static $instance;
        return $instance ??= new self(self::OPTIONS);
    }

    public static function trace(): self
    {
        static $instance;
        return $instance ??= new self(self::TRACE);
    }

    public static function connect(): self
    {
        static $instance;
        return $instance ??= new self(self::CONNECT);
    }

    public static function isSafe(string $method): bool
    {
        return match ($method) {
            self::GET, self::HEAD, self::OPTIONS, self::TRACE => true,
            default => false,
        };
    }

    public static function isIdempotent(string $method): bool
    {
        return self::isSafe($method) || $method === self::PUT || $method === self::DELETE;
    }

    /** Whether this method is cacheable by conservative default policy. */
    public static function isCacheable(string $method): bool
    {
        return $method === self::GET || $method === self::HEAD;
    }

    /** @deprecated Typical body usage does not imply a required body. */
    public static function requiresBody(string $method): bool
    {
        return match ($method) {
            self::POST, self::PUT, self::PATCH => true,
            default => false,
        };
    }

    public static function isStandardMethod(string $method): bool
    {
        return match ($method) {
            self::GET, self::POST, self::PUT, self::DELETE, self::PATCH,
            self::HEAD, self::OPTIONS, self::TRACE, self::CONNECT => true,
            default => false,
        };
    }

    /** @return list<self> */
    public static function safeMethods(): array
    {
        return [self::get(), self::head(), self::options(), self::trace()];
    }

    /** @return list<self> */
    public static function idempotentMethods(): array
    {
        return [...self::safeMethods(), self::put(), self::delete()];
    }

    /** @return list<string> */
    public static function standardValues(): array
    {
        return [
            self::GET, self::POST, self::PUT, self::DELETE, self::PATCH,
            self::HEAD, self::OPTIONS, self::TRACE, self::CONNECT,
        ];
    }

    /** @return list<self> */
    public static function all(): array
    {
        return [
            self::get(), self::post(), self::put(), self::delete(), self::patch(),
            self::head(), self::options(), self::trace(), self::connect(),
        ];
    }

    /** @return list<string> */
    public static function allValues(): array
    {
        return self::standardValues();
    }

    public function equals(self|string $other): bool
    {
        return $this->value === ($other instanceof self ? $other->value : $other);
    }

    /** @return array{value: string} */
    public function __serialize(): array
    {
        return ['value' => $this->value];
    }

    /** @param array<array-key, mixed> $data */
    public function __unserialize(array $data): void
    {
        if (count($data) !== 1 || !is_string($data['value'] ?? null)) {
            throw new InvalidArgumentException('Invalid serialized HTTP method.');
        }

        $this->__construct($data['value']);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
