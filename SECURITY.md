# Security Policy

## Supported versions

| Version | Supported |
|---|---|
| 4.x | yes |

## Reporting a vulnerability

Report it privately through GitHub's
[security advisories](https://github.com/KaririCode-PHP/sse/security/advisories/new),
or by e-mail to walmir.silva@kariricode.org. Please do not open a public
issue.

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

## ASVS 5.0, level 1

The relevant requirements are output encoding for the target interpreter
(here, the event-stream parser) and not logging sensitive data; the threat
model above maps them. The package handles no credentials, sessions or
files.
