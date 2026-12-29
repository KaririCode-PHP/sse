# Security Policy

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Supported versions

| Version | Supported |
|---|---|
| 6.x | yes |
| < 6.0 | no |

## Reporting a vulnerability

Report it privately through GitHub's
[security advisories](https://github.com/KaririCode-PHP/sse/security/advisories/new),
or by e-mail to [security@kariricode.org](mailto:security@kariricode.org). Please do not open a public
issue.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Threat model

An event stream carries data that often comes from users (chat messages,
notifications, names) to browsers that parse it line by line. The package
defends the frame, not the content:

| Threat | Defence |
|---|---|
| A value smuggles a field into the frame (`event:`, `id:`, `retry:`, a second event) through CR or LF | ids and event types with a line break are refused when the event is built (1600, 1601); data and comment text are split at CR LF, LF and CR, so every line stays a `data:` or comment line (ADR-002) |
| A NUL in an id makes the browser drop it, breaking replay | refused (1600) |
| A crafted Last-Event-ID replays someone else's stream | out of scope of the store: `since()` only matches ids it holds; deciding which stream a client may resume is the application's authorization |
| Client data in logs | exception messages are fixed text; the only value, the file name in 1620, is a server path and goes through `quote()` (E-047) |
| Memory growth from replay | `InMemoryEventStore` keeps at most `capacity` events (default 1000) |
| A buffered proxy delays or batches events | `X-Accel-Buffering: no` for nginx; other proxies need their own configuration |

Out of scope, by design:

- The content of `data`: the browser hands it to JavaScript as text. Encode
  it for the context the page uses it in (for example, never assign it to
  `innerHTML`).
- Authentication of the subscription and the CORS policy of the endpoint:
  the application decides both before it starts the emitter.
- Denial of service through many open connections: each stream holds a PHP
  worker or fiber (ADR-001); limit connections in the server or proxy.

## Supply chain

- Runtime dependencies: `kariricode/exception` (the bases of the exceptions), and
  `kariricode/router` with `psr/http-message`, which only `SseNormalizer` uses.
- `composer.lock` and `devkit.lock` are committed. `composer security` audits the
  runtime and the toolchain, scans the tree for secrets and runs the fail-closed tests.
- `composer sbom` writes a CycloneDX 1.5 document; CI keeps it as a build artifact.
- CI checks the SHA-256 of KaririCode DevKit before it runs, pins every action by its
  full commit SHA and runs the dependency review on pull requests.
- Each release is a signed tag (Specification 4.11.0 §32.2).

## ASVS 5.0 requirement map

The package declares level 1; level 2 rows are listed where it already
helps. ASVS verifies applications, so each row names what the package does
and what stays with the application; the threat model above gives the
reasoning. The package handles no credentials, sessions or files.
Requirement texts:
[OWASP ASVS 5.0.0](https://github.com/OWASP/ASVS/tree/v5.0.0).

| Requirement | Level | What the package does | Left to the application | Evidence |
|---|---|---|---|---|
| V1.2.1 output encoding for the interpreter | 1 | the frame is encoded for the event-stream parser: data and comment text are split at CR LF, LF and CR, so every line stays a `data:` or comment line; ids with a line break or a NUL, and event types with a line break, are refused when the event is built (1600, 1601) | encode `data` for the page context that uses it (never assign it to `innerHTML`) | `EventSerializerTest::serializesTheWireFormat`, `aLineBreakInDataOrACommentCannotForgeAFieldOrAnEvent`, `commentsGetOneColonPerLine`, `anIdThatWouldSplitTheFieldIsRefused`, `anEventTypeWithALineBreakIsRefused` |
| V8.2.2 data-specific access | 1 | `since()` replays only ids the store holds | decide which stream a client may resume (`Last-Event-ID`) before starting the emitter | `sinceReturnsTheEventsAfterTheIdOldestFirst`, `anUnknownIdIsNullNotAnEmptyList` |
| V15.2.2 resource-demanding functionality | 2 | `InMemoryEventStore` keeps at most `capacity` events (1000 by default) | limit open connections in the server or proxy: each stream holds a worker or fiber | `theOldestEventsDropOutAtCapacity`, `theDefaultCapacityIsAThousandEvents` |
| V16.4.1 log injection | 2 | exception messages are fixed text; the only value, a server file name (1620), goes through `quote()` | — | `aFileNameWithControlsCannotForgeALogLine` |
