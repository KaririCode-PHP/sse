# QD-V433: kariricode/sse 4.0.0 — compliance with Spec V4.3.3

**Status:** Measured · **Date:** 2026-11-27 · PHP 8.4.28, PHPUnit 11.5.56, PHPStan 2.3.7, Psalm 6.19.1, PHP-CS-Fixer 3.95.27, Infection 0.35.5 (all pinned in `devkit.php`, ADR-004)

Reproduce with `composer check` and `composer security`; each number below
comes from that run. Runtime: kariricode/contract 2.12.1, kariricode/exception
2.0.2, kariricode/router 4.1.0, psr/http-message 2.0.

Toolchain amended 2026-12-02: the complexity check, the secret scan and
the SBOM run from KaririCode Devkit 1.3.1 (`kcode complexity`,
`kcode secret:scan` with its self-test, `kcode sbom`), and CI pins kcode
1.3.1 by version and SHA-256. The copies in `tools/` are gone; the tool
versions pinned in `devkit.php` do not change.

## 1. Gates (§29.1)

| Gate | Command | Result |
|---|---|---|
| Style | `composer cs-check` (PER-CS 2.0) | pass: 0 files to fix |
| Static analysis | `composer phpstan` (level max; src, tests, tools) | pass: 0 errors |
| Static analysis | `composer psalm` (errorLevel 1) | pass: 0 errors |
| Complexity | `composer complexity` | pass: 49 methods within budget, 0 accepted breaches; cognitive complexity 0 errors |
| Unit | `composer test-unit` | 75 tests, 227 assertions, all pass |
| Conformance | `composer test-conformance` | 20 tests, 259 assertions, all pass |
| Mutation | `composer mutation` (MSI and covered MSI ≥ 80) | pass: MSI 95%, covered MSI 95% (209 mutants: 195 killed, 4 time-outs, 10 escaped) |
| Security | `composer security` | `composer audit --locked`: 0 advisories (runtime and toolchain); secret scan: clean |
| SBOM | `composer sbom` | CycloneDX 1.5, 4 runtime components |

Of the 10 escaped mutants, 6 change conditions that test the SAPI output
(`connection_aborted()`, `flush()`, closing `php://output`), which a CLI run
cannot reach; the other 4 are equivalent: the early return of a second
`close()`, the first `.=` on an empty frame, the fallback of a
`preg_split()` that cannot fail, and `>` against `>=` before an
`array_slice()` that keeps the same events.

## 2. Rules (§29.2), checked by `tests/Conformance`

| Rule | Result |
|---|---|
| One type per file, strict types, namespace | 12 of 12 types |
| Classes final | 9 of 9 classes |
| Exception families (§8.4) | 4 of 4 classes, one family each, on a kariricode/exception base, named constructors only |
| Codes (registry 1600–1699, prefix SSE) | 10 codes, unique, in the documented ranges; the row in CODE-BLOCKS.md of kariricode/exception 2.0.2 |
| No echo of input (E-047) | fixed messages; no interpolation in exception classes |
| Zero-argument getters, setters, magic methods (§18) | 0 |
| Static or writable public state (§18) | 0 |
| Untyped constants | 0 |
| Error suppression, eval, debug output | 0 |
| Docblocks C1–C5 (§17) | 12 of 12 types |
| ADRs with the canonical sections | 5 of 5 |
| Imports (§31) | kariricode/router and PSR-7 only in `src/Integration` |

## 3. Accepted deviations

| Item | Reason |
|---|---|
| `object` parameters of `SseNormalizer::canNormalize()` and `normalize()` | the signatures of kariricode/router's `RequestNormalizer`, the router's accepted deviation (its ADR-002) |
| `SseEmitter::__construct(mixed $output)` | PHP has no resource type; the constructor accepts an open stream or null and throws 1612 for anything else |
| SAPI branches without unit tests | headers, output buffers and `connection_aborted()` need a web SAPI; the stream branch carries the same writes and is tested byte for byte |

## 4. Open items

1. The release tag is created by the GitHub release form and is not signed
   (§32); signing needs the maintainer's key.
2. Only `InMemoryEventStore` ships; a shared store for several processes
   (Redis, a database) is left to adapter packages.
