# B7.3-D.6.1 — Populated Migration Preservation Fingerprint Correction & Rerun Report

Date: 2026-12-15  
Status: **PASSED — actual populated migration lifecycle verified in `yamak_test_disposable`**

The original failure report `B7_POPULATED_MIGRATION_VERIFICATION_REPORT.md` is preserved unchanged. This report records the source-confirmed correction and the single authorized guarded rerun.

## 1. Repository verification receipt

### Backend

- Root / git root: `D:/AALYASSIN/Projects/work/YamakProject/yamak-backend`
- Origin: `https://github.com/ahmadkashami/yamak-backend.git`
- Branch: `main`
- HEAD: `24285241a3909f5134cb073cc723f75ad9def9a0`

### Expo

- Root / git root: `D:/AALYASSIN/Projects/work/YamakProject/YamakExpoNew`
- Origin: `https://github.com/ahmadkashami/YamakExpo.git`
- Branch: `main`
- HEAD: `1466a008eae5db24420e9e91b97cb277fc7cdd80`

All existing uncommitted B7/DATA/Expo changes were preserved. No reset, checkout, clean, or stash was used.

## 2. Confirmed fingerprint defect

Read-back of `tests/Feature/B7PopulatedMigrationLifecycleTest.php:153-196` confirmed:

- `beforeFingerprint` and the failed `after` fingerprint were computed from arrays containing `notifications`, `users`, counts, `receipt_table_exists`, database identity, and server identity.
- `receipt_table_exists` was explicitly asserted `false` before migration and `true` after migration.
- Exact original notification and user row comparisons (`assertSame($beforeNotifications, $afterNotifications)` and `assertSame($beforeUsers, $afterUsers)`) were separate and had passed before the failed hash assertion.
- No additional unexpected difference was found in the source; the only changing fingerprint input was the intentionally expected schema-transition field.

## 3. Exact correction

Only `tests/Feature/B7PopulatedMigrationLifecycleTest.php` was corrected.

- Replaced the mixed `before`/`after` fingerprint arrays with invariant-only `$beforePreservation` / `$afterPreservation` arrays containing exactly:
  - `notifications` from `snapshotRows('user_notifications', $noticeIdList)`
  - `users` from `snapshotRows('app_users', $userIds)`
- `snapshotRows()` already uses deterministic `orderBy('id')` and returns every selected row as a complete associative array, so all original fields remain in the fingerprint.
- Fingerprint serialization remains the existing deterministic `hash('sha256', json_encode(..., JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR))`.
- Counts were retained as explicit assertions instead of being embedded with schema state:
  - `assertSame($beforeNotificationCount, $afterNotificationCount)`
  - `assertSame($beforeUserCount, $afterUserCount)`
- Schema transition was retained/asserted separately:
  - receipt table absent before migration (`assertFalse($beforeReceiptTableExists)` plus the earlier pre-migration assertion)
  - target migration absent from pre-migration ledger
  - receipt table present after migration
  - target migration logged exactly once
  - schema/constraints and historical receipts via existing helpers
- All lifecycle, duplicate, cascade, rollback and endpoint assertions were preserved unchanged.

No application, migration, model, controller, route, guard, runner, environment, existing-test, or Expo source was modified.

## 4. Static validation results

- Exact corrected source reviewed at lines 151-199 and 239-259.
- `C:\xampp_new\php\php.exe -l tests\Feature\B7PopulatedMigrationLifecycleTest.php` → `No syntax errors detected`, exit 0.
- `git -C ...\yamak-backend diff --check` → no output, exit 0.
- Git status before and after the correction contained the same file set; only the authorized test file's hash changed:
  - previous test hash `7896EBF7F4723A797935B03EA521F5061E7288A1F6F92B181AD2D47A8F7D8802`
  - corrected test hash `032157EF853C3901CBA3A0DC42029D97D8D77D1A9F8F18F7EABDF90C7A610664`
- Guard/migration/runner/focused-test hashes were unchanged before and after the rerun:
  - `TestExecutionGuard.php` `57EB0AA3...`
  - `DatabaseSafety.php` `A40557E2...`
  - `SafeDatabaseManager.php` `B6937C82...`
  - target migration `C9C1DEF9...`
  - `yamak-test-guarded.php` `310E7DF7...`
  - `phpunit.xml` `EC42BF5B...`
  - `MobileUserNotificationInboxTest.php` `4A8C834B...`

## 5. Executed command and exit code

Exactly one guarded command was dispatched and awaited:

```bash
composer test:guarded -- --stop-on-failure --filter test_actual_populated_migration_lifecycle_preserves_history_and_supports_canonical_read_state tests/Feature/B7PopulatedMigrationLifecycleTest.php
```

Exit code: **0**.

Runner pre-execution report:

```json
{"gate":"passed","verify_only":false,"environment":"testing","database_target":"yamak_test_disposable","exclusive_lock":"D:/AALYASSIN/Projects/work/YamakProject/.yamak-test-locks/yamak_test_disposable.lock","exclusive_lock_status":"acquired_nonblocking","lock_owner_pid":17460,"phpunit_started":false,"verification_stage":"pre-bootstrap","actual_database":"not-checked","table_count":null}
```

No second guarded command, retry, or correction was dispatched.

## 6. Actual tests and assertions

- PHPUnit 11.5.55 / PHP 8.2.12
- Result: `OK (1 test, 150 assertions)`
- Time: `00:09.787`
- Memory: `46.00 MB`
- Failures/errors/risky/skipped/incomplete: 0

## 7. Original row and fingerprint preservation results

Test evidence:

```json
"before": {
  "notifications": 8,
  "users": 3,
  "notification_count": 8,
  "user_count": 3,
  "receipt_table_exists": false,
  "fingerprint": "474287fa071ce04cf24e5c194a516b4629be5919b20a4fd57d5df2c72a91a067"
},
"after_migration": {
  "receipt_table_exists": true,
  "receipt_count": 6,
  "preservation_fingerprint": "474287fa071ce04cf24e5c194a516b4629be5919b20a4fd57d5df2c72a91a067",
  "fingerprint_match": true,
  "migration_logged": 1
}
```

- Exact notification row comparison passed.
- Exact user row comparison passed.
- Notification count stayed 8; user count stayed 3.
- Corrected invariant fingerprints matched exactly.
- Final post-endpoint snapshots of original notification and user rows also passed.

## 8. Schema and historical receipt verification

Passed:

- Guard/disposable identity: `yamak_test_disposable`, `KW0AALYASSIN:3306`, server_id `1`, datadir `C:\xampp_new\mysql\data\`, `10.4.32-MariaDB`.
- Actual canonical migration file executed by Laravel `migrate --realpath`; no mocked `Schema::create`.
- `pre_migration_files`: 25 byte-identical earlier migration copies; target absent before and logged exactly once after.
- Receipt table absent before and present after.
- Exact columns, nullable `read_at`, unique composite index, required index, two cascade FKs verified.
- Four eligible historical receipts created with `read_at=NULL`.
- No receipts for personal unread, broadcast, or ownerless history.
- Soft-deleted notification and soft-deleted-user history preserved.
- Original content/flags/timestamps unchanged.

## 9. Duplicate/cascade/rollback verification

Passed:

- Duplicate receipt insert rejected with MySQL/MariaDB code 1062; existing null timestamp unchanged.
- Notification parent hard-delete cascaded its receipt.
- User hard-delete cascaded notification and receipt only for the disposable probe.
- Actual migration `down()` refused with `forward-only`; table and receipt history remained intact.
- No destructive rollback, receipt deletion, direct table drop, ledger edit, or FK disabling was performed.

## 10. Post-migration endpoint verification

Passed:

- Historical shared `is_read=true` broadcast remained unread for owner before any receipt.
- Personal read with historical receipt showed `readAt=null`.
- Personal unread remained unread.
- Foreign, ownerless, soft-deleted, and deleted-user rows remained hidden.
- Owner global unread count: 3 initially; 2 after reading broadcast; 2 after peer's independent read.
- Peer global unread count: 2 initially; 1 after own broadcast read.
- Broadcast receipts were independent per user; owner's list showed read after owner receipt, peer's list remained unread until peer receipt.
- Repeating read on historical null receipt preserved `readAt=null`.
- Final receipt count was 6 (four historical plus two new broadcast receipts).

## 11. Cleanup and guard evidence

- Guard preflight/acquire/lock passed; canonical lock path used.
- Test teardown deleted only exact synthetic fixture IDs.
- Approved OpenCodeTemp lifecycle path no longer exists (`Test-Path` → `False`).
- Runner `finally` released the exclusive lock; the single command completed normally.
- Guard, safe database manager, runner, phpunit config, target migration, existing focused test, and Expo source hashes/status unchanged.
- No integration, `yamakdb_prod_test`, or production DB access; no new database; no standalone unguarded migration.

## 12. Exact changed files

Correction/report/docs:

- `yamak-backend/tests/Feature/B7PopulatedMigrationLifecycleTest.php`
- `B7_POPULATED_MIGRATION_RERUN_REPORT.md`
- `../testing/B7_BACKEND_TEST_PLAN.md`
- `../tasks/B7_NOTIFICATIONS_PROJECT_PLAN.md`
- `../../../YamakExpoNew/docs/PROJECT_CONTEXT.md`
- `../../../YamakExpoNew/docs/PROJECT_PLAN.md`

Preserved unchanged:

- `B7_POPULATED_MIGRATION_VERIFICATION_REPORT.md`
- Application implementation, target migration, existing focused tests, guard/runner/config, Expo source, package manifests/lockfiles/native config.

No Git staging, commit, or push.

## 13. Remaining limitations

No scenario intended by this lifecycle test was Not Run; all intended checks passed. Separate limits remain:

- CON-01..CON-04 true simultaneous-request coverage remains Blocked/Not Run.
- Integration migration has not been applied and still requires separate explicit authorization.
- Android/Expo runtime, real-device behavior, push permission/token/delivery, and final SCREEN-015 visual approval remain separate.
- The earlier failure report's narrative count of “22” pre-target migrations was inaccurate; the source copies `count($canonicalFiles)-1` files and this rerun recorded 25. The original failure report is preserved and this correction is authoritative for the count.

## 14. Documentation updates

The four canonical plans receive a short D.6.1 checkpoint linking this report while retaining all B6/DATA/B7 failure history. Notion task `https://app.notion.com/p/437504cf860e815d9281f8d849fcb176` is ChatGPT-managed; no update was made.

## 15. Readiness

- Full populated migration lifecycle verification is now complete for the authorized disposable database.
- **Integration migration:** technically prepared but not authorized; no integration DB access or migration was performed.
- **B7.3-D.5 concurrency feasibility review:** separate review remains available; this sequential lifecycle test does not provide true concurrent-request evidence.

STOP. No integration migration, B7.5, or concurrency implementation was started.
