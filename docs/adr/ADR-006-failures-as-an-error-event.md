# ADR-006 — Failures as an Error Event

**Status:** Accepted
**Date:** 2026-12-12

## Context

[KaririCode Specification ADR-001](https://github.com/KaririCode-PHP/specification/blob/main/adr/ADR-001-protocol-agnostic-error-model.md)
classifies a failure once, by its kariricode/contract family, and lets each
protocol encode the category. For SSE its decision 5 says: the HTTP status
comes before the first event; after that, an error event ends the stream.

Until 4.0 the package had no way to say why a stream ended. Once `start()`
has sent the headers, the status is 200 for good, and an application that
hit a failure could only close the stream. The browser then reconnected
after the `retry` delay and met the same failure again, without ever
learning what it was. kariricode/exception 2.1 classifies a Throwable and
gives the text a caller may read (`Failure::of()`).

## Decision

- `SseEvent::failure(Failure)` builds the error event: type `error`, data the
  failure as one line of JSON, `{"code","message","reason","errors","retryAfterSeconds"}`.
  `code` is the category, the same value as GraphQL's `extensions.code`;
  `reason` is the component's code; `reason`, `errors` and
  `retryAfterSeconds` appear only when the failure has them. When the failure
  has a delay, the event's `retry` field carries it in milliseconds, so the
  browser waits that long before it reconnects.
- `SseEmitter::fail(Failure)` emits that event and closes the stream. Called
  before `start()`, it still starts the stream, so the client learns why it
  ends; the failure that is known before the first event should reach the
  HTTP layer instead, which answers with a status (kariricode/http's
  `ProblemDetailsMiddleware`).
- The type is `error`, as decision 5 says. WHATWG HTML §9.2.6 dispatches it
  as a `MessageEvent` of type `error` at the `EventSource`, so it reaches the
  same listeners as a connection error: a listener tells them apart by
  `event.data`, which a connection error does not have.
- The text is the one `Failure` lets a caller read, so a fault of the server
  never shows its own message. Invalid UTF-8 becomes U+FFFD, because the
  stream is UTF-8.
- `Contract\Emitter` does not change: a new interface method would break
  every implementation (Specification 4.6 §32.3). `fail()` belongs to
  `SseEmitter`, and any emitter can emit `SseEvent::failure()` and close.
- kariricode/exception `^2.1`.

## Consequences

- A browser learns why a stream ended, and when the failure has a delay, it
  reconnects no sooner than the server asked.
- SSE cannot stop a reconnection from inside the stream: only a response
  that is not 200 does (WHATWG HTML §9.2). A client that gets an error event
  it cannot retry (`NOT_FOUND`, `PERMISSION_DENIED`) closes its
  `EventSource`; otherwise the next request meets the HTTP layer, which
  answers the failure with its status.

## Alternatives Considered

- **A custom event type, such as `failure`.** Rejected: decision 5 of the
  Specification ADR names an error event, and `event.data` already separates
  it from a connection error.
- **`fail()` on `Contract\Emitter`.** Rejected: adding a method to an
  interface breaks its implementations within a major version.
- **Close without an event, as before.** Rejected: the client reconnects into
  the same failure and never learns its reason.

## References

- WHATWG HTML §9.2 (server-sent events): dispatching an event whose type is
  set, reconnection, and failing the connection on a status other than 200.
- KaririCode Specification ADR-001, decisions 3 and 5; kariricode/exception
  ADR-005 (`Category`, `Failure`).
- ADR-001 (the emitter), ADR-002 (wire format), ADR-003 (exception families).
