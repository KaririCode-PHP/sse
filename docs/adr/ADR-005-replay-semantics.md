# ADR-005 — Replay Tells "Nothing Missed" from "Too Far Behind"

**Status:** Accepted
**Date:** 2026-11-27

## Context

A browser that reconnects sends the id of the last event it received in the
Last-Event-ID header (WHATWG HTML §9.2.4). The reviewed `EventStore::since()`
returned the events after that id, or an empty list when the id was not
found. An empty list meant either that the client was up to date or that
its id had been evicted, and the caller could not tell which: a client
that fell too far behind silently missed events instead of receiving the
full state.

## Decision

- `since(string $lastEventId): ?array` returns the events after the id,
  oldest first; an empty list when the client is up to date; `null` when the
  store does not hold the id, because it was never stored or newer events
  pushed it out.
- `EventStore` extends `\Countable` instead of declaring its own `count()`.
- `InMemoryEventStore` keeps the last `$capacity` events with a non-empty
  id; a capacity below 1 is a configuration error (1611). Events without an
  id, or with the empty id that resets the client, cannot be replayed and
  are not stored.
- The id is looked up from the newest event backwards: when an id repeats,
  replay starts after its latest occurrence, so no event reaches the client
  twice.

## Consequences

- A server answers `null` with a snapshot event and an empty list with
  nothing, in one call, which a shared store can also answer atomically.
- Implementations of the reviewed interface must change their return type.
  No release had it.

## Alternatives Considered

- **A separate `contains()` method.** Rejected: a store shared between
  processes could evict the id between the two calls.
- **A result object (`Replay::complete()` / `Replay::gap()`).** Not chosen:
  one nullable list says the same with less API.
- **Throw NotFound for an unknown id.** Rejected: falling behind is an
  expected outcome, not an error.

## References

- WHATWG HTML §9.2.4 (Last-Event-ID).
- KaririCode Spec V4.3.3 §9.3 (find and get semantics).
- https://html.spec.whatwg.org/multipage/server-sent-events.html#the-last-event-id-header
