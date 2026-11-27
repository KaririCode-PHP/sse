# ADR-001: Stateless Emitter Design

## Status

Accepted — V4.0.0

## Date

2026-03-03

## Context

Server-Sent Events (SSE) is a simple unidirectional protocol: the server sends a text stream of events to the client over a long-lived HTTP connection. The protocol is defined in the WHATWG HTML Living Standard §9.2.

### Design Tension

SSE libraries fall into two camps:

1. **Framework-integrated** — tied to a specific HTTP framework (Laravel's broadcasting, Symfony's Mercure). Reuse across frameworks is impossible.
2. **Standalone** — raw output writing with no structure. Easy to use but no reconnection support, event typing, or connection state tracking.

## Decision

Implement a minimal, framework-independent `SseEmitter` that manages the SSE lifecycle:

```
start() → [emit(event) | ping()]* → close()
```

### SseEmitter Responsibilities

| Method | Responsibility |
|---|---|
| `start()` | Send SSE headers, disable output buffering |
| `emit(SseEvent)` | Serialize event to SSE format, write, flush |
| `ping()` | Send comment-only keepalive (`: ping`) |
| `isConnected()` | Check if the client is still connected |
| `close()` | Flush remaining output, restore output buffering |

### SseEvent (Immutable Value Object)

```php
new SseEvent(
    data: '{"temperature": 22.5}',
    event: 'sensor.update',     // optional: event type
    id: 'evt-42',               // optional: last-event-id for reconnection
    retry: 5000,                // optional: reconnect interval in ms
);
```

### EventSerializer

Converts `SseEvent` to the SSE wire format per WHATWG §9.2.6:

```
event: sensor.update
id: evt-42
retry: 5000
data: {"temperature": 22.5}

```

Multi-line data is split into multiple `data:` lines. Empty lines terminate events.

### Why No Built-in Event Loop

SSE is a blocking protocol in PHP's SAPI model — the server holds the connection open and writes events synchronously. An event loop would require `kariricode/event-loop` as a dependency. Instead, the emitter provides the low-level write/flush primitives and callers compose their own loop:

```php
$emitter->start();
while ($emitter->isConnected()) {
    $event = $source->next();
    $emitter->emit($event);
}
$emitter->close();
```

## Consequences

### Positive

- Zero framework coupling — works with any PHP SAPI (Apache, Nginx+php-fpm, Swoole, RoadRunner).
- No event loop dependency — callers choose their concurrency model.
- `EventStore` contract enables replay on reconnection via `Last-Event-ID`.

### Negative

- No built-in multiplexing — each SSE connection occupies a PHP process/fiber.
- Caller must implement their own event source and loop logic.

## References

- WHATWG HTML Living Standard §9.2: https://html.spec.whatwg.org/multipage/server-sent-events.html
- ARFA 1.3 — P1 (Immutable State): SseEvent is `final readonly`
