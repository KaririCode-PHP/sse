# Contributing

## Gates

```bash
composer install     # from composer.lock: kariricode/exception, router, contract, psr/http-message
kcode init           # install the toolchain pinned in devkit.php into .kcode/
composer check       # cs-check, phpstan (max), psalm (1), complexity, the suites, mutation
composer security    # audit of the runtime and the toolchain, secret scan, fail-closed tests
composer sbom        # CycloneDX 1.5 SBOM
```

The fail-closed suite sends hostile values and broken streams and expects a refusal; run it alone with `kcode test --group=fail-closed`.

[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`) installs the tools and runs this repository's configs (ADR-004). Install once the release that `.github/workflows/ci.yml` pins by version and SHA-256. Mutation testing needs pcov or Xdebug.

## Code rules (KaririCode Specification 4.11.0)

- **Files.** `declare(strict_types=1)`, one type per file, PSR-4, PER Coding Style.
- **Type docblocks.** Each states the domain role, its preconditions, thread-safety and side effects, a usage example, references and an `@see` link (§17). The conformance suite checks the markers.
- **Prohibited.** Zero-argument getters, setters, `toArray()`/`fromArray()`, magic methods, static state, `object` parameters beyond the router's `RequestNormalizer` signatures, error suppression with `@`. kariricode/router and PSR-7 may be imported only in `src/Integration`.
- **Wire format.** No value may reach the stream with a line break outside a `data:` or comment line (ADR-002). A new field gets a test with CR, LF and CR LF.
- **Complexity.** Cyclomatic ≤ 10, cognitive ≤ 15, nesting ≤ 3, parameters ≤ 4 (§13). `tools/complexity-baseline.json` lists accepted breaches with their reasons; it may only shrink.
- **Exceptions.** A failure is a final class on the kariricode/exception base of the family of who fixes it, one per `SseCode` case; its private constructor fixes the code and each named constructor states one rule, taking no text from its caller (ADR-003, ADR-007). Messages never repeat a value the client controls. A new code takes the next free number in its range.
- **Tests.** Every bug fix ships with a test that fails without it. Test methods carry `#[Test]` and no `test` prefix (§19.8). `tests/Support/ScriptedStream` scripts partial writes, refused writes and flushes, also for `php://output`. `tests/Integration/SapiOutputTest` runs `tests/Support/sapi-stream.php` under PHP's built-in web server.

## Decisions and releases

- **ADRs** go in `docs/adr/` with Status, Date, and the sections Context, Decision, Consequences, Alternatives Considered and References, in that order.
- **Commits** follow Conventional Commits.
- **Releases** follow Semantic Versioning. Tags should be signed (`git tag -s`); releases created from the GitHub UI are not, for now.
