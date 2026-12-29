# KaririCode SSE

[![CI](https://github.com/KaririCode-PHP/sse/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/sse/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/sse)](https://packagist.org/packages/kariricode/sse)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.11.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.11.0)

Server-Sent Events: immutable events, a wire format no field value can split, and Last-Event-ID replay.

A browser can keep one HTTP response open and receive events on it, through its
built-in `EventSource`. This library writes that response from PHP, following
WHATWG HTML §9.2. Use it to show the progress of an import, push notifications
or new orders to a dashboard, or send a long answer piece by piece as it is
produced. When a connection drops, the browser reconnects and the server can
send what it missed.

It works in any PHP 8.4 project, without a framework or a running service. You
write the loop that produces the events, in the server you already have.

## Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Events and the wire format](#events-and-the-wire-format)
- [Replay after reconnection](#replay-after-reconnection)
- [Router integration](#router-integration)
- [Limits](#limits)
- [Errors](#errors)
- [Upgrading from 5.x](#upgrading-from-5x)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

An event is an immutable value with data and, if you want, a type, an id and a
reconnection delay. An emitter writes events to one connected client. An event
store keeps the recent ones, so that a client that comes back with a
`Last-Event-ID` header receives the rest. The library sets no pace and starts no
event loop: your code decides when to emit.

| You want to | Use | See |
|---|---|---|
| push progress, notifications or readings to a page | `SseEmitter` in a loop | [Usage](#usage) |
| give each kind of message its own listener in the browser | an event type | [Events and the wire format](#events-and-the-wire-format) |
| continue after a lost connection | event ids and an `EventStore` | [Replay after reconnection](#replay-after-reconnection) |
| tell the browser why a stream ended and when to come back | `fail()` | [Usage](#usage) |
| route subscriptions apart from ordinary page requests | `SseNormalizer` | [Router integration](#router-integration) |
| write frames through your server's own response object | `EventSerializer` | [Events and the wire format](#events-and-the-wire-format) |

**Boundaries.** Events go one way, from the server to the browser; for messages
in both directions use
[`kariricode/websocket`](https://github.com/KaririCode-PHP/websocket). The
application produces the events, decides who may subscribe or resume a stream,
sets the CORS policy, and limits the open connections.

## Features

- **Events.** Unnamed or with a type, an id and a reconnection delay. The data is
  text with any line breaks; you encode JSON yourself.
  [Events and the wire format](#events-and-the-wire-format)
- **A safe frame.** Data is split at every line break the browser knows, and an
  id or a type with a line break is refused, so user text cannot add a field or
  an event. [ADR-002](docs/adr/ADR-002-wire-format-safety.md)
- **Emitter for a PHP web server.** It sends the headers, turns the output buffers
  off, flushes each event, and sees that the client left. A header asks nginx not
  to buffer; another proxy needs its own setting. [Usage](#usage)
- **Emitter for your own stream.** Give it any writable, blocking stream resource:
  a socket, a file, or memory in a test. It then sends no headers and does not
  close the stream. [Usage](#usage)
- **Keep-alive.** `ping()` writes a comment that the browser ignores, so an idle
  connection shows traffic. [Usage](#usage)
- **Errors to the browser.** `fail()` ends the stream with an `error` event that
  carries the code, the message and the delay of a `kariricode/exception`
  failure. [ADR-006](docs/adr/ADR-006-failures-as-an-error-event.md)
- **Replay.** The store tells "nothing missed" from "too far behind", so you know
  when to send the full state. The included store keeps the last events in the
  memory of one long-running process; php-fpm, or several processes, need a store
  of yours behind the `EventStore` contract. [Replay after reconnection](#replay-after-reconnection)
- **Router.** With `kariricode/router`, a PSR-7 request that accepts
  `text/event-stream` matches the routes of a method named `SSE`.
  [Router integration](#router-integration)

## Requirements

Requires PHP 8.4, `kariricode/exception` ^3.0, `kariricode/router` ^6.0 and
`psr/http-message` ^2.0 (the last two are used only by `SseNormalizer`).
Composer installs router 6.0.3 or later, the first that accepts Exception 3.

## Installation

```bash
composer require kariricode/sse
```

## Usage

Save this file as `events.php` in the root of a Composer project and run
`php events.php`. It writes to memory instead of a client, and prints the bytes a
browser would receive.

```php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use KaririCode\Sse\Core\Emitter\SseEmitter;
use KaririCode\Sse\Event\SseEvent;

$wire = fopen('php://memory', 'w+'); // in a web request, leave the output out
$emitter = new SseEmitter(retryMilliseconds: 5000, output: $wire);

$emitter->emit(SseEvent::named('progress', '{"done":50}')->withId('1'));
$emitter->emit(SseEvent::named('progress', '{"done":100}')->withId('2'));
$emitter->close();

$sent = stream_get_contents($wire, offset: 0);
echo $sent;

assert($sent === <<<'WIRE'
    retry: 5000

    id: 1
    event: progress
    data: {"done":50}

    id: 2
    event: progress
    data: {"done":100}


    WIRE);
```

In a web request, the emitter writes to the client and you keep the loop going
until the client leaves:

```php
// illustrative — needs a web server; $sensors and $sequence are your application's
use KaririCode\Sse\Core\Emitter\SseEmitter;
use KaririCode\Sse\Event\SseEvent;

set_time_limit(0);
ignore_user_abort(true); // lets connection_aborted() see the client leave

$emitter = new SseEmitter(retryMilliseconds: 5000);
$emitter->start(); // headers, output buffers off, "retry: 5000"

while ($emitter->isConnected()) {
    $emitter->emit(
        SseEvent::named('sensor.update', json_encode($sensors->read(), JSON_THROW_ON_ERROR))
            ->withId((string) $sequence++),
    );
    sleep(1);
}

$emitter->close();
```

`ping()` writes a comment (`: ping`) that keeps idle proxies from closing
the connection. A failed write means the client left: the emitter closes
itself and throws `WriteFailedException` (`[SSE_1621]`), a `StreamException`.

A failure after the stream started ends it with an error event (ADR-006).
`fail()` sends the failure as one line of JSON and closes the stream; when
the failure has a delay, `retry` makes the browser wait that long before it
reconnects:

```php
// illustrative — inside the loop above
use KaririCode\Exception\Failure;

try {
    $emitter->emit(SseEvent::named('sensor.update', $sensors->readJson()));
} catch (\Throwable $e) {
    $emitter->fail(Failure::of($e));
    // event: error
    // data: {"code":"RUNTIME","message":"The service is temporarily unavailable; try again later."}
}
```

The browser dispatches it to the `error` listeners of the `EventSource` as a
`MessageEvent`; `event.data` tells it apart from a connection error. A
failure known before the first event belongs to the HTTP status: throw it to
the HTTP layer instead of starting the stream.

A server that gives you the connection as a stream resource, and a test, pass
that stream instead; the emitter then sends no headers and leaves the stream
open on `close()`. For a server that gives you a response object, write the
frames of `EventSerializer` to it:

```php
use KaririCode\Sse\Core\Emitter\SseEmitter;

$stream = fopen('php://memory', 'w+'); // any writable stream
$emitter = new SseEmitter(output: $stream);
```

## Events and the wire format

| Field | Rule |
|---|---|
| `data` | any text; each line becomes its own `data:` line |
| `event` | no line break; null means the client dispatches `message` |
| `id` | no line break or NUL; `''` resets the client's last event id |
| `retry` | zero or more milliseconds |

A client ends a line at CR LF, LF and CR, so the serializer splits data at
all three: a value cannot smuggle a field such as `event:` into the frame.
An id or event type with a line break is refused when the event is built
(an `InvalidEventException`, 1600–1602), and the message never repeats the
value.

```php
use KaririCode\Sse\Event\EventSerializer;
use KaririCode\Sse\Event\SseEvent;

(new EventSerializer())->serialize(new SseEvent("a\r\nb", 'update', '42', 1000));
// "id: 42\nevent: update\nretry: 1000\ndata: a\ndata: b\n\n"
```

## Replay after reconnection

```php
// illustrative — $payload, $sequence and the reconnecting request are your application's
use KaririCode\Sse\Core\Store\InMemoryEventStore;

$store = new InMemoryEventStore(capacity: 1000);

// when emitting
$event = SseEvent::message($payload)->withId((string) $sequence);
$store->append($event);
$emitter->emit($event);

// when a client reconnects
$lastEventId = $request->getHeaderLine('Last-Event-ID');
if ($lastEventId !== '') {
    $missed = $store->since($lastEventId);   // null: too far behind or unknown
    foreach ($missed ?? [SseEvent::named('snapshot', $state->json())] as $event) {
        $emitter->emit($event);
    }
}
```

`since()` returns the events after the id, oldest first; `[]` when the
client is up to date; `null` when the store no longer holds the id, so you
send the full state. `InMemoryEventStore` serves one process; several
processes need a shared store (Redis, a database) behind the `EventStore`
contract.

## Router integration

```php
// illustrative — needs kariricode/router and your subscribe handler
use KaririCode\Router\Core\RouteRegistry;
use KaririCode\Sse\Integration\SseNormalizer;

$routes = new RouteRegistry();
$routes->route([SseNormalizer::METHOD], '/events/{topic}', $subscribe);

$normalizer = new SseNormalizer();
if ($normalizer->canNormalize($request)) {           // Accept: text/event-stream
    $normalized = $normalizer->normalize($request);  // method "SSE", the path
    $result = $routes->match($normalized->method, $normalized->uri);
}
```

The normalizer claims a PSR-7 server request whose Accept header lists
`text/event-stream` with a quality above zero. `*/*` and `text/*` do not
count, so ordinary page requests stay with the HTTP normalizer.

## Limits

- Under a server with one process for each request, such as php-fpm, every open stream holds a process until the client leaves ([ADR-001](docs/adr/ADR-001-stateless-emitter.md)).
- A stream you pass must be in blocking mode. On a non-blocking stream, a client that reads slowly fills the buffer, and the emitter takes the refused write for a client that left: it closes and throws `WriteFailedException`.
- Under a web server, PHP learns that a client left only when it writes. While no event comes, call `ping()` every 15 seconds or so: in a loop that only asks `isConnected()`, the answer stays true and the loop holds its process.
- The package does not check who subscribes, and `since()` does not check whose events it returns: decide both before you start the emitter ([SECURITY.md](SECURITY.md#threat-model)).
- It writes event streams; it does not read them, which is the browser's job ([SPEC-001](docs/spec/SPEC-001-sse-architecture.md)).
- `InMemoryEventStore` does not survive the request under php-fpm, so a client that reconnects always gets `null` from `since()`: use a shared store there ([ADR-005](docs/adr/ADR-005-replay-semantics.md)).
- A closed emitter cannot start again ([ADR-001](docs/adr/ADR-001-stateless-emitter.md)).
- Replay covers only events with a non-empty id still held by the store: for an id the store no longer holds, `since()` returns `null` and the client must resynchronise ([ADR-005](docs/adr/ADR-005-replay-semantics.md)).
- The web server path (headers, output buffers, a client that leaves) is tested under PHP's built-in web server only. Under php-fpm or Apache, the server or a proxy in front can still hold events back in a buffer of its own: test the stream there ([ADR-001](docs/adr/ADR-001-stateless-emitter.md)).

## Errors

Codes come from block 1600–1699 of the
[ecosystem registry](https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md);
messages start with `[SSE_<code>]` and never repeat a value the request or
the application gave. Each failure is a final class whose private
constructor fixes its code, and each named constructor states one rule. Its
family says who fixes it: what the application built or set is
`Configuration`, a write the stream refused is `Runtime`.
`InvalidEventException`, `InvalidConfigurationException` and
`StreamException` are the interfaces of their blocks
([ADR-007](docs/adr/ADR-007-one-class-per-failure.md)).

| Code | Exception | Family | Named constructors |
|---|---|---|---|
| SSE_1600 | `InvalidEventIdException` (`InvalidEventException`) | Configuration | `breaksTheStream()` |
| SSE_1601 | `InvalidEventTypeException` (`InvalidEventException`) | Configuration | `breaksTheStream()` |
| SSE_1602 | `InvalidRetryException` (`InvalidEventException`) | Configuration | `negative()` |
| SSE_1610 | `InvalidRetryIntervalException` (`InvalidConfigurationException`) | Configuration | `negative()` |
| SSE_1611 | `InvalidCapacityException` (`InvalidConfigurationException`) | Configuration | `belowOne()` |
| SSE_1612 | `InvalidOutputException` (`InvalidConfigurationException`) | Configuration | `notAStream()` |
| SSE_1620 | `HeadersAlreadySentException` (`StreamException`) | Configuration | `at()` |
| SSE_1621 | `WriteFailedException` (`StreamException`) | Runtime | `refused()` |
| SSE_1622 | `StreamClosedException` (`StreamException`) | Configuration | `afterClose()` |
| SSE_1630 | `UnsupportedRequestException` | Configuration | `notAnEventStreamRequest()` |

## Upgrading from 5.x

6.0.0 gives each code its own final class
([ADR-007](docs/adr/ADR-007-one-class-per-failure.md)). `InvalidEventException`,
`InvalidConfigurationException` and `StreamException` become interfaces, so a
`catch` of them keeps working; their static factories are gone, and the table
above maps each code to its class, such as `StreamException::writeFailed()` to
`WriteFailedException::refused()`. The messages stay. The families change for
1600–1602, 1620, 1622 and 1630, now `Configuration`: an edge answers them with
a 500 instead of a 4xx, or as a failure not worth retrying.

## Conformance

This revision declares KaririCode Specification 4.11.0, ARFA 1.3 level 1 and ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md).

The records of earlier versions stay in [docs/quality](docs/quality).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.11.0 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 1 |
| Error codes | SSE 1600–1699 |

The ASVS 5.0 requirements, one by one, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50-requirement-map).

## Compatibility

The 21 public types tagged `@api` are covered: within 6.x, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification 4.11.0 §32.3). Message texts, performance and cache or serialized formats are not part of the promise.

## Development

The toolchain comes from
[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`, ADR-004):
`devkit.php` pins PHPUnit, PHPStan, Psalm, PHP-CS-Fixer and Infection, kcode
installs them into `.kcode/`, and they run the configs committed here. Install
once the release that [ci.yml](.github/workflows/ci.yml) pins by version and
SHA-256, then:

```bash
composer install
kcode init          # installs the pinned tools into .kcode/
composer check      # style, PHPStan max, Psalm 1, complexity, tests, mutation
composer security   # composer audit of runtime and toolchain, secret scan
composer sbom       # CycloneDX 1.5 SBOM
```

## Documentation

| Document | Topic |
|---|---|
| [SPEC-001](docs/spec/SPEC-001-sse-architecture.md) | architecture, wire format, error model |
| [ADR-001](docs/adr/ADR-001-stateless-emitter.md) | an emitter without an event loop |
| [ADR-002](docs/adr/ADR-002-wire-format-safety.md) | no field value can split an event |
| [ADR-003](docs/adr/ADR-003-exception-families-and-code-block.md) | exception families and block 1600–1699 |
| [ADR-004](docs/adr/ADR-004-toolchain-through-kcode.md) | quality gates through kcode |
| [ADR-005](docs/adr/ADR-005-replay-semantics.md) | replay tells "nothing missed" from "too far behind" |
| [ADR-006](docs/adr/ADR-006-failures-as-an-error-event.md) | a failure ends the stream with an error event |
| [ADR-007](docs/adr/ADR-007-one-class-per-failure.md) | one class per failure |
| [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md) | the gates of Specification 4.11.0, measured |
| [QD-V480-COMPLIANCE](docs/quality/QD-V480-COMPLIANCE.md) | the gates of Specification 4.8.1, measured |
| [QD-V460-COMPLIANCE](docs/quality/QD-V460-COMPLIANCE.md) | the gates of Specification 4.6.0, measured |
| [QD-V433](docs/quality/QD-V433-COMPLIANCE.md) | measured gates |
| [SECURITY](SECURITY.md) | reporting and threat model |

## Security

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/sse/issues); pull requests
must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
