# yamak-backend Project Plan

## Local Git checkpoint and cross-project acceptance (2026-12-26)

- Owner authorized reviewed pending project changes and documentation to be committed locally on the existing `main` branches; this supersedes prior cleanup-only/no-commit gates for this checkpoint only. No push/merge/rebase/reset, branch deletion/change or B8 implementation.
- Backend canonical inbox/read receipts, importer preservation, push-installation lifecycle, delivery tracking and Dashboard user/topic integration saved in local implementation commit `6e35acfb3d7860b48ce1a285db005527727b24c2` (`feat(notifications): add canonical inbox and Expo push delivery`). Expo counterpart: `6b924ae93d14fb0ae272f2d616d91ca241614034`. Documentation is saved separately in the containing documentation commit. Migration source is committed without execution in this task.
- Cross-project B7.6f: **Completed — Owner Accepted (implementation only)**. iOS mocked tests **16/16 PASS** (existing evidence, not rerun); physical iPhone verification **Not Run**. **IOS-01 and IOS-02: Deferred**; **B8: Pending**, not started. Owner has a physical iPhone but no Apple Developer membership. Canonical details: `../../YamakExpoNew/docs/PROJECT_PLAN.md` and `PROJECT_CONTEXT.md`.
- Existing Expo TypeScript TS2322 at app-tabs.web.tsx(27,38) and absent ESLint CLI/config remain. Android owner acceptance unchanged; Push By Topic owner live UAT remains Not Run. This checkpoint grants no new runtime/deployment acceptance.
- All five Git repositories reviewed; Dashboard, Drivers and legacy Mobile clean with no pending changes. Explicit stage/content, sensitive-content and whitespace reviews Passed. Secrets, credentials, generated output and temporary files excluded; Expo debug.log remains untracked and unchanged. No source rewrite, database access, migration, tests, build, environment recreation or remote operation. STOP after local commit verification.

## B7 — Push By Topic Integration, Phase 2 implementation (2026-12-22)

- Status: **IMPLEMENTED / FOCUSED OFFLINE VALIDATION PASSED**; owner live UAT Not Run. STOP before live testing; no database access, real push send, rebuild, automated/accepted test rerun or Git history change.
- Owner-approved KISS broadcast architecture reuses the canonical inbox and delivery service; no new tables, migrations, dependencies, providers or client topic subscription.
- Changed only `app/Http/Controllers/Api/Dashboard/NotificationController.php` and `app/Services/UserNotificationDeliveryService.php`:
  - `sendToTopic`: `topic` restricted to `['required', 'string', 'in:yamak-all']` (non-allowlisted topics fail validation with 422 and no writes/sends); calls `$this->delivery->createAndDeliver(null, ['title' => message.title, 'body' => message.body, 'type' => 'all'])`; returns `response()->success(['notificationId' => id])` matching `sendToUser`. Removed unused `FirebaseNotificationService` injection; `FirebaseNotificationService` itself is untouched, and `sendToTopic` no longer calls it (no dual FCM + Expo delivery).
  - `UserNotificationDeliveryService::createAndDeliver` now accepts `?int $appUserId`; `deliver()` selects all `AppPushInstallation::scopeDeliverable()` rows for `type='all'` broadcasts and restricts personal notifications to `app_user_id`. Reuses `deliverToInstallation()` unchanged: per-(notification, installation) `idempotency_key` with unique-constraint race handling, generic Expo payload with `notificationId`, per-installation error capture (`provider_status='error'`, `receipt_status='not_sent'`), and invalid-token deactivation.
- Preserved unchanged: Dashboard `PushByTopic.vue`/store, `POST /api/dashboard/v1/notifications/topics` route and `auth:sanctum` + `api.area:dashboard`, `{ topic, message }` request shape (`message.data` still accepted, unused by generic Expo payload), success/error response envelopes, `sendToUser`, `recordReceipt()`, `UserNotificationController` inbox/read rules, and legacy FCM classes.
- Broadcast visibility and account isolation: one `user_notifications` parent (`type='all'`, `app_user_id=null`) is visible through `visibleNotifications()` to all users, including users with no registered device; `user_notification_reads` keeps per-user read state independent and never mutates shared `is_read`. Zero eligible devices yields `deliveries = []` with the inbox row still created; partial per-installation provider failures do not block other deliveries, and no exception is raised for zero-device or partial-failure cases.
- Focused offline validation: `php -l` PASS on both changed files; `git diff --check` PASS; source review confirms no `FirebaseNotificationService` reference in `NotificationController`. No runtime/DB verification — static checks are not proof of delivery or OS receipt.
- Limitations: each topic call creates a distinct broadcast parent (no dedupe across separate calls); provider ticket acceptance is not proof of OS delivery; receipt status is supplied externally, not polled; a user can receive both an inbox row and one push per active deliverable installation; delivery pre-check/selection separation does not apply here (all deliverable rows are selected once in `deliver()`), but an installation invalidated between selection and send is handled by the existing invalid-token path or recorded as an error.
- Owner manual UAT (existing integration environment, no data recreation): (1) with zero eligible devices, Dashboard **Push By Topic** → `"yamak-all"` + Title/Body → expect "Added Successfully", `{ notificationId }`, one `type='all'` / `app_user_id=null` inbox row visible to existing users including device-less accounts, all unread, zero delivery attempts, no FCM/topic send; (2) with at least one deliverable Android installation, send again → expect one push per deliverable installation and one delivery attempt per (notification, installation), with re-delivery of the same parent notification idempotent; separate Dashboard submissions intentionally create separate broadcast parents; (3) read one/all in one account → expect other accounts' badges/read state unchanged; (4) submit a topic other than `yamak-all` → expect 422 validation error, no inbox row or push; (5) with a mix of valid/stale installations, expect independent error records and invalid-token deactivation without failing the whole broadcast. Record Passed/Failed/Not Run with evidence.
- Pending follow-ups: iOS push setup and verification; App display name: Yamak (`YamakExpoNew/app.json` still `YamakExpoNew`). B7.5a Home Notification Bell: owner UAT Passed / closed 2026-12-22.

## B7 — Push By Topic Integration, Phase 1 source analysis (2026-12-22)

- Status: **SOURCE ANALYSIS COMPLETE; NO CODE, DB, SEND, REBUILD OR GIT CHANGES**. STOP before implementation; separate owner approval required. Full cross-repo analysis and recommendation in `YamakExpoNew/docs/PROJECT_PLAN.md`.
- Current backend path: `routes/api_dashboard.php` `POST /api/dashboard/v1/notifications/topics` (`auth:sanctum`, `api.area:dashboard`) → `app/Http/Controllers/Api/Dashboard/NotificationController.php::sendToTopic` (validates `topic` string max 255, `message.title` string max 255, `message.body` string, `message.data` nullable array) → `app/Services/FirebaseNotificationService.php::sendToTopic` (FCM HTTP v1 `{"message":{"topic":...}}`). Returns raw provider response; no DB writes, no dashboard authorization per topic, no allowlist.
- Dashboard producer: `yamak-dashboard/src/views/notifications/PushByTopic.vue` + `useNotification.js` (hardcoded `topic: "yamak-all"`, Title/Body only) → `notificationActions.js::pushNotificationsTopic`. Legacy `yamak-mobile` subscribed `yamak-all` via `@react-native-firebase/messaging`; `YamakExpoNew` has no topic subscription, so topic sends do not reach canonical Expo installations.
- Canonical reuse: `user_notifications` supports broadcasts via nullable `app_user_id` and `type='all'`, visible in `UserNotificationController::visibleNotifications()` (`type='all' OR app_user_id=user.id`); per-user `user_notification_reads` backs `mine`, `unread-count`, `mark-read`, `mark-all` without touching shared legacy `is_read`. `AppPushInstallation::scopeDeliverable()` defines the active/authorized audience; `UserNotificationDeliveryService::deliverToInstallation()` already provides idempotent per-installation Expo delivery with `notificationId` and invalid-token cleanup.
- KISS recommendation (Phase 2, pending approval): allowlist `yamak-all` in `sendToTopic`; create one `type='all'` `UserNotification` parent and fan out via `AppPushInstallation::scopeDeliverable()` through a minimal broadcast branch in `UserNotificationDeliveryService` reusing `deliverToInstallation()`; stop calling `FirebaseNotificationService::sendToTopic` on this path to prevent dual FCM+Expo delivery. No migration, new table/provider or client topic subscription.
- Key risks: duplicate delivery (FCM topic fan-out alongside Expo, multiple installations per user — one inbox row, one delivery attempt per installation), free-form `topic` with no per-topic authorization, account isolation (never mutate shared `is_read`; restrict audience via `scopeDeliverable()`), `message.data` accepted but unused by the generic Expo payload, no dedupe across separate calls (each creates a new parent ID).
- B7.5a Home Notification Bell owner UAT **Passed** / closed 2026-12-22 (owner-reported; Expo-only change in `YamakExpoNew/src/app/(app)/(drawer)/(tabs)/home.tsx`, no backend changes, no accepted test repeated here).
- Pending follow-ups: iOS push setup and verification; App display name: Yamak; Push By Topic live owner UAT (Phase 2 implemented above).

## B7.6e — Integrate Dashboard Push To User (2026-12-22)

- Status: **IMPLEMENTED / OWNER UAT PASSED (Android scope closed 2026-12-22)**. This bounded owner-approved task supersedes the earlier "do not resume B7.6e" stop gate for `app/Http/Controllers/Api/Dashboard/NotificationController.php::sendToUser` only. STOP after closure.
- Changed only `app/Http/Controllers/Api/Dashboard/NotificationController.php`: constructor injects `UserNotificationDeliveryService` (removing the unused direct `ExpoNotificationService` dependency); `sendToUser` checks `AppPushInstallation::query()->deliverable()->where('app_user_id', $user->id)->exists()` before calling `createAndDeliver()` with the submitted `notification.title` and `notification.body`.
- Missing or non-deliverable installations return HTTP 400 (`no deliverable push installation found in this user`) without creating a canonical inbox row. Success returns `{ success: true, data: { notificationId } }`; no token values are ever included in the response.
- Preserved unchanged: `POST /api/dashboard/v1/notifications/users` route and dashboard authorization, request validation/payload (`userId`, `notification.title`, `notification.body`, `notification.data`), `user not found` error, `RuntimeException` 500 error envelope, Dashboard UI/store, and `sendToTopic` (Push By Topic). Legacy `app_users.fcm_token` / `notification_token` columns are neither read nor written; no token duplication.
- Reused existing canonical persistence and delivery (`UserNotification`, `user_notification_deliveries`, `AppPushInstallation::scopeDeliverable()`, `ExpoNotificationService` generic push payload with `notificationId`); `UserNotificationDeliveryService` is unchanged. `notification.data` is still accepted for payload compatibility but is not forwarded; dashboard title/body are stored in `user_notifications`.
- Owner-confirmed prerequisites: Google Maps works, Notifications screen opens, and `Test App User` has one active Android installation with a nonempty Expo push token.
- Focused validation: `php -l` PASS and `git diff --check` PASS on the changed file. No database access, migrations, automated tests, real push sends, Expo/EAS build, production access, or Git staging/commit/push. Static checks do not establish runtime acceptance.
- Owner manual check outcome: **Passed** (owner UAT 2026-12-22) — Dashboard **Push To User**, Android push reception and inbox display, individual and **Mark All** read actions, unread badge updates, background push reception and notification tap navigation all confirmed. No accepted test was repeated here.
- Limitations: the deliverable pre-check and delivery selection are separate queries, so an installation invalidated between them can leave an inbox row with zero delivery attempts (durable inbox is intentional); provider ticket acceptance is not proof of OS delivery; receipt status is supplied externally, not polled.
- Explicitly pending follow-ups (not part of Android closure): iOS push setup and verification; App display name: Yamak; Push By Topic implementation and UAT (Phase 1 source analysis at top of plan). Home notification bell passed owner UAT and closed in B7.5a above.

## Owner acceptance and local Git checkpoint (2026-12-20)

The owner accepted the completed cleanup and documentation consolidation with all documented limitations. Only selective local cleanup/documentation commits are authorized for this checkpoint. Existing B7.6e/B7.6f application changes remain uncommitted and preserved; documentation records preserve their historical evidence without claiming application publication. No database access, migrations, seeders, automated tests, new tools/scripts/environments, push, merge, reset, deployment or EAS build. No verification runs are repeated for this checkpoint. Git index/diff, file-preservation and sensitive-content review only.

STOP after the local Git checkpoint for owner review. Cleanup acceptance does not authorize resuming B7.6e or any application feature work. Historical cleanup verification limitations below remain unchanged. Notion remains ChatGPT-managed.


Laravel backend serving dashboard, mobile and driver APIs. Existing B7 notification delivery work remains in the worktree.

Checkpoint staged review: imported historical documents contain existing trailing whitespace/blank-line warnings. Their history is preserved; this is a documentation limitation, not a runtime verification result. The earlier cleanup diff-check result covered tracked worktree diffs before these imports were staged. No automated tests or builds were repeated.

## Authoritative documentation

This is the sole authoritative repository plan. [Project context](PROJECT_CONTEXT.md) records verified implementation context. Feature plans in `tasks/`, manual guidance in `testing/`, decisions in `decisions/`, reports in `reports/` and historical records in `archive/` are supporting records; they do not independently authorize execution. Earlier next-step/testing commands are historical wherever superseded by this policy.

[Cross-repository cleanup and verification report](reports/CLEANUP_MANUAL_TESTING_REPORT.md).

## Permanent manual testing policy (owner approved 2026-12-20)

Configure Once - Populate Once - Reuse Everywhere. Owner-executed manual testing is the default. Reuse the permanent integration environment, existing synthetic accounts and existing data; never recreate or repopulate them per task. Do not generate or execute automated tests unless the owner explicitly requests them. Historical automated results remain evidence of their original runs only.

Agents must not connect to any database, read/query/change records, run SQL, migrations or seeders, restore/reset/create databases, or run commands that indirectly access a database. Preserve database configuration, credentials, migrations, seeders, safety guards and integration startup tools. No new environments, safety systems, tools, scripts or replacement testing infrastructure. If an operation requires database access, stop that operation and report the blocker.

Use only relevant lightweight syntax/static/build checks that cannot access databases. Do not run application/provider bootstrap, API probes, integration startup, native/EAS builds or install hooks for cleanup verification. Builds/static checks never establish runtime acceptance.

For each implemented feature, supply prerequisites, the existing test account (no credentials), numbered manual steps and expected results. Record the actual owner-reported outcome as Passed, Failed, Not Run or Blocked, with evidence and limitations. Never infer runtime success from source inspection. Existing accepted results must not be rerun or relabeled.

Preserve all B7.6e/B7.6f application work. Cleanup is owner-accepted with documented limitations. Only the selective local cleanup checkpoint is authorized; STOP afterward for owner review. No push, merge, deployment or EAS build; do not resume B7.6e. Notion remains ChatGPT-managed; this task does not update Notion.

## Cleanup verification (2026-12-20)

Completed: approved suites/mocks/scripts and Mockery dependencies removed; documentation consolidated. PHP syntax (14 files), Composer manifest/lock and protected-source checks Passed. Guard-linked PHPUnit/config/bootstrap/verification tools retained unchanged. No database/runtime verification performed. Documentation link audit: 87 relative links resolved across all five repositories; Git diff whitespace checks Passed in all five. No staging/commit/push/merge or database operations. Cleanup accepted with documented limitations; local Git checkpoint authorized; STOP afterward for owner review. B7.6e is not resumed.

## Current state and next step

- Cleanup and documentation consolidation: implemented; verification is recorded in the cleanup report.
- Owner/runtime acceptance: Not Run in this task. Historical feature statuses and limitations are preserved below/in linked records.
- B7.6e/B7.6f work: preserved; no runtime continuation authorized.
- Next step: STOP for owner review of the local cleanup checkpoint. No automatic feature work or database operations.

## Supporting records

- [B7 notification feature history](tasks/B7_NOTIFICATIONS_PROJECT_PLAN.md)
- [Permanent dataset reference](testing/YAMAK_TEST_DATA_REFERENCE.md) (historical account IDs; no fresh database verification)
- [Environment configuration history](testing/YAMAK_ENVIRONMENT_CONFIGURATION_PLAN.md)
- [Migration history](archive/migration/parent-epic-closure-status.md)
