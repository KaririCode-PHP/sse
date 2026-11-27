# ADR-002 — No Field Value Can Split an Event

**Status:** Accepted
**Date:** 2026-11-27

## Context

The text/event-stream format is line-based: every line is `field: value`,
and a blank line dispatches the event. A client ends a line at CR LF, at a
lone LF and at a lone CR (WHATWG HTML §9.2.5). The reviewed 4.0 wrote the id
and the event type as given and split data only at LF. A value that came
from a user could therefore carry a line break and the rest of the value
would reach the client as fields of its own:

```
data: hello\revent: admin    →  data: hello
                                 event: admin
```

An id with a line break could forge `event:` or `data:` fields the same way,
and a NUL in an id makes browsers ignore the id. Comments had the same
problem.

## Decision

- `SseEvent`'s constructor refuses an id holding CR, LF or NUL (1600), an
  event type holding CR or LF (1601) and a negative retry (1602). The
  withers go through the constructor, so no event can hold such a value.
  The messages name the field, never the value (E-047).
- `EventSerializer` splits data and comment text at CR LF, LF and CR, and
  writes each line as its own `data:` line or comment line. A forged field
  stays inside a data line.
- The empty id is allowed: it is how a server resets the client's last
  event id.

## Consequences

- No frame the package writes can hold a field the caller did not set.
- Data containing CR is normalised: a client receives LF between the lines,
  which is what it would have produced from CR LF anyway (§9.2.6, the data
  buffer joins lines with LF).
- Code that put line breaks in ids or event types now fails at construction
  with InvalidEventException instead of sending a broken stream.

## Alternatives Considered

- **Escape or strip the line breaks.** Rejected: an id is echoed back as
  Last-Event-ID, so a silently changed id would no longer match the stored
  event, and a changed event type would reach other listeners.
- **Validate in the serializer.** Rejected: the event would exist in an
  invalid state, and the store could keep it.
- **Split data at LF only, as before.** Rejected: browsers treat a lone CR
  as a line end.

## References

- WHATWG HTML §9.2.5 (event stream format) and §9.2.6 (interpretation).
- KaririCode Spec V4.3.3 §20.1 (validate at the boundary); errata E-047.
- https://html.spec.whatwg.org/multipage/server-sent-events.html#parsing-an-event-stream
