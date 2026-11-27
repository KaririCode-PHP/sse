# SPEC-001: SSE Architecture Specification

## Version

4.0.0 — 2026-03-03

## Abstract

KaririCode\Sse is a minimal Server-Sent Events library for PHP 8.4+ following the WHATWG HTML Living Standard §9.2. It provides event serialization, connection lifecycle management, optional event persistence for replay, and Router V4.1 integration.

---

## 1. Architecture Overview

```
┌─────────────────────────────────────────────────────────────────────┐
│                       SseEmitter                                     │
│  start() → emit(SseEvent) → ping() → isConnected() → close()       │
│                                                                     │
│  ┌──────────────┐  ┌───────────────────┐  ┌──────────────────────┐ │
│  │   SseEvent    │  │  EventSerializer   │  │  Connection State    │ │
│  │  final readonly│  │  WHATWG §9.2.6    │  │  header/buffer mgmt  │ │
│  └──────────────┘  └───────────────────┘  └──────────────────────┘ │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│  Store: InMemoryEventStore (EventStore contract)                     │
│  Integration: SseNormalizer → Router V4.1                            │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 2. SseEvent

| Property | Type | SSE Field | Required |
|---|---|---|---|
| `data` | `string` | `data:` | Yes |
| `event` | `?string` | `event:` | No |
| `id` | `?string` | `id:` | No |
| `retry` | `?int` | `retry:` | No (milliseconds) |

Multi-line data is split: each line becomes a separate `data:` field. The event is terminated by a blank line (`\n\n`).

---

## 3. Contracts

| Interface | Responsibility |
|---|---|
| `Emitter` | `start()`, `emit(SseEvent)`, `ping()`, `isConnected()`, `close()` |
| `EventStore` | `append(SseEvent)`, `since(?string $lastEventId): iterable<SseEvent>` |

---

## 4. Connection Lifecycle

```
1. start()
   1a. Validate headers not yet sent
   1b. Send: Content-Type: text/event-stream
   1c. Send: Cache-Control: no-cache
   1d. Send: Connection: keep-alive
   1e. Send: X-Accel-Buffering: no (nginx)
   1f. Disable output buffering (ob_end_flush loop)
2. emit(event) — repeatable
   2a. Serialize SseEvent via EventSerializer
   2b. Write to output, flush
   2c. Check connection_aborted() — throw if disconnected
3. ping() — keepalive
   3a. Write ": ping\n\n" (comment line)
   3b. Flush
4. close()
   4a. Flush remaining output
```

---

## 5. Event Replay

When a client reconnects with `Last-Event-ID`, the server replays missed events. `InMemoryEventStore` holds recent events in memory with configurable capacity. Production systems should implement `EventStore` with Redis or a database.

---

## 6. Router Integration

`SseNormalizer` maps SSE streams to Router V4.1:

| SSE Stream | Router Method | Router URI |
|---|---|---|
| Subscribe | `SSE_SUBSCRIBE` | User-defined path |

---

## 7. Error Model

| Factory | When |
|---|---|
| `SseException::headersSent(file, line)` | Cannot start — headers already sent |
| `SseException::outputFailed()` | Write to output stream failed |
| `SseException::streamClosed()` | Client disconnected |

---

## 8. ARFA 1.3 Compliance

| Principle | Implementation |
|---|---|
| P1 (Immutable State) | SseEvent is `final readonly` |
| P2 (Reactive Flow) | Emit pipeline: serialize → write → flush |
| P4 (Protocol Agnosticism) | SseNormalizer bridges to Router |
