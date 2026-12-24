# Componenta HTTP

Минимальные HTTP-примитивы, общие для HTTP-пакетов Componenta.

Этот пакет намеренно не содержит реализацию PSR-7, фабрики PSR-17, промежуточные обработчики, построитель ответов, создание запроса, отправку ответа клиенту, роутер или рантайм приложения. Эти части вынесены в отдельные пакеты, чтобы `componenta/http` оставался пакетом без зависимостей.

## Граница пакета

| Есть в этом пакете | Находится в другом пакете |
|---|---|
| Объект значения `Componenta\Http\HttpMethod`. | Реализации PSR-7 подключаются через интеграционные пакеты `componenta/http-psr-*`. |
| Константы `Componenta\Http\Header`. | Создание PSR-запроса находится в `componenta/http-psr`. |
| HTTP-исключения и `HttpExceptionFactory`. | Построение ответов находится в `componenta/http-responder`. |
| Нет рантайм-связки и конфигурационного провайдера. | Отправка ответа клиенту находится в `componenta/http-emitter`. |
|  | Промежуточные обработчики разделены между `componenta/http-body-parsing-middleware`, `componenta/http-cors-middleware`, `componenta/http-csrf-middleware`, `componenta/http-throttle-middleware` и `componenta/http-trusted-proxy-middleware`. |
|  | Построение URL пагинации находится в `componenta/http-pagination`. |

## Установка

```bash
composer require componenta/http
```

## Требования

- PHP `^8.4`

У пакета нет Composer-зависимостей.

## HTTP-метод

`HttpMethod` проверяет синтаксис HTTP-метода с учётом регистра согласно RFC 9110.

```php
use Componenta\Http\HttpMethod;

$method = HttpMethod::from('POST');

$method->value;        // POST
$method->isSafe;       // false
$method->isIdempotent; // false
```

Для стандартных методов есть готовые фабрики:

```php
HttpMethod::get();
HttpMethod::post();
HttpMethod::put();
HttpMethod::delete();
HttpMethod::patch();
```

| API | Назначение |
|---|---|
| `isValid(string $method): bool` | Проверяет синтаксис без изменения входной строки. |
| `assertValid(string $method): void` | Выбрасывает `InvalidArgumentException` при некорректном токене. |
| `from(string $method): HttpMethod` | Создаёт метод, переиспользуя известные неизменяемые экземпляры; ошибочный ввод вызывает исключение. |
| `tryFrom(string $method): ?HttpMethod` | Возвращает PHP `null` при некорректном вводе. |
| `isSafe`, `isIdempotent` | Классифицируют известные методы; для неизвестных токенов возвращают false. |
| `isStandard`, `isCustom` | Различают девять встроенных методов и методы расширений. |
| `standardValues()`, `all()` | Возвращают строки и объекты встроенных методов соответственно. |
| `equals(HttpMethod|string $other): bool` | Сравнивает точное написание с учётом регистра. |

Регистр пользовательских методов сохраняется: `get` и `GET` различны. Произвольные методы расширений не кешируются. Требования к телу запроса и допустимость кеширования ответа определяет потребитель или соответствующая политика протокола, а не объект HTTP-метода.

## Origin

`Origin` представляет один источник HTTP(S) или сериализованный непрозрачный маркер `null`. Схема и имя узла приводятся к нижнему регистру, IPv6 приводится к формату узла WHATWG URL (включая адреса со встроенным IPv4), независимо от текстового представления в операционной системе, стандартный порт опускается. Это строгий разбор ASCII без зависимостей, а не универсальный разбор URL или IDNA. Неоднозначные числовые имена узлов (например, `127.1`, восьмеричные или шестнадцатеричные IPv4 и числовая последняя метка домена) отклоняются во избежание расхождений с разбором адресов в браузерах.

| API | Назначение |
|---|---|
| `Origin::fromSerialized(string $value): ?Origin` | Разбирает один сериализованный источник; при ошибке возвращает PHP `null`. |
| `Origin::fromUri(string $value): ?Origin` | Извлекает источник из абсолютного HTTP(S)-адреса; отклоняет сведения о пользователе, пробелы, управляющие символы и обратные косые черты. |
| `Origin::fromComponents(string $scheme, string $host, ?int $port = null): ?Origin` | Создаёт источник из компонентов адреса; IPv6 указывается в квадратных скобках. |
| `$origin->opaque` | Признак непрозрачного маркера; не устанавливает доверие. |
| `scheme(): ?string`, `hostWithPort(): ?string` | Возвращают нормализованные компоненты или PHP `null` для непрозрачного маркера. |
| `equals(Origin $other): bool` | Сравнивает конкретные источники; непрозрачные маркеры не совпадают даже с самими собой. |
| `__toString(): string` | Возвращает нормализованное строковое представление. |

Проверка доверия, списки разрешённых источников, обработка подстановочных символов и доверенных прокси остаются ответственностью потребителей.

## Заголовки

`Header` группирует распространённые имена HTTP-заголовков в константы и содержит списки заголовков запроса, ответа, безопасности, кеша и CORS.

`isRequestHeader()` и `isResponseHeader()` сравнивают имена без учёта регистра. В списках сохраняется исходное написание.

```php
use Componenta\Http\Header;

$response = $response->withHeader(Header::CONTENT_TYPE, 'application/json');

Header::isRequestHeader(Header::AUTHORIZATION); // true
Header::getSecurityHeaders();                   // list<string>
```

Класс является статическим помощником и не предназначен для создания экземпляров.

## Объединение заголовков Vary

`Vary::merge($lines, ...$fields)` возвращает список имён полей. Метод разбивает строки по запятым, пропускает пустые элементы и сравнивает имена без учёта регистра. Порядок и написание определяет первое вхождение. Если среди значений есть `*`, результатом будет `['*']`.

```php
use Componenta\Http\Vary;

Vary::merge(['Accept, origin', 'ACCEPT'], 'Origin', 'Referer');
// ['Accept', 'origin', 'Referer']
```

## HTTP-исключения

Все исключения под конкретные статусы наследуют `Componenta\Http\Exception\HttpException`.

```php
use Componenta\Http\Exception\NotFoundException;

throw new NotFoundException('Post not found');
```

`HttpException` предоставляет:

| API | Значение |
|---|---|
| `$exception->statusCode` | HTTP-статус. |
| `$exception->headers` | Заголовки, которые генератор HTTP-ответа об ошибке может перенести в ответ. |
| `withHeader(string $name, string\|array $value)` | Устанавливает поле без учёта регистра и возвращает тот же экземпляр исключения. Значения массива копируются как список строк в исходном порядке. |

Нестроковые элементы массива, отрицательная задержка повтора и отрицательный размер ресурса вызывают `InvalidArgumentException`. Оба числа могут быть нулевыми. При формировании заголовка Basic и Bearer экранируют кавычки и обратные косые черты в значении `realm`.

Используйте `HttpExceptionFactory::fromStatusCode()`, если статус известен только во время выполнения.

```php
use Componenta\Http\Exception\HttpExceptionFactory;

$exception = HttpExceptionFactory::fromStatusCode(409, 'Revision conflict');
```

`HttpExceptionFactory::isClientError()` и `HttpExceptionFactory::isServerError()` классифицируют существующие экземпляры `HttpException`.

Часть исключений под конкретные статусы хранит данные, которые нужны для корректного HTTP-ответа:

| Исключение | Дополнительное поведение |
|---|---|
| `UnauthorizedException::basic()` / `UnauthorizedException::bearer()` | Добавляет заголовок `WWW-Authenticate`. |
| `MethodNotAllowedException` | Принимает список разрешённых методов и добавляет заголовок `Allow`. |
| `ContentTooLargeException`, `TooManyRequestsException`, `ServiceUnavailableException` | Принимают необязательную задержку повтора и добавляют `Retry-After`. |
| `ServiceUnavailableException::maintenance()` | Вычисляет `Retry-After` по времени окончания технических работ. |
| `RangeNotSatisfiableException` | Принимает полный размер ресурса и добавляет `Content-Range`. |
| `UpgradeRequiredException` | Принимает целевой протокол и добавляет `Upgrade`. |

`HttpExceptionFactory::fromStatusCode()` создаёт общие экземпляры. Если ответ должен содержать эти заголовки, лучше использовать конкретные конструкторы из таблицы выше.

## Связанные пакеты

| Пакет | Ответственность |
|---|---|
| [`componenta/http-psr`](../http-psr/README.ru.md) | Создаёт PSR-7 серверные запросы через настроенные фабрики. |
| [`componenta/http-responder`](../http-responder/README.ru.md) | Создаёт PSR-7 ответы из распространённых PHP-значений. |
| [`componenta/http-emitter`](../http-emitter/README.ru.md) | Отправляет PSR-7 ответы в выходной поток PHP. |
| [`componenta/app-http`](../app-http/README.ru.md) | Запускает HTTP-приложения Componenta. |
