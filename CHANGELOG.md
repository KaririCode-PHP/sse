# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Security

- The lines of data and comments are split without PCRE. With a `pcre.backtrack_limit` of a few
  steps in php.ini, `preg_split()` failed and the text went out unsplit, so a line break in it
  could forge a field. With the default limits of PHP it did not fail (50 MB of text were split).

### Fixed

- The emitter no longer sends `Connection: keep-alive`. That field belongs to the web server, and
  HTTP/2 does not allow it. The built-in server of PHP sent it beside its own `Connection: close`.

### Documentation

- SECURITY.md has a section on the supply chain: the runtime dependencies, the locks and
  what CI and a release check.
- The quality record says that the reviewer also wrote the wording of the corrections it
  asked for.

## [6.1.0] — 2026-12-28

### Changed

- **`kariricode/exception` ^3.0 is required.** 2.x is no longer accepted, because its support ends.
  Exception 3.0 changes no class, family, code or message of the exceptions of this package. Only code that
  uses `InvalidCodeBlockException`, `InvalidErrorCodeTableException` or `InvalidFailureException` of
  `kariricode/exception` may have to change: 3.0 replaces the last two by six classes, and every one is
  built by a named constructor. See its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30).
  The other KaririCode packages of the application have to accept 3.0 too, as `kariricode/router` does from
  6.0.3 on; `composer update kariricode/sse --with-all-dependencies` chooses such versions.
- For the development of this package only: the tests run the emitter under PHP's built-in web server too,
  as an application uses it, and check the headers, the output buffers, that each event reaches the client
  at once, and that the emitter sees a client that left; `composer security` also runs the new
  `fail-closed` tests, where forged frames, unknown replay ids and broken streams must end in a refusal;
  and the cognitive complexity of a method is at most 15 by the rule of DevKit (Specification 4.10.1, E-099).
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Fixed

- `SseEmitter` works under a web server with `zlib.output_compression` on, and after
  `ob_start('ob_gzhandler')`. The response said that it was gzip while the events
  were not, so a browser that takes gzip received none of them.

### Documentation

- The README opens with what the library is for, its use cases and its feature
  families (Specification 4.11.0 §17.2, E-101). It states that a stream passed to
  `SseEmitter` must be in blocking mode, and that under a web server a loop without
  events needs `ping()` to see that the client left.

## [6.0.2] — 2026-12-20

### Documentation

- Route private vulnerability reports to security@kariricode.org and clarify the
  support boundaries in `SECURITY.md`. No runtime changes.

## [6.0.1] — 2026-12-18

### Changed

- Requires kariricode/router ^6.0, the release of the router that follows
  KaririCode Specification 4.8.1. The package reads only `RouteRegistry`, its `RequestNormalizer` contract and `NormalizedRequest`, which 6.0 keeps as
  they were, so its behaviour does not change; the lock moves to
  kariricode/router 6.0.0 and kariricode/exception 2.2.1.

## [6.0.0] — 2026-12-18

Conformance with KaririCode Specification 4.8.1: one final class per
failure, one named constructor per rule, and a family that says who fixes
the failure (ADR-007).

### Changed

- **Breaking:** each `SseCode` case has its own final class, whose private
  constructor fixes the code: ten classes, such as
  `InvalidEventIdException::breaksTheStream()` and
  `WriteFailedException::refused()`. `InvalidEventException`,
  `InvalidConfigurationException` and `StreamException` become the
  interfaces of their blocks, so a `catch` of them keeps working; their
  static factories are gone, and the README maps each code to its class. The
  messages stay.
- **Breaking:** an event the application built (1600–1602), output sent
  before the stream started (1620), a write after `close()` (1622) and the
  normalizer called without `canNormalize()` (1630) are `Configuration`; a
  write the stream refused (1621) stays `Runtime` (E-075, E-076).
- `HeadersAlreadySentException` keeps where output started in `$outputFile`
  and `$outputLine`.
- Tests carry `#[Test]` and no `test` prefix (§19.8); `ExceptionShapeTest`,
  `TestNamesTest` and `NamedConstructorsTest` check §8.4, §19.8 and the code,
  family, message and data of every named constructor.

### Added

- Devkit 1.9.0 in CI, pinned by its SHA-256.

## [5.0.0] — 2026-12-17

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 4.x | 5.0 |
  |---|---|
  | `KaririCode\Sse\Emitter\` | `KaririCode\Sse\Core\Emitter\` |
  | `KaririCode\Sse\Store\` | `KaririCode\Sse\Core\Store\` |

- The tests mirror the new folders.
- Every method call, static call and `new` with three or more arguments
  in `src/` names them (§30): 2 calls.
- Requires kariricode/router ^5.0, which moved its folders the same way.
- The lock moves to kariricode/contract 2.16.1, kariricode/exception
  2.1.12 and kariricode/router 5.0.0.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [4.1.0] — 2026-12-12

### Added

- `SseEvent::failure(Failure)`: the error event of a kariricode/exception
  `Failure`, type `error`, data the failure as JSON with its category as
  `code`, and the failure's delay as `retry` (ADR-006).
- `SseEmitter::fail(Failure)`: emits that event and ends the stream, as
  KaririCode Specification ADR-001 decides for SSE.

### Changed

- Requires kariricode/exception `^2.1` (and through it kariricode/contract
  `^2.14.1`).

## [4.0.0] — 2026-11-27

First published release. The code is the reviewed 4.0 (kariricode-sse-v4.0,
2026-03-03), brought to KaririCode Spec V4.3.3 before publication; the fixes
below were found on the way.

### Security

- A value could split an event on the wire. The id and the event type were
  written as given, and data was split at LF only, while a browser also ends
  a line at a lone CR: `"hi\revent: admin"` in the data, or a line break in
  an id, reached the client as fields the server never set. Ids with CR, LF
  or NUL and event types with CR or LF are now refused when the event is
  built (1600, 1601), and data and comment text are split at CR LF, LF and
  CR (ADR-002).

### Fixed

- `EventStore::since()` returned an empty list both when the client was up
  to date and when its id had been evicted, so a client that fell too far
  behind silently missed events. It now returns `null` for an id the store
  does not hold (ADR-005).
- When an id repeated, replay started after its first occurrence and sent
  events the client already had; the lookup now starts from the newest
  event.
- Removing the output buffers looped forever when one refused removal.
- `close()` closed a stream the caller passed in; the emitter now closes
  only the `php://output` stream it opened.
- `fwrite()` may write part of a frame; the rest is now written, or the
  write fails as a whole.
- A closed emitter reopened `php://output` and sent headers again when
  `emit()` came after `close()` without a `start()`; it now throws 1622.
- `SseNormalizer` claimed any request whose Accept header contained the
  text `text/event-stream`, including `text/event-streamx` and q=0, and
  `normalize()` relied on `assert()` for a request it did not claim. It now
  parses the media ranges (RFC 9110 §12.5.1) and throws 1630.
- A negative retry, a negative emitter delay and a store capacity below 1
  were accepted.
- README examples called `InMemoryEventStore(maxEvents: ...)` (the argument
  is `capacity`), passed a possibly null Last-Event-ID to `since()`, and
  claimed no dependency but kariricode/contract.

### Changed

- **Breaking.** `SseException` is replaced by four final classes on
  kariricode/exception family bases, with codes 1600–1699 under the prefix
  SSE: `InvalidEventException` and `UnsupportedRequestException`
  (Validation), `InvalidConfigurationException` (Configuration) and
  `StreamException` (Runtime) (ADR-003).
- **Breaking.** `EventStore` extends `\Countable` and `since()` returns
  `?array`.
- `SseNormalizer::METHOD` names the pseudo-method "SSE" that event-stream
  routes are registered under; SPEC-001 and the README said `SSE_SUBSCRIBE`,
  which the code never used.
- PHP warnings of a failed write are silenced without the `@` operator.
- Every type documents its role, ARFA principle, preconditions,
  thread-safety, side effects, an example and references (§17).
- `composer.json`: `php` `^8.4`, `kariricode/exception` `^2.0.2`, G4 metadata
  in `extra.kariricode`, no `require-dev`.

### Added

- Quality gates through KaririCode Devkit with the configs in the repository
  (ADR-004): PHPStan max, Psalm level 1, PER-CS, §13 complexity, Infection
  (MSI ≥ 80), composer audit of runtime and toolchain, secret scan, CycloneDX
  SBOM, CI pinned by commit SHA.
- Conformance suite (`tests/Conformance`): Spec V4.3.3 rules over every type
  and the code block against the ecosystem registry.
- ADR-002 to ADR-005, the amendment to ADR-001, SPEC-001 for 4.0.0,
  `docs/quality/QD-V433-COMPLIANCE.md`, SECURITY.md and CONTRIBUTING.md.
