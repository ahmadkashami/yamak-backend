# B7.3-E.1 — Integration Migration Readiness Gates

Date: 2026-12-19. **Recommendation B — A small additional correction/verification task is required. Migration execution remains HOLD.**

This source/documentation review defines bounded operational procedures and identifies the minimum missing tooling/evidence. It does not certify runtime gates or authorize reads, backup, services, migration or PHPUnit. No existing guard, runner, migration or application source changed.

## 1. Repository verification receipt

| Repository | Verified canonical root | Verified origin | Branch | HEAD |
|---|---|---|---|---|
| Backend | `D:/AALYASSIN/Projects/work/YamakProject/yamak-backend` | `https://github.com/ahmadkashami/yamak-backend.git` | main | `24285241a3909f5134cb073cc723f75ad9def9a0` |
| Expo | `D:/AALYASSIN/Projects/work/YamakProject/YamakExpoNew` | `https://github.com/ahmadkashami/YamakExpo.git` | main | `1466a008eae5db24420e9e91b97cb277fc7cdd80` |

All expected identities match. Command-local safe.directory exceptions only. Existing Backend seed/B7 model/controller/route/test changes and untracked receipt resource/model/migration/tests preserved. Existing Expo docs/API/layout and untracked notification implementation preserved. No branch/index/publication operations.

Authoritative references reviewed: integration runbook, accepted populated rerun report, notifications plan, permanent data reference, DATA-02 common/backup/migration/recovery procedures, integration DatabaseSafety/AppServiceProvider, installed Laravel connection/migration APIs and existing environment/runner policy from the preceding source review. No repeated lifecycle analysis/tests.

## 2. Gate 1 — Writer exclusion

**Classification: Execution-time verification required.** A targeted operator-maintenance procedure is source-ready; no live writer inventory or exclusivity has been established. No service was inspected live, stopped or restarted.

Smallest procedure uses the existing operators/processes, not a new service or lock framework:

1. Assign one integration maintenance owner and record the approved window. Obtain confirmation from every known user/operator that direct database clients and integration workflows will remain closed. Record which operator controls each writer and its restart method before stopping it.
2. Identify existing integration Laravel server/PHP request processes and alternate dashboard/mobile entry points. Record exact PID/start identity and command purpose privately; stop only owner-approved matching processes during later authorization. Do not stop the database server or unrelated PHP applications.
3. Inventory queue workers, scheduled artisan commands, Windows Task Scheduler launchers, manual CLI/import/seed scripts and IDE/database consoles. Pause the **launchers as well as running workers** so they cannot respawn. `routes/console.php` contains only inspire and queue.php defaults to sync, but neither proves no external scheduled/queue process exists. The server launcher only controls one HTTP path.
4. Close/disconnect other database clients capable of target writes; ensure direct SQL operators will not reconnect. Disconnect mobile/dashboard sessions from available integration endpoints. Mobile requests are excluded by stopping every serving entry, not merely keeping a device idle. `artisan down` is insufficient for CLI, queues, direct SQL or maintenance-bypass routes.
5. Later, on the approved verified server, inspect sessions and active transactions with adequate privileges. Account for all relevant sessions, including idle sessions with transactions and sessions whose default database differs but can use qualified target names. Require no unresolved target-capable writer except the named maintenance connections. Do not kill unknown sessions. Privilege-limited visibility or unknown clients means STOP, not an assumption of isolation.
6. Maintain operator control and disabled launchers through baseline, dump, pre-apply comparison, migration and post-checks. Check sessions/transactions at each boundary; unexpected activity invalidates the window and stops progress. Keep fresh baseline and original fingerprints unchanged before apply. An advisory lock may coordinate this maintenance owner only; it does not block uncooperative writers.
7. Resume only recorded processes/launchers using their existing restart procedures after successful post-checks and explicit owner release. Failure keeps maintenance in place pending a decision; no automatic restart/repair.

This is operational exclusion, conditional on complete writer control. It is not a universal database-enforced fence. If another operator/client cannot be controlled, the gate is **Blocked at execution**, and recommendation B does not permit apply. Do not introduce account/grant changes, global read_only, broad table locks, firewall changes or a new infrastructure component to hide that limitation. No speculative exact PID stop command is documented.

## 3. Gate 2 — Actual migration PDO identity

**Classification: Blocked in the existing direct CLI path.** Smallest proposed correction: one local-only fixed-purpose integration CLI wrapper, separately authorized for preparation/review. No guard or migration edits.

Source evidence (Backend-relative):

- `app/Support/DatabaseSafety.php::assertSafeIntegrationEnvironment/assertIntegrationConnectionConfigurationAllowed` validates effective config and fixed integration target.
- `app/Providers/AppServiceProvider.php` integration ConnectionEstablished/beforeExecuting verification checks actual SELECT DATABASE(), caches by PDO identity and clears on disconnect. It does not compare six approved server fields.
- `app/Console/Commands/YamakEnvCheckCommand.php::actualDatabase` opens a separate PDO and checks database only; unrelated preflight cannot certify the migration PDO.
- Installed `vendor/laravel/framework/src/Illuminate/Database/Connection.php:780`, run(), calls beforeExecuting before reconnectIfMissingConnection. At `:994`, tryAgainIfCausedByLostConnection calls reconnect then runQueryCallback directly. **A beforeExecuting callback alone cannot prevent a retry on a replacement unverified PDO.**
- Installed Connection::setReconnector is public (`:1355`); DatabaseManager normally installs a reconnector which can replace PDO. Application::beforeBootstrapping (`:368`) and manager ConnectionEstablished events supply early process-local attachment points, but no existing receipt wrapper uses them.

Required wrapper contract, not implemented code:

1. CLI-only fixed canonical checkout, environment integration, connection mysql, exact database yamak_integration_test and exact receipt-file realpath/hash. No arbitrary database/file/SQL/path parameters. Preserve current dirty work. No provider/model delivery operations, seed, fallback or migration discovery outside the single path.
2. Check inherited/cache/base-path conflicts before bootstrap. Load effective configuration and validate through existing integration safety policy. Read the existing approved six-field baseline via approvedServer(), which does not itself connect or require changing the disposable lock policy. Never call testing verifyDatabase/acquire as an integration bypass.
3. Install admission hooks **before any application provider may open a connection**. The implementation must demonstrate this ordering, fail on unexpected already-resolved connections, and attach to every connection the operation will use. Normal application safety hooks remain active. A late listener attached after full boot is insufficient.
4. On the actual migration connection obtain its actual PDO and directly query DATABASE()/hostname/port/server_id/datadir/version/version_comment. Compare database exactly and every field to approved baseline before ledger/schema/data reads or writes. Corroborate unique local listener/PID/approved executable using existing DATA-02/ServerIdentityCandidate pattern. No baseline enrollment or credentials in output.
5. Pin that PDO object and connection. Use process-local setReconnector to throw on **any** reconnect attempt; beforeExecuting also asserts effective config and the identical pinned PDO. Direct raw identity query must avoid callback recursion. Reject extra connections/config changes; perform post-boot rechecks before dispatch. A lost connection aborts, never silently retries. Actual query loss may leave an unknown result; no auto-retry.
6. Dispatch the installed normal migrator for **only** the absolute candidate file on mysql; preserve framework ledger logging. No manual ledger edits or Schema/DB facade substitutions that change application semantics. Reconfirm exact hash immediately before dispatch. Inspect all ledger/path preconditions and stop on drift; do not use missing-ledger installation/schema-load fallback.
7. Reuse the same pinned connection for post-checks while available. New audit/backup connections have their own fixed-target identity checks; they do not replace proof of migration PDO identity. On failure preserve evidence and maintenance; never retry or restore automatically.

This is a narrow local execution adapter, not a new runtime guard or general migration framework. Its early-hook ordering, reconnect refusal and fixed path need independent offline review/negative checks before any connection. It is a **proposed correction**, not an existing verified guarantee. If implementation cannot meet this contract without broader changes, stop and reclassify rather than expanding scope.

## 4. Gate 3 — Fresh target-only backup and audit

**Classification: Source-ready procedure; execution-time verification required.** Exact operational steps are defined below and in runbook sections 5–9. No fresh backup/audit executable is claimed to exist; assembling that local execution adapter remains part of the additional preparation task.

1. In the existing restricted DATA-02_LOCAL package, choose a new unique B7 run directory with create-new semantics; refuse reuse/overwrite. Verify its complete ACL permits only existing approved owner/execution account/SYSTEM, no broad inherited ACEs or junction/redirect. All SQL/credentials/private evidence remain there, outside Git. Do not alter old artifacts.
2. Load integration credentials privately using existing Dotenv/config validation principles; create a restricted temporary defaults-extra-file with fixed TCP endpoint and correct client-option quoting. No password in command arguments, output or report. Do not execute old backup.php: it has historical count assumptions and connections to other databases. Do not execute old migrate.php or dataset prepare/replay.
3. After Gate 1 and identity verification, use **target-only** audit connections to enumerate existing base tables, views/objects, columns, keys, indexes, FKs, original ledger, physical row counts and all original rows. Require supported InnoDB/backup object assumptions. Capture exact historical eligible pair set E using the existing runbook query, including soft-deleted parents/users. Counts remain measured at execution; no copied DATA-03 numbers.
4. Deterministic audit: identical PDO fetch settings, charset/timezone and column order; serialize every complete row with explicit NULL/types or stable existing serialize convention; hash each row; retain verified unique-key mapping or full sorted multiset of row hashes with duplicate multiplicities; hash that stream and retain COUNT(*). Store schema separately. Existing DATA-02 no-ID hash map must not collapse duplicate rows. No GROUP_CONCAT, sampling or unordered stream hash. Include sensitive token/password fields in private preservation computation without publishing values.
5. Use approved mysqldump binary and exact target-only invocation below, under maintained writer exclusion. Validate zero exit, expected diagnostics/footer, all current table definitions/object coverage and per-table row counts. Reject destructive/database-selection/unrelated-target statements. Compare complete original schema/data fingerprints before/after dump and immediately before migration.
6. Encrypt exact dump bytes with accepted Windows DPAPI LocalMachine pattern; retain plaintext SHA256/length, ciphertext SHA256/length, baseline manifest and sanitized tool exit in restricted evidence. Read ciphertext back, decrypt to memory and compare plaintext digest/length. Delete only current-run plaintext/client-options temporaries after verified encryption and on controlled failure paths; retain no plaintext in logs.
7. Recompute complete current-run original snapshots after migration. Expected deltas only: receipt table/keys/FKs, one normal ledger row, receipts exactly E with read_at NULL. Preserve all original rows, flags/timestamps/soft-delete history and unrelated schema. Compare all original ledger rows separately, allowing only expected allocator advancement. No broadcast or extra receipts. Runbook contains the exact read-only pre/post SQL; no mutation endpoint, cascade test or duplicate insert against permanent data.
8. If failure or inconclusive backup/identity/preservation occurs, stop; preserve then-current state/evidence, maintain writer exclusion and request separately authorized recovery. No down(), auto-retry, ledger edit, table removal, restore/overwrite or database recreation. Old recovery.md describes principles but its old counts/dump are not the new baseline.

Proposed dump command, **not executed**; paths are mandatory private operator inputs in the new run directory, not undefined defaults:

```powershell
& 'C:\xampp_new\mysql\bin\mysqldump.exe' "--defaults-extra-file=$clientOptions" --single-transaction --skip-lock-tables --skip-add-locks --skip-disable-keys --skip-add-drop-table --skip-extended-insert --hex-blob --routines --events --triggers --no-tablespaces --default-character-set=utf8mb4 "--result-file=$plainDump" yamak_integration_test 2> $dumpError
if ($LASTEXITCODE -ne 0) { throw 'Backup failed; stop before migration' }
```

Defaults-extra-file first; result-file avoids shell SQL encoding changes. The dump subprocess has fixed credentials/endpoint/target and approved binary; listener/server stability and current baseline comparisons remain mandatory. Current-run integrity checks are evidence of backup contents/encryption, **not a restoration rehearsal**. Same-host DPAPI keys and ACL access remain necessary; no off-host disaster-recovery claim. No new recovery/test database proposed.

## 5. Gate 4 — Full migration hash provenance

**Classification: Blocked for independent historical identity certification.**

Current SHA256 calculated now:

`C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A`

Historical report says source unchanged and prints `C9C1DEF9...`; matching that prefix is corroboration, not a complete historical digest comparison. A current hash repeated in E/D.5 documentation is current evidence, not a second independent historical source.

Bounded local historical search performed:

| Evidence location | Result |
|---|---|
| Accepted B7 populated rerun and earlier reports, workspace B7/hash/migration artifacts | Abbreviated digest only; no independent full accepted-run hash located. DATA-02 migration-result concerns the earlier car migration, not this candidate. |
| Canonical Backend git log, all refs, exact candidate path | No history returned; candidate remains untracked, so HEAD is not an archive of it. |
| Exact lifecycle test temporary root `C:/Users/AAlYassin/AppData/Local/Temp/opencode/b7-populated-migration-lifecycle` | Absent. Test preparePreMigrationMigrationPath explicitly skips the target when copying other migrations; its earlier-copy hashes cannot certify the target. |
| Workspace OpenCodeTemp | Absent. No current workspace B7 evidence directory/archive located by targeted filename search. |
| Codex session files dated 2026-12-15 | Four files; metadata identifies unrelated InventorySystem work. No matching B7/hash evidence found. |
| OpenCode text tool-output/log directories and desktop text logs | No target hash/lifecycle evidence match found. Snapshot config worktrees identify Yamak mobile/Expo, not canonical Backend; no matching Backend archive established. |
| Other app history stores | A local OpenCode SQLite history store exists but was not opened/queried under this task's no-database-access boundary. This is an unsearched evidence source, not proof that no historical record exists anywhere. No exhaustive machine scan or source reconstruction performed. |

No full historical file/digest was invented or reconstructed. If an owner-provided accepted-run full hash/archive is recovered, compare **all 64 digits** and preserve its provenance/time/path separately. A trustworthy exact match can close this gate without rerunning tests.

If unavailable, smallest separately authorized focused revalidation: capture the complete current migration hash plus a restricted byte-for-byte source copy, run only the existing populated lifecycle test once through the unchanged guarded **disposable** environment, capture the same full hash after and accepted output, require equality. This creates a **new current-source validation receipt**, not historical proof of the old run. No unrelated focused suite/environment acceptance rerun, no integration access, no test/guard edits. No execution in E.1; the exception to avoiding successful-test repetition requires that separate explicit authorization. Preserve existing 77/733 accepted aggregate unchanged and label any later run separately.

## 6. Four-gate matrix and recommendation

| Gate | Classification now | What is resolved | What remains |
|---|---|---|---|
| 1 Writer exclusion | **Execution-time verification required** | Small operator-controlled procedure covering every writer/launcher and full maintenance interval | Actual inventory, operator control, session/transaction visibility and ongoing exclusion not verified; unknown writer blocks apply |
| 2 Actual migration PDO | **Blocked** | Exact reconnect/retry gap identified; small local fixed-purpose wrapper contract uses existing APIs | Separately authorize preparation/offline review of early admission, pinned PDO, reconnect refusal and exact-path migrator dispatch |
| 3 Backup/audit | **Source-ready** (runtime checks still required) | Target-only dump, restricted storage/DPAPI, complete snapshots, E and comparison/recovery procedures | Local execution adapter preparation, live ACL/identity/inventory/backup integrity/results; no restore certification |
| 4 Historical full hash | **Blocked** | Current full hash pinned and bounded historical search recorded | Recover trustworthy accepted-run full source evidence, or separately authorize one current-source focused lifecycle revalidation |

**Overall B — A small additional correction or verification task is required.** Not A: two gates are blocked. Not a declaration that future execution will pass: if operator writer exclusion or pinned-PDO contract cannot be established, execution remains blocked (C at that time). Migration HOLD remains in force.

Smallest next task, separately authorized: **B7.3-E.2 — prepare/review a local-only fixed-target execution adapter** for Gate 2 and the defined backup/audit procedure, without application/guard/migration changes or database access. Keep it fixed-purpose, reuse accepted primitives, avoid a framework. Resolve provenance via an owner-supplied artifact if possible; otherwise request the one focused disposable revalidation separately. Do not begin either task automatically. No indefinite infrastructure design chain is proposed.

## 7. Exact proposed execution order — later authorization only

1. Complete E.2/offline review and provenance resolution before an apply authorization request. No callable wrapper/flags are invented here; final reviewed adapter command must replace the current direct CLI as the safety entry point.
2. Reverify canonical repositories/current full hash and capture approved run scope; obtain explicit permission for target reads, exact service maintenance, fresh backup, single apply and post-checks.
3. Establish and verify Gate 1; keep database server up and writers excluded. Any unknown writer stops the sequence.
4. Through the reviewed target-only adapter, validate effective config/cache and actual PDO/listener/server identity; capture existing ledger/table preconditions, complete original baseline and E.
5. Create/verify fresh encrypted backup using section 4; compare pre-apply snapshots again. No side database access or old-script rerun.
6. Adapter executes the normal migrator in its **same guarded PHP process/pinned PDO**, with exactly these arguments:

```text
migrate
--env=integration
--database=mysql
--path=D:/AALYASSIN/Projects/work/YamakProject/yamak-backend/database/migrations/2026_12_13_000001_create_user_notification_reads_table.php
--realpath
--no-interaction
```

The direct `php artisan migrate ...` command in the original runbook remains only the exact inner operation; launching it as a new unguarded subprocess would lose the wrapper's PDO proof. No additional path/seed/force/graceful/manual ledger operation. Do not implement/execute the adapter during E.1.

7. Verify ledger exactly once, receipt schema/keys/FKs, pairs exactly E/all historical timestamps NULL, zero broadcasts/orphans/duplicates and complete original data/schema unchanged. Record only measured results. Failure means preserve state/evidence, no retry/rollback/repair.
8. Delete only run-owned plaintext/client temporaries, retain encrypted evidence and owner-authorize recorded writer resumption. Database restore/overwrite and mutation endpoints remain separate.

## 8. Documentation, preservation and validation

Created this report. Appended authoritative E.1 checkpoint to runbook and four canonical documents: B7_BACKEND_TEST_PLAN.md, B7_NOTIFICATIONS_PROJECT_PLAN.md, ../../../YamakExpoNew/docs/PROJECT_CONTEXT.md and YamakExpoNew/docs/rebuild/REBUILD-PLAN.md. Earlier HOLD/provenance decisions preserved as history, updated by this report's matrix.

Prior owner-accepted concurrency deferral, CON-01..04 Blocked/Not Run, unchanged guard/runner, **77 successful tests / 733 assertions across separate executions**, populated lifecycle, authoritative **25** pre-target-copy correction and B7.4 source acceptance all retained. No successful tests repeated; no counts invented. Historical reports/source preserved.

Validation: repository receipt, targeted source and local historical-file inspection, current hash, document readback and byte-prefix/protected-file/whitespace checks. **Not Run:** database/backup/migration/PHPUnit/service operations/runtime. No database opened, backup made, service stopped, guard/application/test/dependency/environment/Expo/B7.5 implementation or Git staging/commit/push.

Notion https://app.notion.com/p/43b504cf860e81959ec9d37a189998e8 is ChatGPT-managed; no update made here. **STOP. Migration execution remains HOLD.**
