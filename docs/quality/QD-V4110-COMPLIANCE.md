# QD-V4110-COMPLIANCE: kariricode/sse

Quality record of version 6.1.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`a9634dc36`](https://github.com/KaririCode-PHP/sse/commit/a9634dc3605d219fdf92155c213a12b89208ec97),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The next commit adds these results and changes nothing else.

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
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 125 tests, 774 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 97.35% (147 of 151), domain 94.67% (71 of 75); branches: 97.74% (173 of 177), domain 95.40% (83 of 87); counted on a copy of `src/` in which the 3 unqualified calls of functions such as `substr()` have a leading backslash, because PHP 8.4 compiles each of them to two paths and the second one, a function of that name in the namespace, does not exist | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 93%, 279 mutants, 17 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 31 tests, 471 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 21 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 23 run, 5 illustrative | pass |

## Reproduction

[CI run 52410625713](https://github.com/KaririCode-PHP/sse/actions/runs/52410625713) ran every check above except coverage,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`a9634dc3605d219fdf92155c213a12b89208ec97`. The reviewer is an AI agent (Claude) that wrote
one of the changes, the correction for compressed output, and the wording of the
corrections of documents that it asked for, and none of the others.
Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | This review read the README, SECURITY.md, SPEC-001, CONTRIBUTING.md, ADR-001, 002, 005 and 006 and the 6.1.0 section of the changelog against the code, and ran the examples of the README. What the README, ADR-001 and CONTRIBUTING.md say about the tests under a web server is true. The review had the documents add that a loop that waits for events needs ping() to see that the client left, which servers give no stream to write to, and which versions of the other KaririCode packages come with Exception 3; at this commit they hold these texts. |
| G3: a manual review for P0 issues | Accepted, no P0 | No critical defect. Besides comments, one line of code under src/ has changed since 6.0.2: an empty output buffer now ends without a flush, so that a browser can read the stream when PHP compresses its output. Tried on this commit under PHP's built-in web server, every event reaches a client that takes gzip, as it reaches one that does not. A parser written for this review from the WHATWG standard read 40,804 random events, with line breaks, control characters and invalid UTF-8 in every field, back exactly as they were given: no value adds a field or an event. The replay store answered 75,000 random questions on order, limits, repeated and unknown ids as ADR-005 says. The emitter sees a client that left on Unix and TCP sockets and under a web server. The tests under PHP's built-in web server ran 200 times on this commit, eight at a time, without a failure, and left no process and no file behind. |
| G4: the declared levels have evidence | Accepted | All four rows of the ASVS 5.0 map in SECURITY.md were checked against the code, and the ten tests they name exist. The first row said that an event type with a NUL is refused, which holds for ids only and is made exact. ARFA 1.3 level 1 and ASVS 5.0 level 1 agree in composer.json, README, SPEC-001 and SECURITY.md. |

The reviewer wrote the one-line correction for compressed output and its tests; the agent that prepares the release read it and committed it without a change. The review ran on PHP 8.4.21 with memory streams, sockets and PHP's built-in web server; it does not cover php-fpm, Apache, FrankenPHP, HTTP/2 or a browser. The complete test suite passed on this commit; the review did not repeat static analysis or mutation testing. Four follow-up points, none of them new in 6.1.0, are kept in a public issue.
