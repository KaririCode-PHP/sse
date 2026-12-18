# ADR-007 — One Class per Failure

**Status:** Accepted
**Date:** 2026-12-18

## Context

Specification 4.8.1 §8.4 (errata E-073 … E-076) settles the shape of a
failure: each failure a component raises is a `final` class on the base of
its family; its private constructor fixes the code; each public static named
constructor states one rule. The family follows who can fix the failure: a
call that breaks a component's API, such as an argument the calling code got
wrong, is `Configuration`; a dependency that failed is `Runtime` (E-075,
E-076).

Sse 5.0.0 kept four classes (ADR-003) for ten codes: `InvalidEventException`
(1600–1602), `InvalidConfigurationException` (1610–1612), `StreamException`
(1620–1622) and `UnsupportedRequestException` (1630). Their families did not
follow who fixes the failure. An event is built by the application, not by
the client of the request, yet a line break in its id was `Validation`, the
family an edge answers with a 4xx; output sent before the stream started and
a write after `close()` were `Runtime`, a failure a later call may cure; and
a normalizer called without `canNormalize()` was `Validation`.

## Decision

- **One final class per code**, built only by its named constructors: ten
  classes, such as `InvalidEventIdException::breaksTheStream()`,
  `WriteFailedException::refused()` and `HeadersAlreadySentException::at()`.
  The messages of 5.x stay.
- **The 5.x names of the blocks become interfaces**: `InvalidEventException`,
  `InvalidConfigurationException` and `StreamException`, so a `catch` of them
  keeps working. `UnsupportedRequestException` keeps its name: it has one code.
- **Families by who fixes the failure.** `Configuration`: an event the
  application built (1600–1602), a setting (1610–1612), output sent before
  the stream started (1620), a write or a start after the emitter closed,
  which `isConnected()` tells first (1622, §8.5), and the normalizer called
  without `canNormalize()` (1630). `Runtime`: a write the stream refused,
  the way a server learns that the client left (1621).
- `HeadersAlreadySentException` keeps where output started in `$outputFile`
  and `$outputLine`: `\Exception` owns `$file` and `$line`, the place of the
  throw.

## Consequences

- Breaking: the static factories of the four 5.x classes are gone; the README
  maps each code to its class and named constructor.
- Breaking: an edge that answers by family changes its answer for 1600–1602,
  1620, 1622 and 1630: a 500 instead of a 4xx, or a failure not worth
  retrying instead of one that is.
- `tests/Unit/Exception/NamedConstructorsTest.php` pins the code, family,
  message and data of every named constructor; `ExceptionShapeTest` checks
  §8.4 over `src/`.

## Alternatives Considered

- **Keeping the four classes** with several codes each: §8.4 asks for one
  class per failure, and one class cannot carry the family of a refused write
  and of a write after `close()` at once. Rejected.
- **`Validation` for the events**: the client of the request never builds an
  event, so a 4xx would blame the wrong party (E-075). Rejected.

## References

- KaririCode Specification 4.8.1 §8.4, §8.5, errata E-073 … E-076
- WHATWG HTML §9.2, server-sent events
- ADR-002 (wire-format safety), ADR-003 (codes and families)
