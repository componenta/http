# Componenta HTTP

Minimal HTTP primitives shared by Componenta HTTP packages.

This package intentionally has no PSR-7 implementation, PSR-17 factory, middleware, responder, request creator, emitter, router, or application runtime. Those pieces live in separate packages so `componenta/http` can stay dependency-free.

## Package Boundary

| Included here | Provided by another package |
|---|---|
| `Componenta\Http\HttpMethod` value object. | PSR-7 request/response implementations are installed through `componenta/http-psr-*` integration packages. |
| `Componenta\Http\Header` constants. | PSR request creation is in `componenta/http-psr`. |
| HTTP exception classes and `HttpExceptionFactory`. | Response building is in `componenta/http-responder`. |
| No runtime wiring or config provider. | Response emission is in `componenta/http-emitter`. |
|  | Middleware is split into `componenta/http-body-parsing-middleware`, `componenta/http-cors-middleware`, `componenta/http-csrf-middleware`, `componenta/http-throttle-middleware`, and `componenta/http-trusted-proxy-middleware`. |
|  | Pagination URL helpers are in `componenta/http-pagination`. |

## Installation

```bash
composer require componenta/http
```

## Requirements

- PHP `^8.4`

The package has no Composer dependencies.

## HTTP Method

`HttpMethod` validates case-sensitive HTTP method tokens according to RFC 9110.

```php
use Componenta\Http\HttpMethod;

$method = HttpMethod::from('POST');

$method->value;        // POST
$method->isSafe;       // false
$method->isIdempotent; // false
```

Standard helpers are available for common methods:

```php
HttpMethod::get();
HttpMethod::post();
HttpMethod::put();
HttpMethod::delete();
HttpMethod::patch();
```

| API | Meaning |
|---|---|
| `isValid(string $method): bool` | Check token syntax without altering the input. |
| `assertValid(string $method): void` | Throw `InvalidArgumentException` for a malformed token. |
| `from(string $method): HttpMethod` | Create a method, reusing known immutable instances; invalid input throws. |
| `tryFrom(string $method): ?HttpMethod` | Return PHP `null` for malformed input. |
| `isSafe`, `isIdempotent` | Classify known methods; unknown tokens conservatively return false. |
| `isStandard`, `isCustom` | Distinguish the nine built-in methods from extension tokens. |
| `standardValues()`, `all()` | Built-in method strings and objects, respectively. |
| `equals(HttpMethod|string $other): bool` | Compare exact case-sensitive spelling. |

Custom tokens retain their case: `get` and `GET` are distinct. Arbitrary extension methods are not cached. Request content requirements and response cache eligibility depend on the consuming application or protocol policy, not the method value object.

## Origin

`Origin` represents a single HTTP(S) origin or the serialized opaque marker `null`. Scheme and host are lowercased, IPv6 is serialized in WHATWG URL host format (including IPv4-mapped addresses), independently of the platform's native text formatter, and default ports are omitted. It is a dependency-free, strict ASCII parser, not a general URL or IDNA parser. Noncanonical numeric hosts (such as `127.1`, octal or hexadecimal IPv4, or a final numeric DNS label) are rejected to avoid disagreement with browser URL parsing.

| API | Meaning |
|---|---|
| `Origin::fromSerialized(string $value): ?Origin` | Parse a single serialized origin; invalid input returns PHP `null`. |
| `Origin::fromUri(string $value): ?Origin` | Extract an origin from an absolute HTTP(S) URI; rejects userinfo, whitespace, controls and backslashes. |
| `Origin::fromComponents(string $scheme, string $host, ?int $port = null): ?Origin` | Construct from URI components; IPv6 must be bracketed. |
| `$origin->opaque` | Indicates the opaque marker; it does not establish trust. |
| `scheme(): ?string`, `hostWithPort(): ?string` | Return canonical components, or PHP `null` for an opaque marker. |
| `equals(Origin $other): bool` | Compare concrete origins; opaque markers never match, even themselves. |
| `__toString(): string` | Canonical serialization. |

Authorization, origin allowlists, wildcard behavior and trusted proxy handling remain the responsibility of consumers.

## Header Constants

`Header` groups common HTTP header names as constants and includes helper lists for request, response, security, cache, and CORS headers.

`isRequestHeader()` and `isResponseHeader()` match names case-insensitively. The lists retain their original spelling.

```php
use Componenta\Http\Header;

$response = $response->withHeader(Header::CONTENT_TYPE, 'application/json');

Header::isRequestHeader(Header::AUTHORIZATION); // true
Header::getSecurityHeaders();                   // list<string>
```

The class is a static helper and is not meant to be instantiated.

## Merging Vary headers

`Vary::merge($lines, ...$fields)` returns a list of field names. It splits comma-separated lines, skips empty entries and keeps the order and spelling of the first occurrence of each name, ignoring case. A wildcard anywhere in the input yields `['*']`.

```php
use Componenta\Http\Vary;

Vary::merge(['Accept, origin', 'ACCEPT'], 'Origin', 'Referer');
// ['Accept', 'origin', 'Referer']
```

## HTTP Exceptions

All status-specific exceptions extend `Componenta\Http\Exception\HttpException`.

```php
use Componenta\Http\Exception\NotFoundException;

throw new NotFoundException('Post not found');
```

`HttpException` exposes:

| API | Meaning |
|---|---|
| `$exception->statusCode` | HTTP status code. |
| `$exception->headers` | Headers that an HTTP error response generator may copy to the response. |
| `withHeader(string $name, string\|array $value)` | Sets a field case-insensitively and returns the same exception. Array values are copied as an ordered list of strings. |

Non-string array entries, negative retry delays and negative resource sizes raise `InvalidArgumentException`. Zero is valid for both numeric fields. The Basic and Bearer helpers escape quotes and backslashes in the transmitted realm.

Use `HttpExceptionFactory::fromStatusCode()` when the status code is known only at runtime.

```php
use Componenta\Http\Exception\HttpExceptionFactory;

$exception = HttpExceptionFactory::fromStatusCode(409, 'Revision conflict');
```

`HttpExceptionFactory::isClientError()` and `HttpExceptionFactory::isServerError()` classify existing `HttpException` instances.

Some status-specific exceptions also store data that is needed to build a correct HTTP response:

| Exception | Extra behavior |
|---|---|
| `UnauthorizedException::basic()` / `UnauthorizedException::bearer()` | Adds the `WWW-Authenticate` header. |
| `MethodNotAllowedException` | Requires the allowed methods list and adds the `Allow` header. |
| `ContentTooLargeException`, `TooManyRequestsException`, `ServiceUnavailableException` | Accept an optional retry delay and add `Retry-After`. |
| `ServiceUnavailableException::maintenance()` | Calculates `Retry-After` from a maintenance end time. |
| `RangeNotSatisfiableException` | Requires the total resource size and adds `Content-Range`. |
| `UpgradeRequiredException` | Requires the target protocol and adds `Upgrade`. |

`HttpExceptionFactory::fromStatusCode()` creates generic instances. Prefer the concrete constructors above when the response must include these headers.

## Related Packages

| Package | Responsibility |
|---|---|
| [`componenta/http-psr`](../http-psr/README.md) | Creates PSR-7 server requests through configured factories. |
| [`componenta/http-responder`](../http-responder/README.md) | Builds PSR-7 responses from common PHP values. |
| [`componenta/http-emitter`](../http-emitter/README.md) | Emits PSR-7 responses to PHP output. |
| [`componenta/app-http`](../app-http/README.md) | Runs Componenta HTTP applications. |
