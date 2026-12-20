# B7.3-E.3.1 — Pre-dispatch Failure Diagnosis & Safe Diagnostics

Date: 2026-12-19. **Offline diagnostics correction completed; historical failing predicate remains UNKNOWN. Migration remains HOLD.** No database, backup, migration, PHPUnit, service or maintenance operation occurred in this task.

## 1. Repository and evidence verification

Backend: canonical `D:/AALYASSIN/Projects/work/YamakProject/yamak-backend`, origin `https://github.com/ahmadkashami/yamak-backend.git`, main, HEAD `24285241a3909f5134cb073cc723f75ad9def9a0`.

Expo: canonical `D:/AALYASSIN/Projects/work/YamakProject/YamakExpoNew`, origin `https://github.com/ahmadkashami/YamakExpo.git`, main, HEAD `1466a008eae5db24420e9e91b97cb277fc7cdd80`.

Both match accepted identities. Existing dirty/untracked source retained. Command-local safe.directory only; no index/branch/publication changes. Read the existing execution/rerun reports, runbook, adapter source, relevant plans/context and archived failed-run metadata. Restricted run files were read/fingerprinted in normal owner context only; no receipt executed and no ciphertext decrypted.

## 2. Confirmed facts versus remaining uncertainty

**Confirmed diagnostic defect:** the original catch discarded the gate code/message and execution stage, printing only get_class(exception). All local demand predicates threw RuntimeException; different failed predicates therefore produced the same output. This exact information-loss behavior was reproduced offline with two distinct safe gate failures. Original E.3 output, archived receipt and run closure establish a pre-dispatch stop but cannot recover the discarded predicate.

**Historical root cause: UNKNOWN.** No raw original trace or safe gate identifier exists. No result.json or framework migration output was created; dispatch ordering places the stop at or before execution reservation. Actual failure-state audit previously verified ledger target count 0, receipt table absent and all original schema/data unchanged. These facts do not prove which preceding predicate threw. No root cause is invented, and no speculative connection/configuration/fingerprint correction was applied.

### Pre-dispatch path traced against preserved evidence

| Gate group / source path | Existing support | Limit |
|---|---|---|
| Windows CLI / explicit apply arguments | Original exact command and native exit recorded | No original per-gate entry trace |
| Canonical gate path / runs containment / unstarted reservation | Real original gate existed; no result reservation; later archive/closure preserved | Later successful file inspection is not a recorded pass inside failed invocation |
| Private inspector | Before/after independent owner-context calls passed | Original PHP-launched inspector exit was not retained individually |
| JSON execution scope, authorization, writer exclusion, backup/hash evidence | Archived receipt and immutable backup/baseline records; pure post-failure gate recheck passed in E.3 | Receipt is now expired/closed; never reuse as live authorization |
| Baseline format/target/hash/freshness | Metadata shows expected B7E2-v1 scope and recorded current-run capture | No original adapter baseline predicate outcome retained |
| Exact migration source/hash | Accepted complete before/after/archive hashes matched | Does not certify any later unrelated predicate |
| Environment file / inherited overrides / base path / caches | Original nonsecret post-failure match checks passed | Original per-field outcome and invocation-specific context not recorded |
| Approved server baseline / listener | Actual independent target/listener checks passed | Not proof of all gates on actual migration-manager PDO |
| Application bootstrap / manager / PDO pinning / outer transaction | Source ordering and accepted offline fake-PDO behavior reviewed | No original stage/PDO-admission receipt; cannot reproduce live condition under no-DB scope |
| Unsupported schema objects / original snapshot | Independent preparation/failure audits passed | Failed invocation's snapshot/serialization state not preserved |
| Ledger uniqueness / known and pending migration set | Preparation required exactly the candidate; ledger remained unchanged | Failed adapter predicate not individually logged |
| Eligible history / complete backup-baseline comparison | Existing baseline contains one eligible pair; full independent after-stop comparison passed | No failed adapter's comparison booleans captured; mismatch must not be asserted |
| Final receipt/hash recheck / reservation creation | Reservation absent and dispatch not started | Cannot exclude a reservation-time failure solely from absence of its file |

Every relevant pre-dispatch group remains fail-closed. Inspecting historical files is not a live revalidation, and no old pass is fabricated from current source review.

## 3. Exact source corrections

All implementation changes confined to B7_INTEGRATION_LOCAL:

- **safety.php:** GateFailure remains a RuntimeException for existing callers, retaining known stable gate IDs; explicit expected-condition catalogue; observed values limited to booleans/counts/null and a fixed list of nonsecret configuration field names. Unknown messages/keys/values are withheld. Added pure failureDiagnostic, activeReceipt and baselineScope helpers.
- **adapter.php:** execution stage assigned before each pre/post-dispatch block; dispatch flag changes only immediately before the actual migrator call. Inspector exit recorded numerically; baseline fields, pending-set counts and snapshot/ledger/eligibility match booleans can be diagnosed without private values. Catch prints sanitized JSON and, only after the fresh private run/receipts are validated, writes failure.json. Logging failure is reported as a boolean, never by dumping another raw exception.
- **diagnostics-offline.php:** focused regressions using synthetic exceptions/receipt fixtures and negative CLI invocations which cannot reach application bootstrap/PDO admission.
- **README.md:** current state, diagnostic contract and closed-receipt rules updated; previous failure history retained.

**Proven adjacent receipt-reuse defect:** original source checked result.json only, accepted arbitrary receipt basenames and did not reject a run-closed.json/gates.failed.json marker. That could fail to explicitly reject an archived/closed run before other checks. Corrected as required by this task: only gates.json is eligible, and result.json, run-closed.json, gates.failed.json or failure.json refuses the run before inspector/bootstrap. This is not claimed as the cause of the original E.3 failure, whose receipt was active at that time. It strengthens rather than removes a safety condition.

No PDO identity/pinning/connection replacement/reconnect, exact-source, freshness, writer/backup or data-preservation predicate was weakened. Original migration/shared guards/runner/business logic unchanged. No adapter redesign or new dependency.

## 4. Diagnostic contract and redaction

Future failed invocations report these seven required fields:

```json
{
  "execution_stage": "backup-comparison",
  "gate_id": "backup-baseline-drift",
  "sanitized_reason": "Required safety condition was not satisfied.",
  "expected_condition": "Current original tables, ledger and eligible pairs equal the verified backup baseline.",
  "observed_condition": {"condition_passed": false, "tables_match": false},
  "migration_dispatch_started": false,
  "exit_code": 1
}
```

This is a synthetic format example, **not the historical failing gate**. Stage and gate are allowlisted, and expected text comes from fixed source, not exception text. No password, username/password pair, DSN/connection string, backup payload, raw row/hash values, raw exception message, stack trace or stack arguments are emitted. Unknown exceptions retain an intentionally generic safe category and stage; their exact internal cause must not be inferred. A known shared guard may still appear as unexpected-exception if it does not expose an allowlisted local gate code; that limitation is explicit.

Early rejection of an archived/consumed/invalid run produces console JSON only and does not alter its evidence. A failure.json created in a newly validated run is also a consumption marker. Actual post-dispatch failures preserve migration_dispatch_started=true; no success, rollback or retry is inferred from the diagnostic.

## 5. Offline reproduction and regression results

All checks used installed PHP/framework classes and fake PDO objects or pure functions. No PHPUnit, application kernel bootstrap, real PDO connection, maintenance window or actual failed receipt reuse.

| Check / attempt | Actual result | Evidence under B7_INTEGRATION_LOCAL/evidence/E3.1 |
|---|---|---|
| Static attempt 01 | Four PHP syntax exits 0; unchanged inspector PowerShell parser errors 0 | static-attempt01.json |
| Complete existing offline suite, attempt 01 | **PASS: 50 checks, native exit 0** | offline-attempt01.log / .exit.txt |
| Focused diagnostics suite, attempt 01 | **PASS: 45 checks, native exit 0** | diagnostics-attempt01.log / .exit.txt |

The original class-only information loss was reproduced; the **historical runtime predicate itself was not reproduced**. Focused checks distinguish two known gate codes, verify baseline false-predicate/freshness/shape observations, inspector exit context, all required diagnostic fields and true/false dispatch state. Synthetic password/DSN and generic secret sentinels in RuntimeException, PDOException, JsonException, unknown stage/gate and observation fields are excluded from output.

Invalid execution scope and stale/scalar baselines remain rejected. Synthetic result/closure/archived/prior-failure markers are rejected by the pure function and the real CLI entry's early handler, native exit 1 as expected, without touching their files or reaching inspector/bootstrap. No real failed receipt was passed to the adapter. Entry/malformed-argument rejection confirms raw argument values are not echoed. These expected negative exits are passing test assertions, not failed migration attempts.

The 50-check existing suite continues to cover configuration/identity/hash/path/receipt/pinning/reconnect/fallback/failure/container safety. Existing OS limitations retained: file-symlink creation permission denied (not counted as a pass); existing Windows junction rejection tested. Its historical fixture-helper policy limitation is reported, not bypassed. No broad/repeated runtime suite executed.

## 6. Evidence preservation

Original B7_INTEGRATION_MIGRATION_EXECUTION_REPORT.md, adapter failure/rerun reports, old offline/lifecycle logs and accepted migration archive remain unchanged. All existing files in private `runs/E3-20261219T104909Z/`, including encrypted backup, gates.failed.json, baseline, closed-run and failure audit, were fingerprinted before and after; no decryption, mutation, reuse or newly issued approval. Synthetic regression directories are separate and cleaned after checks.

The previous backup is an immutable historical recovery artifact, **not a fresh backup for another attempt**. The expired/closed receipt stays archived. No new real authorization/maintenance/backup receipt was generated. Existing dirty source and shared safety files preserved; focused diff/document whitespace and byte-preservation checks recorded at delivery.

## 7. Remaining uncertainty and minimum safe next procedure

Historical failing condition remains unresolved because the original run discarded its gate/stage details. Database/PDO/bootstrap and current data checks are **Not Run** in E.3.1. Do not describe any hypothetical configuration, PDO mismatch, baseline comparison or filesystem issue as confirmed.

Diagnostics are **source/offline-ready**, not migration runtime acceptance. A future migration attempt requires separate explicit authorization and **new** real maintenance, fresh encrypted target-only backup/current audit and active receipt. Do not run the adapter with old/archived data to discover the next error. If properly authorized later, capture the first safe JSON/failure.json with its stage/code/expected/observed/dispatch fields; stop on failure without automatic retry or destructive recovery. If only read-only diagnosis is authorized, do not invoke the normal apply adapter, which can migrate once its gates pass.

This is the minimum supported evidence-gathering path without weakening existing gates or introducing a new diagnostic execution mode. No new task or live preparation was performed here. Current migration remains unapplied according to the preserved E.3 audit; no new database-state claim is made.

## 8. Documentation and status

Created this diagnosis report; updated local README, integration runbook, backend test plan, notifications plan and Expo PROJECT_CONTEXT/rebuild plan. Original execution report preserved as historical evidence. Notion https://app.notion.com/p/43b504cf860e81f5bc10d45642ff0272 is ChatGPT-managed; no update made.

Prior accepted 77/733, separate E.2.1 1/150, 25-copy correction, B7.4 source acceptance and deferred CON-01..04 retained. No migration/backup/database/service/PHPUnit/policy/dependency/environment/Git publication/B7.5 operation. **STOP. No migration retry authorized or attempted.**
