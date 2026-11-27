# KaririCode SSE

Minimal Server-Sent Events library for PHP 8.4+ following the WHATWG HTML Living Standard §9.2, with event serialization, connection lifecycle management, event persistence, and Router V4.1 integration.

## Overview

KaririCode SSE provides the server-side primitives for SSE streams: immutable event objects, wire-format serialization, output buffering management, connection state tracking, and optional event replay. It is framework-independent and works with any PHP SAPI.

## Features

- **WHATWG §9.2 compliant** — correct event serialization with multi-line data support
- **Lifecycle management** — `start()`, `emit()`, `ping()`, `isConnected()`, `close()`
- **Event replay** — `EventStore` contract with `InMemoryEventStore` for `Last-Event-ID` reconnection
- **Keepalive** — comment-based ping to prevent proxy timeout
- **Router integration** — `SseNormalizer` bridges to Router V4.1
- **Zero external deps** — only `kariricode/contract` required

## Installation

```bash
composer require kariricode/sse
```

## Quick Start

```php
use KaririCode\Sse\Emitter\SseEmitter;
use KaririCode\Sse\Event\SseEvent;

$emitter = new SseEmitter();
$emitter->start();

while ($emitter->isConnected()) {
    $data = $sensorService->read();

    $emitter->emit(new SseEvent(
        data: json_encode($data),
        event: 'sensor.update',
        id: uniqid('evt-'),
    ));

    sleep(1);
}

$emitter->close();
```

## Event Replay

```php
use KaririCode\Sse\Store\InMemoryEventStore;

$store = new InMemoryEventStore(maxEvents: 1000);

// On emit, persist
$event = new SseEvent(data: '...', id: 'evt-42');
$store->append($event);
$emitter->emit($event);

// On reconnect, replay from Last-Event-ID
$lastId = $_SERVER['HTTP_LAST_EVENT_ID'] ?? null;
foreach ($store->since($lastId) as $missed) {
    $emitter->emit($missed);
}
```

## Router Integration

```php
use KaririCode\Sse\Integration\SseNormalizer;

$normalizer = new SseNormalizer();
$router->route('SSE_SUBSCRIBE', '/events/sensors', $sseHandler);
```

## Error Handling

| Exception | When |
|---|---|
| `SseException::headersSent()` | Cannot start — headers already sent |
| `SseException::outputFailed()` | Write to output failed |
| `SseException::streamClosed()` | Client disconnected |

## Testing

```bash
./vendor/bin/phpunit
```

## Documentation

| Document | Location |
|---|---|
| ADR-001: Stateless Emitter | `docs/adr/ADR-001-stateless-emitter.md` |
| SPEC-001: Architecture | `docs/spec/SPEC-001-sse-architecture.md` |

## License

MIT License. See [LICENSE](LICENSE) for details.
