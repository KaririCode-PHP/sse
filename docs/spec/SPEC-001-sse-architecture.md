# SPEC-001 — kariricode/sse Architecture

**Version:** 6.x · **Spec:** KaririCode 4.11.0 · **ARFA:** 1.3, level 1 · **ASVS:** 5.0, level 1
**Date:** 2026-11-27 (first written 2026-03-03)

## 1. Scope

kariricode/sse writes Server-Sent Events (WHATWG HTML §9.2) from PHP 8.4:
immutable events, a serializer whose output no field value can split, an
emitter for one client connection, a store for Last-Event-ID replay, and a
request normalizer that lets kariricode/router route event-stream
subscriptions. It does not read event streams (that is the browser's
EventSource) and has no event loop (ADR-001).

Dependencies: `kariricode/exception` ^3.0 (family bases, code table, the
classification of a failure),
`kariricode/router` ^6.0 and `psr/http-message` ^2.0, both imported only by
`Integration\SseNormalizer`.

## 2. Types

| Type | Kind | Role |
|---|---|---|
| `Contract\Emitter` | interface | lifecycle of one connection: start, emit, ping, isConnected, close |
| `Contract\EventStore` | interface, `\Countable` | append, since (replay), clear |
| `Core\Emitter\SseEmitter` | final class | SAPI output or a given stream (ADR-001); `fail()` ends the stream with an error event (ADR-006) |
| `Event\SseEvent` | final readonly | data, event type, id, retry; validated on construction (ADR-002); `failure()` builds the error event (ADR-006) |
| `Event\EventSerializer` | final class | event and comment frames |
| `Core\Store\InMemoryEventStore` | final class | bounded buffer of one process (ADR-005) |
| `Integration\SseNormalizer` | final class | router `RequestNormalizer` for event-stream requests |
| `Exception\SseCode` | enum, `ErrorCode` | codes 1600–1699, prefix SSE (ADR-003) |
| `Exception\InvalidEventException` | interface | the failures 1600–1602 (ADR-007) |
| `Exception\InvalidConfigurationException` | interface | the failures 1610–1612 |
| `Exception\StreamException` | interface | the failures 1620–1622 |
| `Exception\…Exception` | 10 final classes, one per code | the failures; §7 lists them |

## 3. Events and the wire format

| Property | Type | Field | Rule |
|---|---|---|---|
| `data` | `string` | `data:` | any text; one `data:` line per line |
| `event` | `?string` | `event:` | no CR or LF (1601); null dispatches "message" |
| `id` | `?string` | `id:` | no CR, LF or NUL (1600); "" resets the client |
| `retry` | `?int` | `retry:` | zero or more milliseconds (1602) |

Frames are written in the order id, event, retry, data, and end with a blank
line. Data and comment text are split at CR LF, LF and CR, the three line
ends a client recognises, so a value cannot carry a field of its own
(ADR-002). A comment is `: text` per line; `ping()` writes `: ping`.

## 4. Connection lifecycle

```
start()   SAPI output only: refuse if output started (1620); send
          Content-Type: text/event-stream, Cache-Control: no-cache,
          Connection: keep-alive, X-Accel-Buffering: no; end the output
          buffers; implicit flush on. Then write "retry: <ms>".
emit()    start if needed; serialize; write the whole frame; flush.
ping()    start if needed; write ": ping".
close()   close the stream the emitter opened; a given stream stays open.
fail()    emit SseEvent::failure($failure), then close() (ADR-006).
```

`SseEvent::failure()` is the error event of KaririCode Specification
ADR-001: type `error`, data the failure as one line of JSON
(`{"code","message","reason","errors","retryAfterSeconds"}`, the last three
only when present), and `retry` the failure's delay in milliseconds when it
has one. A failure known before the first event belongs to the HTTP status.

A refused write closes the emitter and throws `WriteFailedException` 1621;
any write after `close()` throws `StreamClosedException` 1622, and a closed
emitter cannot start again.
`isConnected()` is false before `start()` and after `close()`; otherwise it
asks `connection_aborted()` with the SAPI output and `feof()` on a given
stream. PHP updates `connection_aborted()` only when it writes, so a loop that
waits for events calls `ping()`.

## 5. Replay

`since($lastEventId)` returns the events after that id, oldest first; `[]`
when the client is up to date; `null` when the store does not hold the id,
so the server sends the full state (ADR-005). `InMemoryEventStore` keeps the
last `capacity` (≥ 1, else 1611) events with a non-empty id and looks ids up
from the newest backwards.

## 6. Router integration

`SseNormalizer` claims a PSR-7 server request whose Accept header lists
`text/event-stream` with a quality above zero; `*/*` and `text/*` do not
count. It maps the request to the pseudo-method `SseNormalizer::METHOD`
("SSE") and the path ("/" when empty); routes registered for "SSE" receive
the subscriptions. `normalize()` on a request it does not claim throws
`UnsupportedRequestException` 1630.

## 7. Error model

One final class per code, whose private constructor fixes it, on the
kariricode/exception base of the family of who fixes the failure (ADR-007):

| Code | Family | Named constructor |
|---|---|---|
| 1600 | Configuration | `InvalidEventIdException::breaksTheStream()` |
| 1601 | Configuration | `InvalidEventTypeException::breaksTheStream()` |
| 1602 | Configuration | `InvalidRetryException::negative()` |
| 1610 | Configuration | `InvalidRetryIntervalException::negative()` |
| 1611 | Configuration | `InvalidCapacityException::belowOne()` |
| 1612 | Configuration | `InvalidOutputException::notAStream()` |
| 1620 | Configuration | `HeadersAlreadySentException::at(string $outputFile, int $outputLine)` |
| 1621 | Runtime | `WriteFailedException::refused()` |
| 1622 | Configuration | `StreamClosedException::afterClose()` |
| 1630 | Configuration | `UnsupportedRequestException::notAnEventStreamRequest()` |

Messages start with `[SSE_<code>]` and never repeat a value the client
controls (E-047).

## 8. ARFA 1.3

| Principle | Where |
|---|---|
| P1 Immutable state | `SseEvent` is final readonly; withers return new events; the store keeps them as given |
| P2 Reactive flow | event → `EventSerializer` → `SseEmitter` → client |
| P4 Protocol agnosticism | the router knows no SSE; `SseNormalizer` lives here |

## 9. References

WHATWG HTML §9.2; RFC 9110 §8.3, §12.4.2, §12.5.1; KaririCode Spec V4.3.3
§8.4, §13, §20.1, §29, §31, §32; ADR-001 to ADR-007.
