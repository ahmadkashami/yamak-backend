# B7.3-E.2.1 — Windows Path Correction & Validation Rerun

Date: 2026-12-19. **Path correction and authorized validation completed. Offline PASS; single disposable lifecycle PASS. Integration migration remains HOLD.**

## 1. Repository verification and scope

| Repository | Verified canonical root / origin | Branch | HEAD |
|---|---|---|---|
| Backend | `D:/AALYASSIN/Projects/work/YamakProject/yamak-backend` / `https://github.com/ahmadkashami/yamak-backend.git` | main | `24285241a3909f5134cb073cc723f75ad9def9a0` |
| Expo | `D:/AALYASSIN/Projects/work/YamakProject/YamakExpoNew` / `https://github.com/ahmadkashami/YamakExpo.git` | main | `1466a008eae5db24420e9e91b97cb277fc7cdd80` |

Both match the accepted baselines. Existing dirty and untracked files preserved. All source corrections are confined to B7_INTEGRATION_LOCAL. No migration/lifecycle-test/shared-guard/runner/Expo/business-logic changes. No Git index/branch/publication changes; command-local safe.directory only.

## 2. Exact original root cause and correction

Original safety.php::evidenceFile resolved only the evidence file with realpath, normalized its separators, then compared it to the **unresolved supplied directory string** using a case-sensitive starts-with comparison. Offline temp paths used the existing Windows 8.3 user-directory alias (`AALYAS~1`); the file resolved to the long user-directory path. Thus equivalent directory identities failed `evidence-directory`. This was a representation mismatch, not a database safety failure.

Corrected source files:

- `B7_INTEGRATION_LOCAL/safety.php`: small canonicalPath helper; both directory/file canonicalized; Windows case-insensitive comparison with a trailing separator boundary; hash/read the canonical file; same path policy for fixed migration identity.
- `B7_INTEGRATION_LOCAL/adapter.php`: validate original gate path before resolving it; canonicalize gate/run roots with the same policy rather than discarding link/traversal evidence first.
- `B7_INTEGRATION_LOCAL/inspect.ps1`: reject reparse ancestors before enumeration and inspect children iteratively without recursively traversing a junction before rejecting it.
- `B7_INTEGRATION_LOCAL/offline.php`: focused path regressions and capability-aware link checks; original config/identity/gates/pinning/failure/manager checks retained.

Path policy requires existing absolute drive paths, resolves both short/long forms with realpath and rejects failed resolution. It rejects relative/UNC/device paths, control/wildcard/ADS characters, dot/parent/empty/ambiguous trailing-dot-or-space components and link ancestors. A containment separator prevents sibling-prefix acceptance. Final symlink files remain refused. No traversal is normalized into permission, no containment check removed. Restricted ACL checks remain mandatory; this is not a hostile same-account filesystem mutation sandbox.

README updated to current validation status while retaining original failure history. Original B7_INTEGRATION_MIGRATION_ADAPTER_REPORT.md and original failed log/exit file are byte-preserved.

## 3. Every validation attempt and result

All evidence is local-only under `B7_INTEGRATION_LOCAL/evidence/E2.1/`; original E.2 evidence stays at its original paths.

| Attempt | Actual result | Evidence |
|---|---|---|
| Historical E.2 offline run | FAILED, native PHP 255; unresolved directory versus resolved file | Original offline-validation.log / .exit.txt unchanged |
| E.2.1 static attempt 01 | Three PHP syntax exits 0; inspector/fixture PowerShell parse errors 0 | static-attempt01.json |
| E.2.1 offline attempt 01 | FAILED, native PHP 255 at offline-fixture-creation, after original path comparison/regressions progressed | offline-attempt01.log / .exit.txt |
| Fixture-helper diagnostic | Native Windows PowerShell exit 1: running scripts disabled by execution policy | path-diagnostic.log / .exit.txt; exact attempted helper archived as path-fixtures-blocked.ps1 |
| E.2.1 static attempt 02 | Three PHP syntax exits 0; both then-present PowerShell files parse errors 0 | static-attempt02.json |
| E.2.1 offline attempt 02 | **PASSED, native PHP 0, 50 checks**, zero real database connections | offline-attempt02.log / .exit.txt |
| Source snapshot gate | Full before/archive hash and exact byte comparison PASS before dispatch | source-before.json and source/ migration copy |
| Single guarded lifecycle | **PASSED, exit 0, 1 test / 150 assertions** | lifecycle.log / .exit.txt |
| Post-lifecycle source/preservation | Full before/after/archive equality and byte comparison PASS; lifecycle temp directory absent | source-after.json; final preservation receipt |

The related offline fixture issue was handled without weakening path checks or changing policy. The PowerShell fixture could not execute under the host policy; no ExecutionPolicy bypass, inline-script fallback or service/environment change was used. Removed that dependency from the offline suite, used native permission-respecting file-symlink capability detection and verified rejection of an **existing Windows compatibility junction**. The unused blocked fixture helper was archived as diagnostic evidence and removed from the active local source directory.

Passing 50 checks cover the original target/config/server fields, exact file/hash, missing/stale authorization/writer/backup evidence, backup/baseline drift, fake-PDO identity/pinning/replacement/lazy replacement, reconnect/fallback/dynamic connections, failure propagation and early container/factory registration. New path checks cover actual short/long alias equivalence in both directions, slash variants, unresolved/relative/NUL/ADS paths, ambiguous components, dot/parent traversal, prefix-sibling and file-as-directory rejection, nested containment and junction ancestors.

**Supported/unsupported distinctions:** alias difference actually observed=true; existing junction tested=true. Native file-symlink creation returned Permission denied, so that creation-dependent regression is unavailable, not a passed case. New junction fixture creation via -File is NOT VERIFIED because policy blocked it. Offline success is not actual integration PDO, ACL/listener inspector runtime or universal link capability acceptance.

## 4. Full current-source provenance

Before lifecycle, after lifecycle and archived source all have:

`C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A`

Exact copy: `B7_INTEGRATION_LOCAL/evidence/E2.1/source/2026_12_13_000001_create_user_notification_reads_table.php`.

source-before.json records expected/full before/archive hashes, byte length, exact byte equality and successful offline gate before dispatch. source-after.json records after/archive hashes, equality, exit and temp cleanup observation. Archive and current file compare byte-for-byte, not just abbreviated hashes. No migration edits.

This is a **new verified current-source baseline** established by the authorized current-source lifecycle revalidation. It does not recover or reconstruct the missing old full historical digest. Previous accepted 77 successful tests / 733 assertions remain the prior separate executions; this additional **1 / 150** revalidation is recorded separately and is not another unique test-method coverage claim.

## 5. Exactly one guarded lifecycle execution

Executed from canonical Backend, strictly after offline PASS and snapshot PASS:

```text
composer test:guarded -- --stop-on-failure --filter test_actual_populated_migration_lifecycle_preserves_history_and_supports_canonical_read_state tests/Feature/B7PopulatedMigrationLifecycleTest.php
```

Actual completion: **exit 0**, PHPUnit 11.5.55 / PHP 8.2.12, `OK (1 test, 150 assertions)`, PHPUnit time 00:06.742, memory 46 MB. No second guarded command, verification-only run, retry or parallel operation.

Guard receipt: fixed testing environment, yamak_test_disposable, canonical nonblocking exclusive lock acquired, owner PID 3688. Preliminary actual_database=not-checked is the pre-bootstrap stage, not final identity proof. The actual passing test output verifies disposable database plus the approved six-field server identity. No integration/source/production connection.

Actual lifecycle evidence: 25 pre-target copies; real receipt migration; original 8 notifications/3 users retained; fingerprint before/after `a930e05c5fbef6c1c38e80c92e47903504c61092e63363e24d30bef2e42cd86b` matched; receipt table created and migration logged once; six final receipts after endpoint assertions. Passing intended assertions cover schema/FKs/indexes, historical nullable read timestamps, exact original-data preservation, duplicate rejection/cascades, forward-only rollback refusal and post-migration counts/isolation/read-state behavior.

Composer emitted a Git dubious-ownership warning during its version probe, but continued through the canonical guarded runner and test; final native exit 0. No global Git configuration was changed and no command was repeated to suppress it.

## 6. Cleanup, guard behavior and preservation

The unchanged test's teardown exact-ID cleanup and transaction-level checks completed without a test error. The fixed lifecycle temporary directory `C:/Users/AAlYassin/AppData/Local/Temp/opencode/b7-populated-migration-lifecycle` was checked after completion and is absent. Offline synthetic fixtures are removed in finally; the separately created diagnostic fixture directories were removed using exact nonrecursive paths. Diagnostic logs and original failure evidence remain.

Guard ownership/config/actual identity checks passed in the existing lifecycle path. Normal runner completion executes its existing finally release. No second guard/DB probe was added; independently re-acquiring the lock and post-teardown database-residue auditing were not performed and are not claimed.

Pre-edit hashes cover all pre-existing dirty source files, guards/runner, migration/test, original failure report/evidence and document prefixes. Final read-only comparison verifies their preservation; only four authorized local source files/README and the requested appended documents changed. No backup, service shutdown/restart, migration source/lifecycle test edits, shared infrastructure change, new database/dependency/environment, staging/commit/push or B7.5 work.

## 7. Final integration checklist and remaining gates

The current-source provenance and offline blocker are resolved. **Integration execution is still HOLD / not currently runnable through the adapter under the observed host policy.** The adapter's inspectB7 launches inspect.ps1 using the same Windows PowerShell -File mechanism that the fixture diagnostic showed blocked. Inspector itself was not run; approved operational resolution is required before relying on it. No policy bypass/change is authorized here, and no actual integration PDO safety is claimed from mocks/disposable execution.

Before any separately authorized integration operation:

1. Establish an owner-approved supported execution path for the existing inspector under host policy; do not bypass controls or assume parsing means execution works.
2. Reverify roots/HEADs, current full hash and genuine operation-specific authorization/evidence.
3. Establish/maintain exclusion of all integration writers and respawn launchers; no live writer exclusion was tested here.
4. Create/verify fresh restricted target-only backup with DPAPI/readback/coverage evidence; capture complete original fingerprints/ledger/eligible pairs. No backup executed here; restore rehearsal remains Not Run.
5. Verify approved identity on the **actual migration PDO**, pin it, refuse reconnect/replacement/fallback; no integration PDO was opened here.
6. Execute only exact migration once via reviewed adapter, normal framework ledger logging; verify schema/receipts/all originals and retain evidence before owner-approved writer resumption.

No automatic apply, bare migrate, ledger edit, rollback/reset/restore/overwrite or mutation endpoint verification. If any live gate fails, stop without retry/repair. Final recommendation: **retain HOLD until the known inspector execution restriction and remaining execution-time gates are resolved; the current-source lifecycle need not be repeated.**

## 8. Documentation

Created this rerun report; updated local README, integration runbook, B7_BACKEND_TEST_PLAN.md, B7_NOTIFICATIONS_PROJECT_PLAN.md, ../../../YamakExpoNew/docs/PROJECT_CONTEXT.md and YamakExpoNew/docs/rebuild/REBUILD-PLAN.md. Preserve original failure report/evidence and all prior B6/DATA/B7 history. Prior concurrency deferral and CON-01..04 Blocked/Not Run, historical accepted 77/733, authoritative 25-copy correction and B7.4 source acceptance remain intact.

Notion https://app.notion.com/p/43b504cf860e81319550eaa16fb18ab4 is ChatGPT-managed; no update made here. **STOP. No integration migration.**
