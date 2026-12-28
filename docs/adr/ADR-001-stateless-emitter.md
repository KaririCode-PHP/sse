# ADR-001 — An Emitter Without an Event Loop

**Status:** Accepted; amended 2026-11-27 for 4.0.0 (stream ownership, writes)
and 2026-12-28 for 6.1.0 (the SAPI path has tests)
**Date:** 2026-03-03

## Context

Server-Sent Events (WHATWG HTML §9.2) are a one-way stream: the server holds
an HTTP response open and writes text events to it. PHP libraries for it
fall into two groups. Framework-bound ones (Laravel broadcasting, Symfony's
Mercure bridge) cannot be reused elsewhere. Bare ones write to the output
with no structure: no reconnection support, no event typing, no connection
state. kariricode/sse needs the primitives in between, usable from php-fpm
and from long-running servers.

## Decision

`SseEmitter` manages one connection through the lifecycle

```
start() → (emit(event) | ping())* → close()
```

| Method | Responsibility |
|---|---|
| `start()` | with the SAPI output: send the headers, end the output buffers, turn on implicit flush; then write the reconnection delay |
| `emit(SseEvent)` | serialize the event, write it whole, flush |
| `ping()` | write a comment line that keeps idle proxies from closing the connection |
| `isConnected()` | `connection_aborted()` with the SAPI output, `feof()` on a given stream |
| `close()` | end the stream; a second call does nothing |

The emitter has no event loop. The caller composes one, so it can use
whatever concurrency it already has:

```php
$emitter->start();
while ($emitter->isConnected()) {
    $emitter->emit($source->next());
}
$emitter->close();
```

Amendment for 4.0.0:

- A stream given to the constructor belongs to the caller: it gets no
  headers and `close()` does not close it. The emitter closes only the
  `php://output` stream it opened itself.
- A write goes on until the whole frame is written, since `fwrite()` may
  write part of it; a refused write closes the emitter and throws
  `StreamException` (1621). That is how the server learns the client left:
  SSE has no close frame.
- PHP's warnings about a broken pipe are silenced for the write, without the
  `@` operator; the return value is what the emitter acts on.
- A closed emitter cannot start again, and an output buffer that refuses
  removal ends the loop that removes them, instead of spinning.

## Consequences

- No framework or event-loop dependency: php-fpm, Apache, ReactPHP, Swoole
  and RoadRunner can all drive it.
- Each connection holds a PHP process or fiber for its lifetime; the caller
  owns multiplexing.
- Tests and servers that own the connection pass a stream and read the exact
  bytes; the SAPI path (headers, buffers, `connection_aborted()`) runs only
  under a web SAPI. Amendment for 6.1.0: `tests/Integration/SapiOutputTest`
  runs it under PHP's built-in web server, and the unit suite runs it with a
  scripted `php://output`. php-fpm and Apache are not part of the tests. Of
  the servers named above, Swoole and RoadRunner give a response object, and
  the streams of ReactPHP do not block: write the frames of `EventSerializer`
  to them.

## Alternatives Considered

- **A built-in loop over a callback or generator.** Rejected: it would pick
  a concurrency model for the caller, and need kariricode/eventloop.
- **An output port with SAPI and stream adapters.** Not chosen for 4.0.0:
  the constructor's optional stream gives tests and servers the same
  control with one class. It stays open if a third transport appears.
- **Closing a given stream in `close()`.** Rejected: the emitter did not open
  it, and the caller may still need it (a server writing the response end).

## References

- WHATWG HTML §9.2 (Server-sent events) and §9.2.4 (reconnection).
- RFC 9110 §8.3 (Content-Type).
- ADR-002 (wire format), ADR-005 (replay).
- https://html.spec.whatwg.org/multipage/server-sent-events.html
