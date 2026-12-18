# ADR-003 — Exception Families and the Code Block 1600–1699

**Status:** Accepted; amended by ADR-007 (6.0.0)
**Date:** 2026-11-27

## Context

The reviewed 4.0 had one `SseException extends \RuntimeException`, open for
extension, with no code. KaririCode Spec V4.3.3 §8.4 identifies a failure by
its kariricode/contract family plus a four-digit code from a block the
ecosystem registry (kariricode/exception, CODE-BLOCKS.md) gives one package.
Callers then catch a family (`Validation`, `Runtime`) without knowing this
package, and a log line names the package and the failure.

## Decision

- The registry gives kariricode/sse block 1600–1699 under the prefix SSE;
  kariricode/exception 2.0.2 is the first release that lists it, so the
  constraint is `^2.0.2`.
- `SseCode` (an `ErrorCode` enum) holds the codes, laid out by the life of a
  stream:

  | Range | Codes |
  |---|---|
  | 1600–1609 event fields | 1600 id, 1601 event type, 1602 retry |
  | 1610–1619 configuration | 1610 emitter delay, 1611 store capacity, 1612 output |
  | 1620–1629 output stream | 1620 headers already sent, 1621 write failed, 1622 closed |
  | 1630–1639 router normalizer | 1630 request it does not handle |

- Four final classes, each extending one kariricode/exception base and so
  one family, each built by named constructors:
  `InvalidEventException` and `UnsupportedRequestException` (Validation),
  `InvalidConfigurationException` (Configuration), `StreamException`
  (Runtime).
- Messages are fixed text. The one value in a message, the file PHP reports
  in `headersAlreadySent()`, goes through `quote()`, which escapes control
  characters.

## Consequences

- An HTTP edge maps the families without knowing the package: Validation
  to 400, Runtime to 500.
- `SseException` is gone (no release had it); the conformance suite checks
  families, bases, factories and codes.
- The registry test reads CODE-BLOCKS.md from the installed kariricode/exception.

## Alternatives Considered

- **Keep one exception class with codes.** Rejected: a PHP class implements
  its interfaces for every instance, so one class cannot carry different
  families.
- **Throw SPL exceptions.** Rejected: they carry no family and no code (§8.4).

## References

- KaririCode Spec V4.3.3 §8.4; errata E-047.
- kariricode/exception ADR-001 (family bases) and ADR-002 (registry).
- https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md

## Amendment — 6.0.0 (2026-12-18)

ADR-007 gives each code its own final class; the 5.x names of the blocks
become interfaces. The block, the prefix and every code keep their values.
The families follow who fixes the failure: an event the application built,
output sent before the stream started, a write after `close()` and the
normalizer called without `canNormalize()` are `Configuration`; a write the
stream refused stays `Runtime`.
