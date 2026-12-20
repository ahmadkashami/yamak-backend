# B7.3-D.4 — Guarded Sequential Regression Test Rerun Report

Date: 2026-12-15

## 1. Workspace verification

- Canonical workspace: `D:\AALYASSIN\Projects\work\YamakProject`
- Canonical Backend inspected: `D:\AALYASSIN\Projects\work\YamakProject\yamak-backend`
- Git root: `D:/AALYASSIN/Projects/work/YamakProject/yamak-backend`
- Origin: `https://github.com/ahmadkashami/yamak-backend.git`
- Branch: `main`
- HEAD: `24285241a3909f5134cb073cc723f75ad9def9a0` (matches recorded baseline)
- Uncommitted B7/DATA changes preserved; no reset, checkout, clean, or stash performed.
- Correction markers confirmed in canonical source:
  - `UserNotificationController::validateNotificationBody()` at `app/Http/Controllers/Api/Mobile/UserNotificationController.php:220`
  - `test_get_notification_endpoints_accept_absent_and_empty_json_bodies()` at `tests/Feature/MobileUserNotificationInboxTest.php:591`
  - `test_get_notification_endpoints_reject_invalid_bodies_and_unsupported_query_parameters()` at `tests/Feature/MobileUserNotificationInboxTest.php:602`

## 2. Overall execution status

**PASS.** All four approved focused groups completed successfully. No application or test corrections, retries, suppressions, or guard changes were made during this task.

## 3. Exact sequential execution evidence

Each command below was dispatched as a single shell call, awaited to actual completion, its complete output read, and its exit code inspected before the next command was dispatched. No parallel test batch was used.

| Order | Group | Exit code | Result |
|---:|---|---:|---|
| 1 | A — Notification inbox | 0 | `OK (73 tests, 506 assertions)` |
| 2 | B — Mobile parity | 0 | `OK (1 test, 30 assertions)` |
| 3 | C — Canonical notification routes | 0 | `OK (1 test, 20 assertions)` |
| 4 | D — Existing mobile routes | 0 | `OK (1 test, 27 assertions)` |

Each guarded run reported `gate: passed`, `database_target: yamak_test_disposable`, `exclusive_lock_status: acquired_nonblocking`, and `verification_stage: pre-bootstrap` before PHPUnit started. Lock owner PIDs were 31652 (A), 23252 (B), 29236 (C), and 12144 (D).

## 4. Group A — Notification inbox

Command:

```bash
composer test:guarded -- --stop-on-failure tests/Feature/MobileUserNotificationInboxTest.php
```

Result: **PASS**, exit code `0`.

```text
PHPUnit 11.5.55 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.2.12
Configuration: D:\AALYASSIN\Projects\work\YamakProject\yamak-backend\phpunit.xml
........                                                          73 / 73 (100%)

Time: 00:24.574, Memory: 60.00 MB

OK (73 tests, 506 assertions)
```

- Actual PHPUnit discovery/execution: **73 tests** (matches the static provider-expanded expectation of 73; the two D.3 regression methods were included).
- Assertions: **506**.
- Failures/errors/risky/skipped/incomplete: **0**.
- The previously failing authorized `GET /mine` path now succeeds within the passing suite.
- Standalone unread-count, GET body acceptance/rejection, PATCH strict-body behavior, pagination, visibility, receipt/rollback, and existing notification behavior all remained passing.
- The output contains expected application `testing.ERROR` log lines from negative-path tests (for example `Notification listing requires an independent MySQL/MariaDB read transaction.` at `UserNotificationController.php:44`, originating from `test_explicit_outer_transaction_is_refused_for_every_operation`, `test_storage_failure_after_insert_rolls_back_all_receipts`, and `test_parent_visibility_change_after_capture_rolls_back_instead_of_skipping`). These are intentional logged exceptions inside passing tests; PHPUnit reported no errors and finished with `OK`.

## 5. Group B — Mobile parity

Command:

```bash
composer test:guarded -- --stop-on-failure --filter test_mobile_profile_user_cars_and_notifications tests/Feature/MobileParityTest.php
```

Result: **PASS**, exit code `0`.

```text
PHPUnit 11.5.55 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.2.12
.                                                                   1 / 1 (100%)

Time: 00:07.852, Memory: 48.00 MB

OK (1 test, 30 assertions)
```

The previously failing parity call to `GET /api/mobile/v1/user-notifications/mine` now succeeds within this focused test.

## 6. Group C — Canonical notification routes

Command:

```bash
composer test:guarded -- --stop-on-failure --filter test_notification_inbox_routes_use_mobile_auth_and_canonical_actions tests/Feature/ApiRouteRegistrationTest.php
```

Result: **PASS**, exit code `0`.

```text
PHPUnit 11.5.55 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.2.12
.                                                                   1 / 1 (100%)

Time: 00:00.517, Memory: 36.00 MB

OK (1 test, 20 assertions)
```

## 7. Group D — Existing mobile routes

Command:

```bash
composer test:guarded -- --stop-on-failure --filter test_mobile_compatibility_routes_are_registered tests/Feature/ApiRouteRegistrationTest.php
```

Result: **PASS**, exit code `0`.

```text
PHPUnit 11.5.55 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.2.12
.                                                                   1 / 1 (100%)

Time: 00:00.485, Memory: 36.00 MB

OK (1 test, 27 assertions)
```

## 8. Total executed tests and assertions

| Metric | Total |
|---|---:|
| Tests executed | **76** |
| Assertions executed | **583** |
| Failures | 0 |
| Errors | 0 |
| Risky | 0 |
| Skipped | 0 |
| Incomplete | 0 |
| Not Run among Groups A–D | 0 |
| Exit codes | 0, 0, 0, 0 |

## 9. Failure evidence

None. No group failed, no safety refusal occurred, and no unexpected skipped/risky/incomplete test was reported. The only error-shaped output was expected application logging from intentional negative-path tests in Group A, as detailed in section 4.

## 10. Regression test outcomes

- `test_get_notification_endpoints_accept_absent_and_empty_json_bodies`: executed in Group A; passing.
- `test_get_notification_endpoints_reject_invalid_bodies_and_unsupported_query_parameters`: executed in Group A; passing.
- Existing `test_mutations_reject_malformed_json_and_nonobject_bodies`: preserved and passing in Group A; PATCH still rejects `[]`, `null`, `true`, and malformed JSON.
- Existing PATCH empty-object (`{}`) acceptance preserved and passing.
- Baseline failing `GET /mine` in `MobileUserNotificationInboxTest` and `MobileParityTest` now passes.

## 11. Database safety evidence

Post-execution guarded verification:

```bash
composer test:guarded -- --verify-only --verify-db
```

Recorded result:

```json
{"gate":"passed","verify_only":true,"environment":"testing","database_target":"yamak_test_disposable","exclusive_lock":"D:/AALYASSIN/Projects/work/YamakProject/.yamak-test-locks/yamak_test_disposable.lock","exclusive_lock_status":"acquired_nonblocking","lock_owner_pid":1772,"phpunit_started":false,"verification_stage":"effective-application","actual_database":"yamak_test_disposable","server_identity":{"hostname":"KW0AALYASSIN","port":3306,"server_id":1,"datadir":"C:\\xampp_new\\mysql\\data\\","version":"10.4.32-MariaDB","version_comment":"mariadb.org binary distribution"},"table_count":43,"safe_database_manager":"App\\Support\\SafeDatabaseManager","effective_safety":{"environment":"testing","driver":"mysql","host":"127.0.0.1","port":"3306","database":"yamak_test_disposable","mail":"array","cache":"array","session":"array","queue":"sync","filesystem":"local","broadcasting":"log","telescope":false}}
```

- Actual disposable database identity confirmed: `yamak_test_disposable`.
- Expected migrated state confirmed: `table_count: 43`.
- SafeDatabaseManager and all effective safety settings remained active.
- Canonical exclusive lock was acquirable after the final run (lock file size 0; `lock_acquirable=yes`).
- No access to `yamak_integration_test`, `yamakdb_prod_test`, or any Production database.
- No standalone migrations, environment redesign, guard modification, or new database created.

## 12. Source preservation evidence

- No application or test file was modified during B7.3-D.4.
- Git status after execution matches the pre-execution B7/DATA state:
  - Modified: `SeedMongoDumpCommand.php`, `UserNotificationController.php`, `AppUser.php`, `UserNotification.php`, `routes/api_mobile.php`, `ApiRouteRegistrationTest.php`, `MobileParityTest.php`
  - Untracked: `UserNotificationResource.php`, `UserNotificationRead.php`, the user-notification-reads migration, and `MobileUserNotificationInboxTest.php`
- Confirmed clean/unmodified in this task: `app/Http/Middleware/SetLocale.php`, `app/Support/SafeDatabaseManager.php`, `scripts/yamak-test-guarded.php`, `phpunit.xml`.
- Guard/runner/configuration, authz, visibility, cursor pagination, transaction isolation, locking, migrations, receipt models, historical read-state behavior, dashboard senders, and Expo source were not changed.
- `B7_BACKEND_TEST_EXECUTION_REPORT.md` preserved unchanged; prior failed execution history and B6/DATA documentation preserved.

## 13. Remaining limitations

- CON-01 through CON-04 true simultaneous-request contention scenarios remain **Blocked / Not Run**.
- Full populated migration lifecycle remains separately unverified.
- Android runtime acceptance remains separate.
- Push delivery remains outside scope.
- Focused passing tests do **not** establish full concurrency readiness or production readiness.

## 14. Documentation updates

- Created: `B7_BACKEND_TEST_RERUN_REPORT.md` (this report).
- Updated: `../testing/B7_BACKEND_TEST_PLAN.md` (B7.3-D.4 rerun record).
- Updated: `../tasks/B7_NOTIFICATIONS_PROJECT_PLAN.md` (B7.3-D.4 rerun record).
- Updated: `../../../YamakExpoNew/docs/PROJECT_CONTEXT.md` (B7.3-D.4 rerun note).
- Updated: `../../../YamakExpoNew/docs/PROJECT_PLAN.md` (B7.3-D.4 rerun note).
- Notion task `https://app.notion.com/p/437504cf860e818491a1f04e68273029` is ChatGPT-managed; no Notion update made here.

## 15. Recommended next step

No automatic correction or implementation should begin. Recommended next step is an explicit scoped decision on whether to attempt the separately blocked CON-01..CON-04 contention scenarios / populated-migration lifecycle verification, or to close the B7 backend focused-test track with the documented limitations intact.

**STOP. No PHPUnit beyond the four approved groups, no retries, no application/test fixes, no DB access outside the guarded disposable target, no Expo implementation.**
