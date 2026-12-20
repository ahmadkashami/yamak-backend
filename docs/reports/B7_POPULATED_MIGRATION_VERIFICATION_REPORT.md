# B7.3-D.6 — Populated Migration Lifecycle Verification Report

Date: 2026-12-15  
Status: **STOPPED AFTER GUARDED TEST FAILURE — FULL LIFECYCLE CERTIFICATION NOT CLAIMED**

B7.4 Expo source implementation is accepted with documented static and runtime limitations. This task only reactivated the previously deferred populated migration lifecycle verification. No B7.5, concurrency implementation, push work, integration migration, or Expo source change was started.

## 1. Repository verification receipt

### Canonical Backend

Command/outputs:

- `git -C "D:\AALYASSIN\Projects\work\YamakProject\yamak-backend" rev-parse --show-toplevel` → `D:/AALYASSIN/Projects/work/YamakProject/yamak-backend`
- `git -C "D:\AALYASSIN\Projects\work\YamakProject\yamak-backend" remote get-url origin` → `https://github.com/ahmadkashami/yamak-backend.git`
- `git -C "D:\AALYASSIN\Projects\work\YamakProject\yamak-backend" branch --show-current` → `main`
- `git -C "D:\AALYASSIN\Projects\work\YamakProject\yamak-backend" rev-parse HEAD` → `24285241a3909f5134cb073cc723f75ad9def9a0`

Initial `git status --short` before focused test-only preparation:

```text
 M app/Console/Commands/SeedMongoDumpCommand.php
 M app/Http/Controllers/Api/Mobile/UserNotificationController.php
 M app/Models/AppUser.php
 M app/Models/UserNotification.php
 M routes/api_mobile.php
 M tests/Feature/ApiRouteRegistrationTest.php
 M tests/Feature/MobileParityTest.php
?? app/Http/Resources/Mobile/UserNotificationResource.php
?? app/Models/UserNotificationRead.php
?? database/migrations/2026_12_13_000001_create_user_notification_reads_table.php
?? tests/Feature/MobileUserNotificationInboxTest.php
```

After the guarded run, the only additional Backend entry was `?? tests/Feature/B7PopulatedMigrationLifecycleTest.php`. No reset, checkout, clean, or stash was used.

### Canonical Expo

Command/outputs:

- `git -C "D:\AALYASSIN\Projects\work\YamakProject\YamakExpoNew" rev-parse --show-toplevel` → `D:/AALYASSIN/Projects/work/YamakProject/YamakExpoNew`
- `git -C "D:\AALYASSIN\Projects\work\YamakProject\YamakExpoNew" remote get-url origin` → `https://github.com/ahmadkashami/YamakExpo.git`
- `git -C "D:\AALYASSIN\Projects\work\YamakProject\YamakExpoNew" branch --show-current` → `main`
- `git -C "D:\AALYASSIN\Projects\work\YamakProject\YamakExpoNew" rev-parse HEAD` → `1466a008eae5db24420e9e91b97cb277fc7cdd80`

`git status --short` during this task:

```text
 M PROJECT_CONTEXT.md
 M docs/rebuild/REBUILD-PLAN.md
 M src/api/index.ts
 M src/app/(app)/_layout.tsx
?? src/api/notifications.ts
?? src/app/(app)/notifications.tsx
?? src/notifications/
```

These are the preserved B7.4 source/document changes. No Expo source file was changed in this B7.3-D.6 task.

## 2. Safe lifecycle feasibility

Feasible, with the existing guard and disposable database preserved.

Inspection established:

- `database/migrations/2026_12_13_000001_create_user_notification_reads_table.php` is the final migration in `database/migrations`; no later migration had to be skipped or replayed.
- `composer test:guarded` launches one canonical PHPUnit process through `scripts/yamak-test-guarded.php`, forcing `APP_ENV=testing`, `DB_CONNECTION=mysql`, and `DB_DATABASE=yamak_test_disposable`.
- `TestExecutionGuard::acquire()` takes the canonical nonblocking lock `D:/AALYASSIN/Projects/work/YamakProject/.yamak-test-locks/yamak_test_disposable.lock`.
- `SafeDatabaseManager`, `DatabaseSafety`, `phpunit.xml`, the approved server baseline, and all runner/guard mechanisms were left intact.
- `RefreshDatabase` was not used for this focused lifecycle test; `Tests\TestCase` keeps `$connectionsToTransact = []`, so fixture writes were committed in the disposable database.
- A focused test-only preparation path was authorized. It copied all 22 earlier migration files byte-identically into the approved OpenCodeTemp directory and ran guarded `migrate:fresh` against only that path. This established the real pre-target schema state without directly dropping `user_notification_reads`, editing the migration ledger, disabling foreign keys, or invoking destructive `down()`.
- The actual canonical migration file was then executed by Laravel’s normal `migrate` lifecycle with `--path=<canonical file> --realpath`; no `Schema::create` or migration execution was mocked.

## 3. Actual execution status

One guarded command was dispatched, awaited, and inspected:

```text
composer test:guarded -- --stop-on-failure --filter test_actual_populated_migration_lifecycle_preserves_history_and_supports_canonical_read_state tests/Feature/B7PopulatedMigrationLifecycleTest.php
```

Result:

- Runner pre-execution gate: passed.
- Database target: `yamak_test_disposable`.
- Exclusive lock: acquired nonblocking by PID `16968`.
- PHPUnit 11.5.55 / PHP 8.2.12.
- Result: `F` — 1 test, 102 assertions, 1 failure.
- Exit code: 1.
- No retry, no automatic correction, and no second guarded command were issued.

The run stopped on the focused test’s own composite fingerprint assertion at `tests/Feature/B7PopulatedMigrationLifecycleTest.php:196`. The two immediately preceding exact-row assertions (`$beforeNotifications === $afterNotifications` and `$beforeUsers === $afterUsers`) passed. The fingerprint structure included `receipt_table_exists`, which necessarily changes from `false` to `true` when the migration succeeds; therefore the failing hash comparison is a test-harness defect, not evidence that original notification/user rows changed.

Full lifecycle certification is **not** claimed. Later assertions for duplicate receipt protection, real cascade behavior, rollback refusal, and post-migration endpoint behavior were not reached in this attempt.

## 4. Pre-migration fixture inventory

The focused test committed eight synthetic notifications and three synthetic users to `yamak_test_disposable` after the guarded pre-target reset.

| Fixture label | Owner type | Type | Historical `is_read` | Soft-deleted | Expected migration receipt |
|---|---|---|---:|---|---|
| `personal_read` | active owner | `null` | 1 | no | exactly one, `read_at=NULL` |
| `personal_unread` | active owner | `user` | 0 | no | none |
| `other_read` | other active user | `null` | 1 | no | exactly one for that user, `read_at=NULL` |
| `broadcast_historical_read` | ownerless broadcast | `all` | 1 | no | none; shared flag must not infer a recipient |
| `broadcast_historical_unread` | ownerless broadcast | `all` | 0 | no | none |
| `ownerless` | ownerless personal-shaped | `null` | 1 | no | none; no valid owner FK |
| `soft_deleted_personal` | active owner | `null` | 1 | notification | exactly one, `read_at=NULL` |
| `deleted_user_personal` | soft-deleted user | `user` | 1 | user | exactly one for that user, `read_at=NULL` |

All fixtures used synthetic `.invalid` email addresses, fixed 2020 timestamps, and no private production data. No permanent account, integration fixture, or production record was copied or accessed.

Pre-migration state assertions passed:

- `user_notification_reads` did not exist.
- The migration ledger contained exactly the 22 copied pre-target migrations and no target row.
- Notification/user rows and counts were captured before migration for comparison.
- Transaction level was 0 at the fixture boundary.

## 5. Migration execution evidence

Passed before the failure:

- `migrate:fresh --path=<pre-target copies> --realpath` returned exit status 0.
- All copied migration files matched their canonical source by SHA-256.
- Real pre-target schema existed, including `user_notifications` and `app_users`.
- `migrate --path=<canonical target file> --realpath` returned exit status 0.
- `user_notification_reads` existed after migration.
- The migration ledger contained exactly one `2026_12_13_000001_create_user_notification_reads_table` row.
- Disposable database and approved server identity were reasserted after migration.

## 6. Schema and constraint verification

Passed in the guarded run:

- Exact columns: `id`, `user_notification_id`, `app_user_id`, `read_at`.
- `id`, `user_notification_id`, `app_user_id`: unsigned BIGINT-compatible, non-null; `id` auto-increments.
- `read_at`: nullable `timestamp`.
- Three indexes, including unique `(app_user_id, user_notification_id)` and non-unique `(user_notification_id)`.
- Two foreign keys: `app_user_id → app_users.id` and `user_notification_id → user_notifications.id`, both `ON DELETE CASCADE`.
- Historical receipt assertions passed: exactly four eligible receipts, all with `read_at=NULL`; no receipts for unread personal, broadcast, or ownerless fixtures.

Not reached in this attempt:

- Duplicate insert rejection assertion.
- Actual cascade behavior probe.
- Rollback refusal assertion.
- Post-migration API assertions.

## 7. Historical preservation results

The following preservation checks passed before the fingerprint failure:

- Every eligible known personal read fixture received exactly one historical receipt.
- All four historical receipts had `read_at=NULL`; no historical read time was invented.
- No broadcast recipient was inferred from historical shared `is_read=true`.
- Personal unread fixtures did not receive receipts.
- Eligible soft-deleted notification history and eligible soft-deleted-user history were preserved.
- Original notification rows and user rows were exactly unchanged by separate `assertSame` comparisons.

The composite fingerprint comparison failed because its input included the intentionally changed lifecycle field `receipt_table_exists`, not because the separate original-row comparisons failed.

## 8. Original data fingerprint comparison

Failure output:

```text
Failed asserting that two strings are identical.
--- Expected
+++ Actual
@@ @@
-'9f7024a4e7a5c1c6f44a614348856783bc4dc0f250fd9f430816f89e45072e6d'
+'789b33590eac25dc2c03f25750fd6512945de3169497671dcc6e35cf9c59b572'
```

Interpretation:

- Expected hash was captured before `migrate`.
- Actual hash was computed after `migrate`.
- Both hashes included `notifications`, `users`, counts, database identity, server identity, and `receipt_table_exists`.
- `receipt_table_exists` changed from `false` to `true`; the hash mismatch is therefore expected from the harness structure.
- Exact row-array assertions for notifications and users passed immediately before the failed hash comparison.

No correction was applied and no rerun was performed.

## 9. Post-migration behavior

Planned assertions in the focused test, not reached due to the stop-on-failure:

- Receipt-only list read state despite historical shared flags.
- Global unread count from `/unread-count` for owner and peer.
- Independent per-user broadcast receipt state.
- New real read timestamps for fresh reads while historical `NULL` remains unchanged.
- Idempotent repeat read on a historical null receipt.
- Duplicate receipt rejection and cascade behavior.

Previously executed focused backend tests remain valid for their own scope (76 tests / 583 assertions, all exit 0), but they do not certify the actual populated pre-migration lifecycle.

## 10. Rollback safety evidence

Not re-executed in this failed run; the assertion was after the stop point.

Previously verified in `MobileUserNotificationInboxTest::test_forward_only_down_refuses_without_data_loss`: the actual migration `down()` throws before any schema or data change, and the receipt table plus receipt row remain intact.

Implemented policy and limitations:

- Destructive rollback is refused; no `Schema::drop`, `DELETE`, `TRUNCATE`, foreign-key disabling, or receipt-history removal was performed.
- Any future removal/reversal requires a separately reviewed data-preserving migration and separate execution authorization.
- MariaDB DDL causes implicit commits; a `CREATE TABLE` cannot be relied on to roll back inside `DB::transaction`. If preservation SQL fails after table creation, the table may persist and recovery must be handled explicitly rather than by destructive rollback or ledger bypass.
- The forward-only `down()` is the fail-safe; it is not a data-preserving reversal.

## 11. Tests, assertions and exit codes

- PHP syntax check: `C:\xampp_new\php\php.exe -l tests\Feature\B7PopulatedMigrationLifecycleTest.php` → `No syntax errors detected`, exit 0.
- Guarded lifecycle command: exit 1.
- PHPUnit: `Tests: 1, Assertions: 102, Failures: 1`.
- Time: `00:09.919`; memory: `42.00 MB`.
- Guard: passed; no guard refusal.
- Parallel PHPUnit: none.
- Retries: none.
- Automatic corrections: none.
- Existing focused backend rerun history preserved: Group A 73/506, Group B 1/30, Group C 1/20, Group D 1/27; totals 76 tests / 583 assertions, all exit 0 from B7.3-D.4.

## 12. Cleanup and guard evidence

- Test teardown ran and deleted only the exact synthetic fixture IDs it recorded.
- Temporary pre-migration migration copies were removed; `Test-Path 'C:\Users\AAlYassin\AppData\Local\Temp\opencode\b7-populated-migration-lifecycle'` returned `False`.
- The guarded runner’s `finally` block calls `TestExecutionGuard::release()`; the process exited after a single command. No separate lock reacquisition check was performed because execution was stopped on failure.
- No direct receipt-table drop, destructive rollback, ledger manipulation, foreign-key disabling, integration DB access, `yamakdb_prod_test` access, or production DB access occurred.
- No guard/configuration/runner change was made.
- Application migration source and B7 source files were not changed.
- Existing focused tests were not modified.
- Expo source was not changed.

## 13. Exact changed files

New in this task:

- `yamak-backend/tests/Feature/B7PopulatedMigrationLifecycleTest.php`
- `B7_POPULATED_MIGRATION_VERIFICATION_REPORT.md`

Updated documentation only:

- `../testing/B7_BACKEND_TEST_PLAN.md`
- `../tasks/B7_NOTIFICATIONS_PROJECT_PLAN.md`
- `../../../YamakExpoNew/docs/PROJECT_CONTEXT.md`
- `../../../YamakExpoNew/docs/PROJECT_PLAN.md`

Not changed: migration source, models, controllers, routes, guard/runner/config, existing focused tests, Expo source, package manifests, lockfiles, dependencies, native config.

No Git staging, commit, or push.

## 14. Documentation updates

This report records B7.4 source acceptance and remaining runtime limitations, B7.4 targeted lint success, the known baseline TypeScript `TS2322`, pre-existing full-project lint limitations, the actual lifecycle approach, fixture inventory, executed command/result, guard evidence, failure reason, and remaining blockers. The four canonical plans receive a short linked checkpoint; all earlier B6/DATA/B7 history is preserved as prior text.

Notion task `https://app.notion.com/p/437504cf860e810bbbdfe69b4538f973` is ChatGPT-managed; no update was made.

## 15. Remaining limitations

- Full populated migration lifecycle verification is **not complete** because the focused run stopped before all assertions.
- The composite fingerprint harness includes a lifecycle-state field and must not be reused as an “original data unchanged” check without owner-authorized correction in a separate task.
- Duplicate receipt protection, real cascade behavior, rollback refusal, and post-migration endpoint behavior were not re-executed after the actual migration in this attempt.
- True concurrent-request coverage CON-01..CON-04 remains blocked/Not Run.
- Android/Expo runtime, device behavior, push permission/token/delivery, and final SCREEN-015 visual approval remain separate.
- No integration migration was applied or authorized.

## 16. Readiness

- **B7.3-D.5 concurrency feasibility review:** available as a separate design/feasibility discussion; no concurrency implementation is authorized and no claim is made from this failed lifecycle run.
- **Separately authorized integration migration:** not ready. A corrected, owner-authorized, single guarded re-run must first complete the full lifecycle without a harness failure; integration database access requires its own explicit authorization.

Final instruction state: STOP. Do not apply anything to `yamak_integration_test`; do not begin B7.5 or concurrency work automatically.
