# Project Context

## Local Git checkpoint and cross-project acceptance (2026-12-26)

- Owner authorized reviewed pending project changes and documentation to be committed locally on the existing `main` branches; this supersedes prior cleanup-only/no-commit gates for this checkpoint only. No push/merge/rebase/reset, branch deletion/change or B8 implementation.
- Backend canonical inbox/read receipts, importer preservation, push-installation lifecycle, delivery tracking and Dashboard user/topic integration saved in local implementation commit `6e35acfb3d7860b48ce1a285db005527727b24c2` (`feat(notifications): add canonical inbox and Expo push delivery`). Expo counterpart: `6b924ae93d14fb0ae272f2d616d91ca241614034`. Documentation is saved separately in the containing documentation commit. Migration source is committed without execution in this task.
- Cross-project B7.6f: **Completed — Owner Accepted (implementation only)**. iOS mocked tests **16/16 PASS** (existing evidence, not rerun); physical iPhone verification **Not Run**. **IOS-01 and IOS-02: Deferred**; **B8: Pending**, not started. Owner has a physical iPhone but no Apple Developer membership. Canonical details: `../../YamakExpoNew/docs/PROJECT_PLAN.md` and `PROJECT_CONTEXT.md`.
- Existing Expo TypeScript TS2322 at app-tabs.web.tsx(27,38) and absent ESLint CLI/config remain. Android owner acceptance unchanged; Push By Topic owner live UAT remains Not Run. This checkpoint grants no new runtime/deployment acceptance.
- All five Git repositories reviewed; Dashboard, Drivers and legacy Mobile clean with no pending changes. Explicit stage/content, sensitive-content and whitespace reviews Passed. Secrets, credentials, generated output and temporary files excluded; Expo debug.log remains untracked and unchanged. No source rewrite, database access, migration, tests, build, environment recreation or remote operation. STOP after local commit verification.

## B7 — Push By Topic Integration, Phase 2 implementation (2026-12-22)

- Status: **IMPLEMENTED / FOCUSED OFFLINE VALIDATION PASSED**; owner live UAT Not Run. STOP before live testing; no DB access, real push send, rebuild or Git history change.
- Changed only `app/Http/Controllers/Api/Dashboard/NotificationController.php` and `app/Services/UserNotificationDeliveryService.php`; Dashboard UI/store, route, auth, `{ topic, message }` payload, response envelope, `sendToUser` and `FirebaseNotificationService` untouched.
- `sendToTopic` allowlists `topic` to `yamak-all`, replaces `FirebaseNotificationService::sendToTopic` with `$this->delivery->createAndDeliver(null, [... 'type' => 'all'])`, and returns `{ notificationId }` (no dual FCM + Expo delivery).
- `createAndDeliver(?int $appUserId, ...)` creates one `user_notifications` parent (`type='all'`, `app_user_id=null`), visible to all users including device-less ones via `visibleNotifications()`, with independent `user_notification_reads` per user and no legacy `is_read` mutation. `deliver()` selects all `AppPushInstallation::scopeDeliverable()` installations for broadcasts and scopes personal notifications to their owner, reusing `deliverToInstallation()` unchanged (idempotency per notification+installation, error capture, invalid-token deactivation).
- Zero eligible devices → inbox row created with zero delivery attempts; partial failures → per-installation error records without aborting others. `php -l` PASS on both files, `git diff --check` PASS; static checks do not establish runtime delivery.
- Limitations: separate topic calls create separate broadcast parents; provider ticket acceptance is not OS delivery proof; receipt status supplied externally, not polled. Owner UAT steps in `PROJECT_PLAN.md`.
- Pending: iOS push setup and verification; App display name: Yamak. B7.5a Home Notification Bell: owner UAT Passed / closed 2026-12-22.

## B7 — Push By Topic Integration, Phase 1 source analysis (2026-12-22)

- Source-only analysis; no code, DB, send, rebuild or Git changes. STOP before implementation. Cross-repo details in `PROJECT_PLAN.md` and `YamakExpoNew/docs/PROJECT_PLAN.md`.
- `POST /api/dashboard/v1/notifications/topics` → `NotificationController::sendToTopic` → `FirebaseNotificationService::sendToTopic` (FCM topic fan-out), with Dashboard `PushByTopic.vue` hardcoded to `yamak-all`. No DB rows, topic allowlist or per-topic authorization; Expo installations never subscribed to FCM topics.
- Canonical broadcast support already exists: `user_notifications.type='all'` with nullable `app_user_id`, per-user `user_notification_reads`, and `UserNotificationController::visibleNotifications()`. Audience comes from `AppPushInstallation::scopeDeliverable()`; delivery reuses `UserNotificationDeliveryService::deliverToInstallation()` idempotency.
- KISS Phase 2 recommendation (pending owner approval): allowlist `yamak-all`, create one `type='all'` parent and fan out to deliverable installations via existing service, drop `sendToTopic` on this path to avoid dual FCM+Expo delivery. No migration, new table/provider or client topic subscription.
- B7.5a Home Notification Bell owner UAT **Passed** / closed 2026-12-22 (owner-reported; Expo-only change, no backend changes or accepted-test repeat).
- Pending: iOS push setup and verification; App display name: Yamak; Push By Topic live owner UAT (Phase 2 implemented above).

## B7.6e — Dashboard Push To User integration (2026-12-22)

- Owner-approved KISS integration: `app/Http/Controllers/Api/Dashboard/NotificationController.php::sendToUser` now uses `UserNotificationDeliveryService::createAndDeliver()` and canonical `AppPushInstallation::query()->deliverable()` instead of legacy `app_users.fcm_token` / `notification_token`.
- Missing or non-deliverable installations return HTTP 400 `no deliverable push installation found in this user`; success returns `{ notificationId }` with no token values. Route, dashboard authorization, request validation/payload, Dashboard UI and `sendToTopic` (Push By Topic) are unchanged. No legacy token columns read or written.
- Reuses canonical `user_notifications` persistence and `user_notification_deliveries` send attempts; the Expo payload remains the generic B7.6d payload with `notificationId`, while the dashboard title/body are stored in the inbox.
- Focused validation: `php -l` and `git diff --check` Passed. Owner UAT 2026-12-22 **Passed** through the existing Dashboard (Android push reception, inbox display, individual/Mark All read, unread badge, background push and tap navigation confirmed); no accepted test repeated here, and no database access, migrations, automated tests, real push sends by this task, builds, or Git history changes.
- Android scope closed 2026-12-22. Explicitly pending: iOS push setup and verification; App display name: Yamak; Push By Topic implementation and UAT (Phase 1 source analysis above). Home notification bell passed owner UAT and closed in B7.5a above.

## Cleanup acceptance checkpoint

2026-12-20: owner accepted cleanup/consolidation with documented limitations and authorized selective local cleanup/documentation commits only. Existing application work remains uncommitted. See [PROJECT_PLAN.md](PROJECT_PLAN.md) for the current checkpoint scope. STOP after the checkpoint for owner review; no B7.6e continuation, database access or automated testing.


## Project Name

yamak-backend

## Project Purpose and Tech Stack

Laravel 12 / PHP backend for dashboard, mobile and driver APIs. Routes and controllers remain in `routes/` and `app/`; migrations and seeders remain in `database/`. Authentication uses Laravel Sanctum. Database access is forbidden for this task.

## Important Decisions

Use [PROJECT_PLAN.md](PROJECT_PLAN.md) for the permanent owner-executed manual testing policy. Reuse existing integration configuration, accounts and data. Preserve database guards and configuration; do not access any database or run commands that indirectly do so.

## Current state and next step

- Cleanup and documentation consolidation: implemented; verification is recorded in the cleanup report.
- Owner/runtime acceptance: Not Run in this task. Historical feature statuses and limitations are preserved below/in linked records.
- B7.6e/B7.6f work: preserved; no runtime continuation authorized.
- Next step: owner review of cleanup results. STOP until acceptance; no automatic feature work or database operations.

## Latest Changes

- 2026-12-20: approved testing cleanup and documentation consolidation. Validation and limitations are recorded in the canonical plan-linked cleanup report. No runtime acceptance or deployment claimed.
