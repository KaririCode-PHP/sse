# QD-V4110-COMPLIANCE: kariricode/sse

Quality record of version 6.1.1 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2027-01-02 on revision [`f06d3a32a`](https://github.com/KaririCode-PHP/sse/commit/f06d3a32ae83076ea783920223e7611df72a6d91),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commit after it changes documents only: it adds the version, its date and these results.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 39 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 61 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 21 files, 0 findings, 0 accepted | pass |
| Instruction counts | `kcode perf:cachegrind` | required on the request path or with a stated performance number (§13.4) | none declared: the README states no performance number, and an application runs it on its event-stream endpoints, not for every request (E-078) | not applicable |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 126 tests, 777 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 97.33% (146 of 150), domain 94.59% (70 of 74); branches: 96.24% (179 of 186), domain 95.40% (83 of 87) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 94%, 278 mutants, 15 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 31 tests, 471 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 22 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 23 run, 5 illustrative | pass |

## Reproduction

[CI run 53289977558](https://github.com/KaririCode-PHP/sse/actions/runs/53289977558) ran every check above except coverage,
which CI does not repeat. Another job ran the same 126 tests with PHP 8.5.14 and the lowest dependencies, and all pass.

Coverage ran on the same revision with PHP 8.4.29: PCOV for the lines and Xdebug 3.4.5 for the branches. The domain is `src/Core`.
The build of Xdebug leaves out the paths, which this count does not use, and has one correction, a bounds check for generators
that resume. The count is of `src/` as it is: PHP 8.4 compiles an unqualified call such as `substr()` to two branches, and the
second, a function of that name in the namespace, does not exist.

## Not automated

Two gates wait for a reviewer, and are **open** for 6.1.1:

- **G2, the content:** C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6).
- **G3:** a manual review for P0 issues.

The corrections since 6.1.0 were written or integrated by an AI agent (Claude), which does not review its own work. G4 is met:
`composer.json` declares both levels, and the conformance tests check it. The review of 6.1.0 is in
[its record](https://github.com/KaririCode-PHP/sse/blob/v6.1.0/docs/quality/QD-V4110-COMPLIANCE.md); it does not cover what changed since.
