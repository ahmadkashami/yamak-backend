# B7.3-E — Integration Receipt Migration Runbook

Phase 1 — Migration Readiness. Date: 2026-12-19.

**Source review/documentation complete. Execution readiness: HOLD.** All database, backup and migration commands below are proposed, not executed or authorized by Phase 1.

## 1. Accepted decisions and repository verification

Owner accepted B7.3-D.5.1 completion and **Recommendation B — Defer**. CON-01 through CON-04 remain **Blocked / Not Run**. No concurrency infrastructure; preserve guard and runner. Accepted results: 76 focused tests / 583 assertions plus 1 populated migration lifecycle test / 150 assertions = **77 successful tests / 733 assertions across separate executions**. Populated disposable lifecycle and B7.4 Expo source implementation are accepted. Earlier runtime, visual and push limitations remain.

| Repository | Verified canonical root | Origin | Branch | HEAD |
|---|---|---|---|---|
| Backend | `D:/AALYASSIN/Projects/work/YamakProject/yamak-backend` | `https://github.com/ahmadkashami/yamak-backend.git` | main | `24285241a3909f5134cb073cc723f75ad9def9a0` |
| Expo | `D:/AALYASSIN/Projects/work/YamakProject/YamakExpoNew` | `https://github.com/ahmadkashami/YamakExpo.git` | main | `1466a008eae5db24420e9e91b97cb277fc7cdd80` |

All values match. Git used command-local safe.directory exceptions only. All existing B7/B6/DATA/Expo changes preserved. No Git mutations. Existing approved context/plans reused.

Target exclusively **127.0.0.1:3306/yamak_integration_test**, on the existing approved server. Configure Once — Populate Once — Reuse Everywhere. No recreation, reset, repopulation, new database or repeat environment acceptance. No source/disposable/production connection belongs in this operation.

## 2. Candidate identity and supported mechanism

Candidate: `yamak-backend/database/migrations/2026_12_13_000001_create_user_notification_reads_table.php`.

Current full SHA256, verified from local bytes:

`C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A`

The accepted D.6.1 report records `C9C1DEF9...` and reports migration source unchanged through the successful lifecycle. Current prefix matches; source implements the accepted schema/backfill. **The reviewed report retains only an abbreviated historical digest, so full historical byte-for-byte identity cannot independently be certified from it.** Recover the retained full execution-time digest/archive before claiming exact identity. Do not fabricate it, alter the migration or repeat accepted tests. Pin the current full digest for future execution checks. Authoritative pre-target migration-copy count remains **25**, not historical narrative 22; this is not a live integration ledger count.

Installed Laravel supports the exact-file operation: `Console/Migrations/BaseCommand::getMigrationPaths` returns supplied paths; `Migrations/Migrator::getMigrationFiles` accepts a `.php` path directly; `runUp` logs only after up() succeeds. `MigrateCommand::prepareDatabase` can install a missing ledger/load schema, so precheck the existing populated database/ledger before invoking it.

Existing integration DatabaseSafety/AppServiceProvider guard effective configuration and actual SELECT DATABASE() on application PDOs. They **do not** compare the six-field approved server identity on the migration connection. `YamakEnvCheckCommand::actualDatabase` uses its own raw PDO and only SELECT DATABASE(). Its PASS alone is insufficient. SafeDatabaseManager/canonical PHPUnit flock are testing controls; never redirect the disposable runner to integration.

`DATA-02_LOCAL/migrate.php` is hard-coded to the old car-column migration, old snapshots and manual ledger insertion. It is not this migration's supported execution path; do not run it. This receipt migration also uses DB facade backfill, unlike that script's Schema-only binding. Existing `backup.php` refuses existing evidence, assumes 24 requests and connects to source/disposable: **do not rerun it**. Reuse its backup principles, not stale execution assumptions.

## 3. Mandatory execution gates

1. Obtain separate explicit authorization for target-only reads, maintenance, fresh backup, exact migration and post-checks. Phase 1 authorizes none of these operations.
2. Reverify repository state, pinned migration bytes and historical identity evidence. Existing approved server baseline must remain unchanged; no re-enrollment.
3. Establish an owner-approved maintenance window preventing **all** integration writers from backup baseline through post-verification: HTTP, dashboard/mobile, CLI, queues, scheduler and direct SQL. Identify actual owned processes before stopping anything. No exact stop/start command is available from reviewed source because current writer ownership/control is not established. Do not kill unknown processes/sessions. `artisan down` alone does not stop other write paths.
4. Verify effective integration/mysql config, exact host/port/database, APP_BASE_PATH, empty URL/socket and absence of routing/endpoint overrides. Reject canonical or overridden config cache and conflicting inherited environment values. Do not clear cache automatically or print credentials. Confirm effective non-delivery settings for the approved maintenance context.
5. Corroborate the existing unique IPv4 listener/PID/approved mysqld executable using the DATA-02 listener/ServerIdentityCandidate validation pattern. On **each actual PDO**, compare database plus all six approved server fields before other queries. Reconnect invalidates verification. Candidate collection/testing launcher targets disposable and must not be used here.
6. Require existing populated ledger, target migration absent, receipt object absent. Compare the full local migration filename inventory to the ledger: duplicate, unknown or unexpected pending migrations require review. Save original ledger/schema/data and exact eligible pair set E before backup. Never invent counts from old DATA-03 evidence.
7. Writer exclusion must persist across snapshot, backup, apply and verification. Advisory GET_LOCK excludes only cooperating callers; an idle processlist or matching before/after hashes is drift evidence, not write prevention. If operational exclusion cannot be established, HOLD.
8. Create/verify a **fresh** complete restricted backup, then compare current-run schema/data snapshots again immediately before apply.
9. Require a reviewed execution procedure binding six-field approved server/listener verification to the **actual migration PDO**, including reconnects. A separate CLI preflight cannot certify a later PDO. No reviewed all-in-one integration launcher supplies this gate currently. This is an execution blocker, not permission to change guards or bypass them.
10. Apply the single file once; capture exit/output; verify all checks below before owner-authorized writer resumption. No mutation endpoint acceptance against permanent data.

No PHP transaction, cache migration lock, --single-transaction backup or arbitrary delay substitutes for writer exclusion. DDL may implicitly commit.

## 4. Exact proposed commands — NOT EXECUTED

Run only after authorization and applicable gates. These commands do not implement the missing maintenance/actual-migration-PDO identity controls.

```powershell
Set-Location -LiteralPath 'D:\AALYASSIN\Projects\work\YamakProject\yamak-backend'
Get-FileHash -LiteralPath 'database\migrations\2026_12_13_000001_create_user_notification_reads_table.php' -Algorithm SHA256
& 'C:\xampp_new\php\php.exe' artisan yamak:env-check --mode=integration --env=integration
if ($LASTEXITCODE -ne 0) { throw 'Configuration gate failed; stop' }
```

Expected sanitized config: integration/mysql/127.0.0.1/3306/yamak_integration_test, no cache. This is not actual server identity proof. Even this preflight is deferred because application bootstrap may resolve a connection.

After all live and operational gates pass, the exact single proposed migration command is:

```powershell
& 'C:\xampp_new\php\php.exe' artisan migrate --env=integration --database=mysql --path='D:/AALYASSIN/Projects/work/YamakProject/yamak-backend/database/migrations/2026_12_13_000001_create_user_notification_reads_table.php' --realpath --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Migration failed; preserve evidence and stop without retry' }
```

No bare migrate, directory/additional path, seed, force, graceful, manual up()/ledger edit, rollback/reset/fresh/wipe. --pretend is not used as a no-write guarantee because framework preparation may still act. A zero exit or “nothing to migrate” is insufficient without actual state checks.

## 5. Read-only identity and pre-migration queries — NOT EXECUTED

Use an authorized identity-verified target-only audit connection. Restrict raw results/IDs to private evidence; report counts/hashes only. Audit sessions may use existing session read-only policy; the migration's writable PDO must be verified separately.

```sql
SELECT DATABASE() AS actual_database, @@hostname AS hostname, @@port AS port,
       @@server_id AS server_id, @@datadir AS datadir,
       @@version AS version, @@version_comment AS version_comment;
-- Compare every field to existing approved baseline; database must be integration.
SELECT SCHEMA_NAME FROM information_schema.SCHEMATA
WHERE SCHEMA_NAME = 'yamak_integration_test';
SELECT TABLE_NAME, TABLE_TYPE, ENGINE FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'yamak_integration_test' ORDER BY TABLE_NAME;
-- Require existing migrations BASE TABLE before these queries.
SELECT COUNT(*) AS migration_rows FROM migrations;
SELECT id, migration, batch FROM migrations ORDER BY id;
SELECT migration, COUNT(*) AS copies FROM migrations
GROUP BY migration HAVING COUNT(*) <> 1;
SELECT COUNT(*) AS target_ledger_rows FROM migrations
WHERE migration = '2026_12_13_000001_create_user_notification_reads_table';
SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'yamak_integration_test' AND TABLE_NAME = 'user_notification_reads';

SELECT COUNT(*) AS users,
       COALESCE(SUM(deleted_at IS NOT NULL),0) AS deleted_users FROM app_users;
SELECT COUNT(*) AS notifications,
       COALESCE(SUM(is_read = 1),0) AS legacy_read_flags,
       COALESCE(SUM(type = 'all'),0) AS broadcasts,
       COALESCE(SUM(deleted_at IS NOT NULL),0) AS deleted_notifications
FROM user_notifications;
SELECT COUNT(*) AS owner_orphans FROM user_notifications n
LEFT JOIN app_users u ON u.id = n.app_user_id
WHERE n.app_user_id IS NOT NULL AND u.id IS NULL;

-- E includes soft-deleted notifications and users, matching migration Query Builder.
SELECT n.id AS user_notification_id, n.app_user_id
FROM user_notifications n JOIN app_users u ON u.id = n.app_user_id
WHERE n.is_read = 1 AND (n.type IS NULL OR n.type <> 'all')
ORDER BY n.app_user_id, n.id;
SELECT COUNT(*) AS expected_historical_receipts
FROM user_notifications n JOIN app_users u ON u.id = n.app_user_id
WHERE n.is_read = 1 AND (n.type IS NULL OR n.type <> 'all');
SELECT COUNT(*) AS eligible_deleted_history
FROM user_notifications n JOIN app_users u ON u.id = n.app_user_id
WHERE n.is_read = 1 AND (n.type IS NULL OR n.type <> 'all')
  AND (n.deleted_at IS NOT NULL OR u.deleted_at IS NOT NULL);
SELECT ID, DB, COMMAND, TIME FROM information_schema.PROCESSLIST
WHERE DB = 'yamak_integration_test' ORDER BY ID;
```

Processlist is diagnostic only: limited privileges or another default DB can hide relevant fully qualified target writes. Do not publish INFO/query text. Require operational writer control and visibility into relevant active transactions.

Precondition matrix: ledger target 0/table absent permits further gates; ledger 1/correct table means already applied, assess read-only instead of rerun; table present/ledger absent, ledger present/table absent, duplicates or other mismatch mean STOP. Zero |E| is valid if measured; do not create fixtures. Historical account counts are not current expected counts.

## 6. Complete preservation snapshots and fingerprints

Enumerate every existing base table/schema object in the target. Require supported InnoDB backup assumptions; stop on unexpected engines/objects. Capture raw SHOW CREATE TABLE privately for every verified table, all columns/keys/FKs/indexes and executable-object definitions if present. Review unexpected triggers/events/routines before proceeding, never disable them to pass.

```sql
SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE,
       IS_NULLABLE, COLUMN_DEFAULT, EXTRA, CHARACTER_SET_NAME, COLLATION_NAME
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'yamak_integration_test'
ORDER BY TABLE_NAME, ORDINAL_POSITION;
SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME,
       REFERENCED_COLUMN_NAME, ORDINAL_POSITION
FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = 'yamak_integration_test'
ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION;
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART
FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = 'yamak_integration_test'
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
SELECT TRIGGER_NAME FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA = 'yamak_integration_test';
SELECT EVENT_NAME, STATUS FROM information_schema.EVENTS
WHERE EVENT_SCHEMA = 'yamak_integration_test';
SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.ROUTINES
WHERE ROUTINE_SCHEMA = 'yamak_integration_test';
```

Read **every column of every physical row**, with no model/global scopes. For the later reviewed audit procedure, use identical fetch types, ordinal column order, charset/timezone and deterministic serialization before/after. Hash complete rows with explicit NULL/type/length representation (or identical PHP serialize/fetch settings). Retain unique-key-to-row-hash maps where a verified unique key exists; otherwise retain a sorted **multiset** of row hashes including duplicate multiplicities. Hash the complete ordered stream and record COUNT(*). No GROUP_CONCAT truncation, sampled rows, sum/XOR or visible-only snapshots.

Exact core snapshot reads, consumed privately by the reviewed fingerprint procedure rather than printed to logs:

```sql
SELECT * FROM app_users ORDER BY id;
SELECT * FROM user_notifications ORDER BY id;
SELECT * FROM migrations ORDER BY id;
-- Repeat SELECT * for each metadata-verified original table; use its verified
-- unique key ordering, or sort the serialized complete-row multiset client-side.
```

This covers every original user/notification field including is_read, timestamps, deleted_at and ownership without exposing private content. Snapshot all other tables too: histories, pivots, tokens, OTP, idempotency and existing ledger rows. Keep full per-row evidence restricted; report aggregate comparisons. DATA-02 common.php::snapshot is a useful pattern, but its no-ID hash map can collapse identical duplicate rows and is not automatically a complete multiset proof. Do not invoke its multi-database scripts. No new audit program has been implemented here; absence of a reviewed complete target-only audit invocation is a readiness gap.

## 7. Fresh secure backup and integrity verification

Reuse the accepted local mysqldump/DPAPI/ACL principles in a **new run-specific subdirectory** of restricted DATA-02_LOCAL, outside Git. Stop if the directory/artifacts already exist. Verify restricted ACLs for approved owner/execution account/SYSTEM before writing SQL/credentials; do not overwrite old backup/evidence. Old pre-dataset dump is not a current backup.

Proposed exact dump invocation, only after authorization/maintenance/identity checks:

```powershell
# Reviewed operator procedure assigns NEW restricted paths; undefined paths mean STOP.
# $clientOptions is a temporary MySQL defaults file, never a command-line password.
& 'C:\xampp_new\mysql\bin\mysqldump.exe' "--defaults-extra-file=$clientOptions" --single-transaction --skip-lock-tables --skip-add-locks --skip-disable-keys --skip-add-drop-table --skip-extended-insert --hex-blob --routines --events --triggers --no-tablespaces --default-character-set=utf8mb4 "--result-file=$plainDump" yamak_integration_test 2> $dumpError
if ($LASTEXITCODE -ne 0) { throw 'Backup failed; stop before migration' }
```

Defaults-extra-file must be first; fix host/port/protocol TCP there and obtain credentials privately from approved integration config with correct option-file quoting. Exact run-directory/ACL/credential-file creation remains part of the separately reviewed operator procedure, not a claimed existing wrapper. --result-file avoids shell SQL encoding changes. Stop on unexpected stderr or missing completion footer.

Validate approved dump binary/listener/server identity before/after; compare complete target snapshots before/after under writer exclusion. Verify every expected table definition and per-table INSERT count against current measured data, with view/other-object coverage if present. Dump must contain no DROP/DELETE/TRUNCATE or database creation/selection directives; unexpected unhandled syntax/object coverage means STOP.

Hash exact plaintext bytes; encrypt with existing Windows ProtectedData.Protect(bytes,null,LocalMachine) pattern, hash ciphertext, read back/decrypt to memory and compare plaintext SHA256/length. Retain current schema/count/hash manifest privately. Only after successful verification remove current-run plaintext/client credential temporaries; restrict all artifacts throughout failures too. No backup/decrypt action occurred in Phase 1.

DPAPI requires the same Windows installation/machine keys and ACL access. Same-host backup is not off-host recovery. **Restore rehearsal Not Run; recoverability is not certified.** Do not create a rehearsal database or rerun old DATA-02 backup scripts.

## 8. Post-migration read-only queries — NOT EXECUTED

Reverify each connection identity, keep maintenance, confirm receipt table exists before referencing it, and compare to the same current-run baseline.

```sql
SELECT id, migration, batch FROM migrations
WHERE migration = '2026_12_13_000001_create_user_notification_reads_table';
SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'yamak_integration_test' AND TABLE_NAME = 'user_notification_reads';
SELECT ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'yamak_integration_test' AND TABLE_NAME = 'user_notification_reads'
ORDER BY ORDINAL_POSITION;
SHOW CREATE TABLE user_notification_reads;
SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'yamak_integration_test' AND TABLE_NAME = 'user_notification_reads'
ORDER BY INDEX_NAME, SEQ_IN_INDEX;
SELECT k.CONSTRAINT_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME,
       k.REFERENCED_COLUMN_NAME, r.UPDATE_RULE, r.DELETE_RULE
FROM information_schema.KEY_COLUMN_USAGE k
JOIN information_schema.REFERENTIAL_CONSTRAINTS r
  ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.TABLE_NAME = k.TABLE_NAME
 AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
WHERE k.TABLE_SCHEMA = 'yamak_integration_test' AND k.TABLE_NAME = 'user_notification_reads'
ORDER BY k.CONSTRAINT_NAME, k.ORDINAL_POSITION;
SELECT COUNT(*) AS receipts,
       COALESCE(SUM(read_at IS NOT NULL),0) AS invented_read_times
FROM user_notification_reads;
SELECT app_user_id, user_notification_id, COUNT(*) AS copies
FROM user_notification_reads GROUP BY app_user_id, user_notification_id
HAVING COUNT(*) <> 1;
SELECT COUNT(*) AS missing_eligible_receipts
FROM user_notifications n JOIN app_users u ON u.id = n.app_user_id
LEFT JOIN user_notification_reads r
  ON r.app_user_id = n.app_user_id AND r.user_notification_id = n.id
WHERE n.is_read = 1 AND (n.type IS NULL OR n.type <> 'all') AND r.id IS NULL;
SELECT COUNT(*) AS unexpected_receipts
FROM user_notification_reads r
LEFT JOIN user_notifications n ON n.id = r.user_notification_id
LEFT JOIN app_users u ON u.id = r.app_user_id
WHERE n.id IS NULL OR u.id IS NULL OR n.app_user_id IS NULL
   OR n.app_user_id <> r.app_user_id OR n.is_read IS NULL OR n.is_read <> 1
   OR n.type = 'all';
SELECT COUNT(*) AS broadcast_receipts FROM user_notification_reads r
JOIN user_notifications n ON n.id = r.user_notification_id WHERE n.type = 'all';
SELECT COUNT(*) AS orphan_receipts FROM user_notification_reads r
LEFT JOIN user_notifications n ON n.id = r.user_notification_id
LEFT JOIN app_users u ON u.id = r.app_user_id WHERE n.id IS NULL OR u.id IS NULL;
```

Require exactly one new target ledger row and unchanged original ledger rows. Expected receipt schema: exactly four columns in order: id unsigned BIGINT primary auto_increment/non-null; user_notification_id/app_user_id unsigned BIGINT/non-null; read_at nullable TIMESTAMP/default NULL. Exactly three indexes: primary(id), unique(app_user_id,user_notification_id) in that order, nonunique(user_notification_id). Two FKs to corresponding parent ids with DELETE CASCADE; compare generated names/update rules to installed grammar/accepted schema. InnoDB; no extra columns/indexes.

Expected state is symbolic until measured: receipts = pre-state |E|, exact pairs equal saved E, all read_at NULL, zero missing/unexpected/broadcast/orphan receipts and duplicate groups. Eligible deleted-history pairs must exist. No inferred broadcast recipients. Do not test unique/cascade behavior by writing permanent rows or invoking mutation endpoints.

Repeat complete original schema/data/relationship snapshots: every original row/flag/timestamp remains identical; sole new schema object is receipt table with its keys/FKs. Migrations gains one row and its allocator may advance; compare original ledger rows exactly and allow only that specific allocator difference. Receipt IDs are generated, not assumed contiguous. No new users/notifications or unrelated data/schema changes; any unexplained difference fails verification.

## 9. Failure and data-preserving recovery

CREATE TABLE precedes transactional backfill and MariaDB DDL may implicitly commit. Failure can leave table without ledger, or committed receipts without ledger if logging fails. Exit code alone cannot identify actual state. Migration down() intentionally refuses.

Stop immediately, retain maintenance and evidence, reverify actual target and inspect schema/ledger/receipt state read-only. No retry, destructive rollback, table drop/rename, receipt deletion, manual ledger edit, reset or restore. Lost commit response means unknown outcome until reconciled.

Preserve the additive table/history during investigation. Any repair needs separately authorized forward-only reconciliation of the exact observed state. Any backup recovery needs separate authorization, a backup of then-current state, same-host DPAPI/checksum verification and an FK-aware plan. Never import CREATE/INSERT dump over populated tables. Reconstruction/overwrite is outside scope; no new recovery database proposed. DATA-02_LOCAL/RECOVERY.md is historical guidance; old backup/counts are not the B7 baseline. Decryption success is not restore acceptance.

## 10. Readiness and next task

**Phase 1 complete; execution NOT READY / HOLD.** Exact-file framework mechanism exists, but no reviewed end-to-end integration procedure supplies all requested safety gates as-is. Open items:

- Full historical digest/archive for strict byte-identical migration certification.
- Owner-approved writer exclusion/resume procedure spanning backup through verification.
- Approved six-field server/listener proof bound to actual migration PDO/reconnects; env-check alone is insufficient.
- Fresh target-only backup/ACL/coverage/DPAPI procedure and complete original-data audit invocation; old DATA-02 scripts unsuitable.
- Live ledger/schema/count/backup results deferred by authorization boundary; no current counts/pass inferred. Restore remains unrehearsed.

Next: owner resolution of these bounded operational/evidence gates, then separate explicit authorization for read/backup/single-apply/post-checks. If no safe supported operator mechanism can satisfy them, report that blocker before proposing scoped tooling. No guard redesign, new environment or automatic execution.

## 11. Documentation and validation receipt

Created this runbook; appended Phase 1 status and accepted concurrency deferral to B7_BACKEND_TEST_PLAN.md, B7_NOTIFICATIONS_PROJECT_PLAN.md, ../../../YamakExpoNew/docs/PROJECT_CONTEXT.md and YamakExpoNew/docs/rebuild/REBUILD-PLAN.md. Previous reports/B6/DATA and all dirty source retained. Notion https://app.notion.com/p/43b504cf860e8118abddcdba7bea72d9 is ChatGPT-managed; no update here.

Validation: source/installed framework inspection, repository receipt, current candidate SHA256, document readback and preservation/whitespace checks. DB/backup/migration/tests/runtime **Not Run**. No environment acceptance, source/disposable/integration/production connection, application/guard/runner/dependency/Expo/B7.5 change or staging/commit/push.

**STOP. Separate authorization required before any database access, backup or integration migration.**

## B7.3-E.1 — readiness gate resolution review (2026-12-19)

- Source/documentation review complete. **Recommendation B — A small additional correction or verification task is required. Migration remains HOLD.** This checkpoint updates the preceding E Phase 1 status without deleting historical decisions.
- Gate 1 **Execution-time verification required**: defined a single-owner maintenance procedure covering all HTTP/mobile/dashboard, queue/scheduler/CLI/direct-client writers and respawn launchers for baseline through post-checks. No service stopped or live writer inventory claimed; unknown/uncontrolled writers block apply.
- Gate 2 **Blocked** in current direct CLI: Laravel lost-connection retry can reconnect and invoke runQueryCallback without repeating beforeExecuting. Proposed smallest correction is a separately reviewed local-only fixed-target wrapper installing admission before providers can connect, comparing the actual migration PDO to approved server/database identity, pinning PDO and refusing reconnects, then invoking the normal exact-file migrator in the same process. No guard/migration/application change authorized or made; a separate artisan subprocess would lose the pinned-PDO proof.
- Gate 3 **Source-ready**, with mandatory execution-time checks: exact target-only fresh dump, private ACL/DPAPI/readback integrity, complete original-row multiset fingerprints/ledger/E snapshot and post-comparison/recovery procedure documented. Local execution adapter still needs separate preparation; old DATA-02 scripts/counts are not rerun. Restore remains unrehearsed.
- Gate 4 **Blocked** for independent historical certification: current full SHA256 `C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A`; bounded local report/Git/temp/text-history searches found no independent accepted-run full hash/archive. OpenCode SQLite history was not opened under no-database boundary; search is not exhaustive. Accepted abbreviated prefix is insufficient. Recover trusted evidence or separately authorize one current-source populated lifecycle revalidation with full pre/post source hashes/archive; no test executed here and no old history reconstructed.
- Next proposed task **B7.3-E.2**: separately authorize local adapter preparation/offline review for identity and target-only backup/audit; resolve provenance artifact or focused disposable revalidation separately. No adapter command invented or implemented. Owner-approved writer exclusion and all live checks still precede any apply authorization.
- Preserved: accepted concurrency deferral/CON-01..04 Blocked/Not Run; **77 successful tests / 733 assertions across separate executions**; populated lifecycle; authoritative **25** pre-target copies; **B7.4 source acceptance**; all prior source/guard/runner/reports/dirty work. Configure Once — Populate Once — Reuse Everywhere.
- Evidence: workspace-root `B7_INTEGRATION_MIGRATION_READINESS_REPORT.md`, with exact proposed sequence and four-gate matrix; runbook pre/post queries retained. Only report/runbook/four canonical docs updated. Source/file checks only; DB/backup/migration/PHPUnit/service/runtime Not Run. No application/guard/test/Expo/B7.5 implementation, new environment/dependency or staging/commit/push. Notion https://app.notion.com/p/43b504cf860e81959ec9d37a189998e8 is ChatGPT-managed; no update. STOP.

## B7.3-E.2 — adapter implementation stopped on offline failure (2026-12-19)

- **STOPPED / INCOMPLETE — offline validation FAILED; integration migration remains HOLD.** Owner explicitly required STOP on offline failure. No correction or retry, guarded lifecycle execution, current-source archival or integration operation followed the failure; subsequent edits record the failure only.
- Local unvalidated draft outside both repositories: `B7_INTEGRATION_LOCAL/adapter.php`, `safety.php`, `inspect.ps1`, `offline.php`, `../../../YamakExpoNew/docs/decisions/new-ui/README.md`. Fixed target/path/hash, proposed operator receipt/ACL gates, actual-PDO admission/pinning, reconnect/replacement/fallback refusal and normal single-file migrator dispatch implemented in draft form. Existing migration/test/guard/runner/business logic unchanged. Do not use the adapter for integration execution.
- Static checks passed: PHP syntax for three PHP files and PowerShell parsing for inspector. First plain-PHP offline execution exited **255**, `RuntimeException: evidence-directory`: synthetic temp directory retained a Windows short-path representation while evidence file path was resolved. No fix/retry. Full offline case-count/PASSED receipt absent; later PDO/manager/reconnect scenarios were not reached. Evidence: `B7_INTEGRATION_LOCAL/evidence/offline-validation.log` and `.exit.txt`.
- Complete pre-execution/current migration SHA256: `C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A`; final preservation comparison unchanged. This is not an after-lifecycle hash. No exact source archive/new accepted current-source baseline established; missing historical provenance not recovered.
- The one existing guarded lifecycle command was **Not Run**, conditional on offline success. No new tests/assertions/lifecycle cleanup result. Prior **77 successful tests / 733 assertions across separate executions**, populated lifecycle, **25** pre-target-copy correction, B7.4 source acceptance and concurrency deferral/CON-01..04 Blocked/Not Run preserved.
- Deferred final integration sequence remains: verify target/hash/authorization; exclude all writers; fresh restricted verified target-only backup and complete original fingerprints/ledger/E; verify and pin actual migration PDO; execute exact file once; verify schema/receipt/data preservation; owner-controlled safe resume. No live exclusion, backup integrity or integration PDO pass claimed.
- Next only with renewed authorization: correct canonical path handling and resume offline validation/review before any lifecycle command. No automatic implementation continuation. Source/document preservation checks only after stop; no database/backup/migration/PHPUnit/services/dependencies/environment/Expo/B7.5 or Git publication operations.
- Evidence: `B7_INTEGRATION_MIGRATION_ADAPTER_REPORT.md`; local README explicitly marks adapter not ready. Prior reports retained; runbook/four canonical docs append this stop. Notion https://app.notion.com/p/43b504cf860e81cb9b70e22a4d3712c2 is ChatGPT-managed; no update. STOP.

## B7.3-E.2.1 — Windows path correction and authorized rerun (2026-12-19)

- Path defect corrected locally; complete offline validation **PASS: 50 checks, native PHP exit 0**; exactly one unchanged guarded disposable lifecycle revalidation **PASS: 1 test / 150 assertions, exit 0**. No retry/second guarded command. Integration migration remains **HOLD**.
- Root cause: evidence file alone was realpath-resolved while the supplied directory retained its Windows 8.3 alias; case-sensitive textual comparison rejected equivalent paths. Both identities now use strict canonical resolution, case-insensitive separator-boundary containment and canonical file hashing. Relative/unresolved/ambiguous/ADS/traversal/link-ancestor paths are refused. Gate/run/migration paths share the policy. Inspector rejects reparse ancestors before child traversal. Source edits confined to B7_INTEGRATION_LOCAL/{safety.php,adapter.php,inspect.ps1,offline.php}; README updated.
- Attempts preserved under `B7_INTEGRATION_LOCAL/evidence/E2.1`: static 01 passed; offline 01 exited 255 on fixture creation; diagnostic PowerShell -File exited 1 because scripts are disabled; static 02 passed; offline 02 exited 0. No policy bypass/change. Actual short/long alias equivalence and existing Windows junction rejection passed. Native file-symlink creation denied by host permissions; new junction fixture creation unavailable, explicitly not passed. Original E.2 failure report/log/exit 255 unchanged.
- Full before/after/archive SHA256: `C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A`. Exact archive: `B7_INTEGRATION_LOCAL/evidence/E2.1/source/2026_12_13_000001_create_user_notification_reads_table.php`; source-before.json/source-after.json record complete hashes and byte equality. New verified current-source baseline, not recovered old historical provenance.
- Guarded run confirmed actual `yamak_test_disposable`, approved six-field identity and canonical lock owner PID 3688; 25 pre-target copies; exact 8-notification/3-user preservation/fingerprint match; schema/historical NULL receipts/duplicate/cascade/forward-only refusal/endpoints passed. Temporary lifecycle directory absent; unchanged teardown completed. Composer ownership warning did not prevent runner/test success; no Git config changes or second probe. No separate post-teardown database residue audit/lock-reacquire claim.
- Historical accepted **77 tests / 733 assertions across separate executions** retained; this additional revalidation **1 / 150** recorded separately. Populated lifecycle acceptance, authoritative **25** correction, B7.4 source acceptance, concurrency deferral and CON-01..04 Blocked/Not Run unchanged. Current-source lifecycle need not be repeated.
- Remaining blocker: adapter inspector uses Windows PowerShell -File, the mechanism observed blocked by host policy; inspector runtime/integration PDO not tested. Require owner-approved supported execution before relying on it; no bypass authorized. Then real writer exclusion, fresh target-only restricted backup/complete audit, actual migration PDO identity and post-preservation gates remain mandatory. No integration/source/production access, backup, service stop or integration apply occurred.
- Final integration sequence remains: resolve supported inspector execution; verify scope/target/hash/authorization; maintain full writer exclusion; verified fresh encrypted backup plus original fingerprints/ledger/E; verify/pin actual migration PDO; exact-file migrate once; schema/receipts/original preservation checks; owner-controlled normal-operation resume. No automatic migrate/rollback/repair/restore, staging/commit/push or Expo/B7.5 work.
- Evidence: `B7_INTEGRATION_MIGRATION_ADAPTER_RERUN_REPORT.md`. Runbook/four canonical docs and local README updated; earlier report/evidence/guards/runner/migration/lifecycle test and dirty source preserved. Notion https://app.notion.com/p/43b504cf860e81319550eaa16fb18ab4 is ChatGPT-managed; no update. STOP.

## B7.3-E.3 — authorized execution blocked at inspector policy gate (2026-12-19)

- Owner conditionally authorized the exact integration receipt migration. **Status BLOCKED; zero migration attempts.** This is E.3 execution paused for owner intervention, not another analysis task. No database access occurred before the stop.
- Read-only Windows PowerShell policy inspection exited 0 in both sandbox and normal owner contexts: effective **Restricted**, all five scopes Undefined. Inspector is NotSigned and its existing -File invocation cannot run under Restricted. No policy change/bypass, administrator elevation, adapter edit or repeated successful tests.
- Exact owner action and expected outputs are in `B7_INTEGRATION_MIGRATION_EXECUTION_REPORT.md`: normal Windows PowerShell as the owner, workspace root; if workstation policy permits reviewed local scripts, owner configures CurrentUser RemoteSigned (no admin/machine-wide/Bypass change), verifies effective policy and executes inspector listener mode with exit 0. If prohibited or failing, stop for approved policy support. Sandbox policy must not be altered. Resume same E.3 by rechecking inspector in normal owner context, then remaining mandatory gates; existing migration authorization remains conditional.
- Current migration and accepted E.2.1 archive full SHA256 match `C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A`. No actual integration identity/ledger/table/receipt/row-count evidence collected; do not infer current database state. Writer exclusion, fresh backup/integrity, fingerprints, pinned actual migration PDO, single apply and post-verification all **Not Run**. No services paused; no restoration needed.
- Runbook/five other requested context documents updated; existing permanent dataset acceptance/history and prior dirty source preserved. No backup, policy/service/database mutation, source/disposable/production access, tests, seeding, migration/guard/runner/Expo/B7.5 changes or Git staging/commit/push. Prior 77/733 plus separate E.2.1 1/150 accepted evidence reused; no new test pass claimed.
- Evidence: `B7_INTEGRATION_LOCAL/evidence/E3/policy-inspection.json` and execution report. Notion https://app.notion.com/p/43b504cf860e81529cf6ee89cefa6669 is ChatGPT-managed; no update. **STOP for owner action; do not apply migration automatically.**

## B7.3-E.3 resumed — pre-dispatch stop, database unchanged (2026-12-19)

- Owner policy intervention recorded and independently verified in normal owner context: **RemoteSigned**, approved MySQL listener PID **26484**, inspector exit **0**; no agent policy change/bypass. Actual target-only audit PDOs matched `yamak_integration_test` and all six approved server fields.
- Owner explicitly confirmed all target writers held; Apache/PHP/database CLI processes were rechecked absent, MySQL remained running. No other client sessions/active transactions, configured replication channels or matching scheduled jobs; event scheduler OFF. Listener/session snapshots alone were not treated as exclusion. No unidentified/unrelated process was stopped.
- Fresh private target-only backup **PASS**: actual dump exit 0, **42 tables / 211 physical rows / 25 ledger rows**, **1 eligible historical personal receipt**, 50 existing FK checks. Complete original schema/row-multiset fingerprints matched before/after dump. Protected owner/SYSTEM ACL, DPAPI encryption plus decrypt/hash roundtrip and full schema/row coverage passed. Plaintext SQL and temporary client credentials removed. Restore rehearsal remains Not Run. Private evidence: `B7_INTEGRATION_LOCAL/runs/E3-20261219T104909Z/`.
- Preparation helper attempt 01 stopped on its own unresolved trusted-root path before DB/backup access; corrected only that helper expression, preserved exit 1 evidence; preparation attempt 02 passed. Not a migration retry. Existing adapter received only a private framework-output capture line (syntax passed); migration/lifecycle test/shared guards/runner/business logic unchanged.
- **One adapter invocation exited 1 with RuntimeException before result.json reservation/migration dispatch. No retry.** Exact pre-dispatch reason remains UNKNOWN because existing catch preserved only class. Pure receipt/private-inspector/config checks subsequently passed but do not establish the thrown reason. No migration framework output or execution reservation exists; **zero migration dispatches**.
- Independent read-only failure audit **PASS**, exit 0: all **42 tables / 211 rows**, original schema/data fingerprints and ledger exactly unchanged; target ledger count **0**, receipt table **absent**, no partial migration or new receipts, 50 FK checks valid. No rollback/ledger edit/restore/overwrite/repair or mutation endpoints.
- Current and accepted archive SHA256 still `C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A`. Prior historical 77/733 and separate E.2.1 1/150, B7.4 source acceptance, 25-copy correction and CON-01..04 deferral retained; no successful tests repeated and no source/production/disposable DB accessed.
- **Final migration status BLOCKED / not applied.** Owner asked to restore Apache/previous writers after unchanged-state verification; restoration receipt will be appended when confirmed. Do not retry adapter/migration automatically. Any further attempt needs explicit authorization and current maintenance/backup/audit evidence; old run gates are not a reusable approval.
- Existing execution report updated with all attempts and measurements; historical reports retained. Evidence: `B7_INTEGRATION_MIGRATION_EXECUTION_REPORT.md` and E3/run-local receipts. No Git staging/commit/push, seeding, new environment/dependencies or B7.5. Notion remains ChatGPT-managed; no update. STOP.

### B7.3-E.3 restoration receipt (2026-12-19)

Owner confirmed Apache restarted and normal operations restored. Independently verified approved Apache PIDs 21216/26104 listening on ports 85/443 and approved MySQL PID 26484 still running; no application endpoint acceptance claimed. Failed run closed; gates.json archived byte-identically as gates.failed.json and old gate path removed, so ended maintenance evidence cannot be accidentally reused. Encrypted backup retained; plaintext/client temporaries absent. Final status remains **BLOCKED before migration dispatch; target ledger 0/table absent, original data/schema verified unchanged before writer release**. No adapter/migration retry. Future attempt requires explicit authorization and fresh maintenance/backup/audit; no new task created.

## B7.3-E.3.1 — pre-dispatch diagnosis and safe diagnostics (2026-12-19)

- **Historical failing predicate remains UNKNOWN**: original handler recorded only RuntimeException class and discarded gate/stage; absent reservation/framework output bounds the stop before dispatch but does not identify a predicate. Original E.3 execution report, archived failed receipt, encrypted backup and prior evidence preserved. No invented PDO/config/baseline cause; no DB/live replay.
- Local correction in B7_INTEGRATION_LOCAL: safety.php adds trusted gate IDs/expected conditions and allowlisted safe observations; adapter.php records execution stage, dispatch flag and structured failure JSON with exit 1. Known configuration fields, counts and match booleans can be observed without values/credentials. Unknown messages/stack traces/DSNs/private payloads withheld. A validated new run may retain failure.json; early closed/archive rejection never writes into old evidence.
- Explicit reuse rejection now requires gates.json and refuses result.json, run-closed.json, gates.failed.json or prior failure.json before inspector/bootstrap. This closes a proven receipt-state gap, **not claimed as the E.3 root cause**. Target/source/identity/pinning/reconnect/freshness/writer/backup/preservation gates remain unchanged and fail closed.
- New diagnostics-offline.php focused coverage; existing offline.php suite retained. Static attempt 01: four PHP syntax exits 0, inspector PowerShell parse errors 0. Complete existing offline attempt 01 **PASS: 50 checks / exit 0**. Focused diagnostics attempt 01 **PASS: 45 checks / exit 0**, including class-only information-loss reproduction, redaction, predicate observations, dispatch flag, invalid/archived/consumed receipt rejection through pure functions and early CLI handler. Synthetic fixtures only; zero DB connections/application kernel bootstraps; no real failed-receipt reuse. Historical runtime predicate not reproduced.
- Evidence: `B7_INTEGRATION_MIGRATION_FAILURE_DIAGNOSIS_REPORT.md`, local README and `B7_INTEGRATION_LOCAL/evidence/E3.1/`. Current-source archive and previous 77/733 plus separate E.2.1 1/150 remain historical, not rerun. CON-01..04 deferred, B7.4 source acceptance and 25-copy correction unchanged.
- **Readiness: diagnostics source/offline-ready; migration HOLD.** Only a separately authorized fresh attempt with real new maintenance, encrypted backup/current audit and active receipt may proceed; the old backup is not fresh and the archived receipt must never be reused. Capture first safe stage/gate JSON and stop on failure. A read-only authorization alone does not authorize invoking the apply adapter. No new execution mode/task or preparation performed here.
- No database/backup/migration/PHPUnit/services/maintenance/policy/dependency/environment/shared-guard/runner/migration-source/business-logic/Git publication/B7.5 operations. Original execution report unchanged; runbook/relevant plans/context updated. Notion https://app.notion.com/p/43b504cf860e81f5bc10d45642ff0272 remains ChatGPT-managed; no update. STOP; no automatic migration retry.

## B7.3-E.3 owner-approved KISS resumption (2026-12-19)

- Approved policy: prefer native Laravel exact-file execution only if actual approved-server/database identity and reconnect/replacement safeguards are satisfied; otherwise reuse corrected local adapter without expansion. Exact-file selection alone is insufficient. No repeated successful tests, new infrastructure or analysis-only task. Existing adapter/helpers reused unchanged.
- Fresh target identity and source/archive hash passed. Owner confirmed all writers held and Apache safe to pause; only identified default XAMPP Apache processes were paused/restored, MySQL retained. Shutdown completion reverified before backup; no other writers/clients accepted.
- Fresh private backup/audit **PASS**: 42 tables / 211 rows / 25 ledger entries / 1 eligible personal historical receipt; actual dump exit 0; full table/row coverage and unchanged fingerprints; 50 FK checks valid. Owner/SYSTEM ACL, DPAPI encryption/decrypt-hash readback passed. Plaintext/client temporaries removed; backup retained; restore rehearsal Not Run. Run: `B7_INTEGRATION_LOCAL/runs/E3-KISS-20261219T112245Z/`.
- One authorized corrected-adapter invocation **exit 1**, stage **private-inspector**, gate **inspection-failed**, child exit 1, dispatch_started=false. Native inspector-only reproduction confirmed **Get-Acl could not auto-load Microsoft.PowerShell.Security** (`CouldNotAutoloadMatchingModule`) in PHP-launched Windows PowerShell. Direct owner-shell inspector passed; no execution-policy failure or security change. Deeper module-loading cause unproven; old class-only failure not retroactively diagnosed. No adapter/migration retry or expansion.
- Read-only failure audit **PASS**, exit 0: all original schema/data fingerprints and ledger unchanged; target ledger **0**, receipt table **absent**, no partial migration; 50 relationships valid. Current source/archive SHA256 `C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A` retained. No migration-specific schema/receipt success claimed.
- Normal Apache operation restored and ports 85/443 observed; approved MySQL PID 26484 remained running; maintenance released. Gate archived byte-identically as gates.failed.json and current run closed against reuse. Existing data reference remains original/unmigrated as verified; no tokens/application data created.
- **Final BLOCKED: runtime security-module auto-loading in the PHP-launched private inspector. Migration not applied.** Resolve approved execution context before any separately authorized fresh attempt; no bypass, automatic retry or destructive recovery. Existing execution report updated with exact command/exit/evidence; original reports/tests/archives preserved. No production/source/disposable access, repeated tests, staging/commit/push or B7.5. Notion remains ChatGPT-managed. STOP.

## B7.3-E.3 — owner native migration and read-only post-verification PASS (2026-12-19)

- Owner reported successful exact native Laravel migration: `2026_12_13_000001_create_user_notification_reads_table — 91.02ms DONE`. Agent did not rerun migration or tests, develop tools, invoke adapter, modify data, execute backup or change services. Independent target-only READ ONLY verification exited **0** at 14:46 Asia/Riyadh; all recorded post-checks passed.
- Actual `yamak_integration_test` and all six approved server fields matched. Target ledger entry exactly **1**, batch **3**; **26** total ledger rows with all original 25 entries unchanged and only target appended. Correct InnoDB receipt table/four columns/types/nullability/defaults, three required indexes (including composite unique), and two required cascade FKs verified from actual metadata.
- Exact historical eligible set matched saved/current history: **1 receipt**, **read_at NULL**, **0 broadcast receipts**. **52** declared relationship checks and existing undeclared branch-service check passed. Current state **43 tables / 213 rows**; original **42 tables / 211 rows** preserved, with only one migration ledger row and one receipt added. Complete original non-ledger schema/row-multiset fingerprints and notification flags/timestamps/ownership unchanged; original ledger rows checked separately.
- Reference baseline hash matched `a9ab362302f04ba230b9a2e20e57b6254bd89b0bd288a2a38e94bb1c85a0b102`; retained ciphertext checksum matched without decryption. Reference backup is existing evidence, **not claimed fresh for the owner run**. Actual owner execution-PDO identity/pinning/reconnect guarantees, complete command/exit/source-hash receipt at execution time, writer exclusion, fresh immediate pre-execution backup/audit and restoration sequence remain **not independently verified**. Post-state PASS does not retrospectively certify those steps. Restore rehearsal/runtime/UI/push/concurrency acceptance not implied.
- **Permanent owner KISS policy:** native Laravel/framework and existing accepted mechanisms first; smallest exact scope; stop custom migration-adapter development and do not introduce bespoke routine migration infrastructure. Preserve target/writer/backup/data-safety requirements and honestly document unsupported/unverified guarantees. No repeated successful tests, environment re-acceptance, analysis-only task chains, new dependencies or unrelated changes. Exceptional custom tooling requires an explicit justified owner decision. Retain old adapter/evidence as history; **do not rerun the now-applied migration**.
- Current status: **B7.3-E migration applied by owner; independent post-verification PASS with documented procedural limitations**. Earlier failed attempts preserved. Prior accepted 77/733 and separate E.2.1 1/150, B7.4 source acceptance, authoritative 25-copy correction and CON-01..04 deferral unchanged. B7.5 not started.
- Evidence: existing `B7_INTEGRATION_MIGRATION_EXECUTION_REPORT.md` section 9 and `B7_INTEGRATION_LOCAL/evidence/OWNER-NATIVE-POST-20261219T114427Z/verification.log` / `.exit.txt`. Existing plans/context/data reference updated; no source changes, new reports/tools, staging/commit/push. Notion remains ChatGPT-managed. STOP.
