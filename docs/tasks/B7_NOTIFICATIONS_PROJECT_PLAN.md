# B7 Notifications Project Plan

> Supporting feature history. The [repository project plan](../PROJECT_PLAN.md) governs the current manual testing policy and cleanup stop gate. Earlier automated commands and next steps are historical, not execution authorization.


Date: 2026-12-13; latest record 2026-12-15. **B7.3-D.4 focused Backend rerun passed; B7.4 Expo source IMPLEMENTED / STATIC VALIDATION REVIEWED — database/HTTP/native-runtime validation NOT RUN.** Sections 1–13 retain B7.1 history; section14 is accepted design, sections15–18 record Backend implementation/test alignment, later records preserve the failed execution, correction and successful sequential rerun. Final visual approval and push architecture deferred.

Notion: https://app.notion.com/p/435504cf860e8115ae45e9d8abe0ac95 — ChatGPT-managed; no update made here.

## 1. Project overview

SCREEN-015 is the authenticated inbox. Inbox records/read state are separate from push transport. Findings below are local source evidence, not live API or device acceptance. Relevant current context, rebuild plan, environment plan, test-data plan/reference and DATA-03 evidence were reviewed. Later dated records supersede historical next-step text. No previous feature analysis repeated.

All repositories are on local main; no fetch/remote verification:

| Repository | Local HEAD | Initial worktree |
|---|---|---|
| Backend | 24285241a3909f5134cb073cc723f75ad9def9a0 | Clean |
| Legacy Mobile | 248da863e15c0ed24e28a5ad57e7dc4963953c90 | Clean |
| YamakExpoNew | 1466a008eae5db24420e9e91b97cb277fc7cdd80 | Context and rebuild plan modified; DATA changes preserved |
| Dashboard | 23f7c0d2ef4a0cf9bbfec61c6d758d04852a0198 | Clean |
| Drivers | 8ed3d19868a7fa9bb130841aed26b7bbd71b5222 | Clean |

Git ownership exceptions were command-local; no global configuration changed. Explicit task restrictions override AGENTS.md lint/typecheck and online documentation instructions here. No application changes, database, HTTP, Firebase, token issuance, delivery, installs, tests, builds or startup.

## 2. Legacy findings

Paths relative to yamak-mobile:

- `src/screens/NotificationsScreen.tsx`: mount GET user-notifications/mine via useFetchV2, expects responseData.list. ScrollView cards show title/body (two lines), static colored dot, app logo and **today's device date**, not createdAt. Index keys; Pressable has no onPress. No read mutation, details destination, mark-all, grouping, pagination or count.
- `src/navigations/DrawerNavigator.tsx` registers messages; ProfileStack registers Notifications. Profile ButtonSection and HeaderList bell navigate there. No unread badge integration found.
- `src/hooks/useFetchV2.ts` exposes loading/error/refetch; screen ignores them. Shared error store receives errors, while absent data and actual empty list both show NoContentFound/Go Home. No pull-to-refresh/focus refresh. EmptyNotificationsArea and commented useFetch are inactive.
- **Current backend mismatch:** makeApiCall returns HTTP response body; hook takes response.data; screen expects .list, whereas Laravel returns a flat data array. Source-confirmed mismatch, not runtime reproduced.
- No type rendering/business-event mapping; static dot is not tied to isRead.
- `src/helpers/AuthedReadyApp.tsx` actively invokes native Firebase hook after authentication: permissions, topic subscription, background/foreground/tap listeners; sends fcmToken through profile update. Async calls are not awaited by its synchronous try/catch; returned unsubscribe callbacks discarded.
- `src/notification/useNotification.ts`: global AsyncStorage token cache, native registration/getToken, iOS authorized/provisional handling, Android POST_NOTIFICATIONS request then token on grant. No explicit pre-33 branch or denial recovery. Foreground creates local notification on checkNotification channel; background and background/quit taps only log. No protected routing or inbox reconciliation. No token-refresh listener, token deletion, topic unsubscribe or account-scoped token cache found.
- `src/store/auth.store.ts` logout clears local user/token only. Device token remains, permitting old-account attachment. Remount can duplicate listeners.
- `src/hooks/useNotifications.ts` is **unused/incomplete Expo helper**: no callers found, Constants missing import, empty foreground callback, arbitrary data.url opening. Do not treat it as active behavior.
- Native Firebase messaging dependencies, Android google-services files, iOS dev/prod service plists and separate JS Firebase auth/firestore initialization exist. index.js sets an empty notification-settings handler. Configuration contents not copied; presence does not prove provisioning/delivery.

## 3. Backend findings

Paths relative to yamak-backend:

- `database/migrations/2026_05_20_090000_create_user_notifications_table.php` and `app/Models/UserNotification.php`: numeric ID, nullable owner FK/cascade delete, nullable title/body/description/type/expired_at, default false is_read, timestamps, soft deletes; type/read/expiry and owner+type indexes. No target ID, event identity or per-user broadcast receipt.
- `app/Http/Controllers/Api/Mobile/UserNotificationController.php::mine`: owner OR type=all, ascending ID, soft-deleted excluded; no expiration filter, pagination or unread filter.
- `app/Models/AppUser.php`: fcm_token, notification_token, notifications_enabled scalar fields on app_users. No dedicated device registration model/table found in relevant source. No installation ownership, platform, unique destination, refresh time or invalidation metadata.
- `app/Http/Controllers/Api/Dashboard/NotificationController.php`: synchronous manual user/topic sends. User send prefers FCM, otherwise Expo; no fallback after FCM failure, notifications_enabled check, inbox insert, receipt processing, invalidation or deduplication. RuntimeException caught; transport error coverage is not comprehensive.
- `FirebaseNotificationService`: HTTP v1 FCM, service-account OAuth signing and 50-minute cached access token, title/body/string data/APNs sound. No token cleanup/retry/outbox.
- `ExpoNotificationService`: token syntax check, title/body/data/sound, optional access token. No receipt polling/DeviceNotRegistered handling. Provider response is not proof of delivery.
- Producer search across app/routes found Mongo importer updateOrCreate by owner/title/type/expiry; this is not durable event deduplication. No runtime request-status-to-inbox producer found. RequestNotificationService concerns driver email; no external call site found despite historical comments. No app/Jobs or app/Notifications directory; send paths above do not dispatch jobs. Generic queue infrastructure does not establish push retry support.

## 4. Expo findings

Inspected src/api, hooks/auth/protected layout, notification references, package.json, app.json and app.config.ts. No notification API, hook, provider, route/screen, expo-notifications or Firebase messaging dependency found. expo-device exists but provides no notification lifecycle. Current Expo57 source/dependency record retained.

No Expo Firebase service file found; inspected app config has no googleServicesFile/notification plugin; dynamic config adds maps only. Map bell is explicitly inert onPress with accessibility label, no badge. No other active notification header action found.

Reuse `src/api/http-client.ts`, ApiError, theme, existing list/error/retry/back patterns, Expo Router protected routes and auth user.id/accessToken. AuthProvider restores SecureStore, signOut awaits local clearSession then clears memory; no remote push detach. Preserve onboarding gate and FavoritesProvider. Existing hooks demonstrate request-generation checks; new state must also mask previous-account data immediately and invalidate on owner/token changes. No new dependency approved.

## 5. Existing API contracts

Source only; no HTTP verification. routes/api.php includes mobile/dashboard route files under API prefix. AppServiceProvider success macro: `{success:true,message:<localized string>,data:<payload>,errors:null}`. Error macro: `{success:false,message:<string>,data:null,errors:<null or details>}`. Framework auth/validation handlers may differ; no universal error shape assumed.

| Operation | Confirmed support |
|---|---|
| Inbox list | GET `/api/mobile/v1/user-notifications/mine`; Sanctum Bearer + api.area:mobile/mobile token ability. No required parameters. Flat data array, ascending ID, owner OR type=all. No list/meta wrapper. |
| Individual detail/read | No mobile route found. List includes body/description, no destination metadata. |
| Mark one/all read | No mobile route found. isRead is data only. |
| Unread count | No mobile route found. Complete returned array can be counted with broadcast caveat. |
| Pagination | None; page/per_page not consumed. |
| Token register/replace/clear | PATCH `/api/mobile/v1/app-users/profile`, same auth; nullable strings fcmToken/notificationToken, nullable boolean notificationsEnabled. Omitted preserves, explicit null clears token. No dedicated lifecycle endpoint. |
| Push user | POST `/api/dashboard/v1/notifications/users`, Sanctum + dashboard ability. Required userId integer exists:app_users,id; notification.title string max255, notification.body string; notification.data nullable array. Missing tokens400; caught RuntimeException500; success data provider response. |
| Push topic | POST `/api/dashboard/v1/notifications/topics`, same dashboard auth. Required topic string max255; message.title string max255, message.body string; message.data nullable array. Success data provider response. |

List item: `{id:number,_id:string,title:string|null,body:string|null,userId:string|null,description:string|null,type:string|null,isRead:boolean,expiredAt:ISO8601|null,createdAt:ISO8601|null,updatedAt:ISO8601|null}`.

Profile PATCH returns AppUserController::appUserResource in success data, including token/preference fields alongside profile fields; not a registration receipt. Missing authentication normally401; insufficient mobile ability403. Identity comes from authenticated user, not client userId. EnsureApiArea itself checks ability without an AppUser class assertion. type=all denotes audience, not a business-event enum.

## 6. UI requirements and approval boundary

approve-ui contains all-vehicles/drawer/home/map/onboarding/profile/register/VehiclesDetails; **no dedicated approved SCREEN-015 reference found**. Reuse approved shared visual language, but notification-specific approval remains missing.

`docs/rebuild/new-ui/main/notifications/index.html` explicitly says PROPOSED — requires approval. Shows Back/Notifications/**Clear all**, unread dots/read check, title/body/relative times, demo empty bell and tabs. No grouping; loading/error/retry not specified there. Clear all is neither mark-all-as-read nor a supported delete operation. Demo events do not prove backend producers.

Proposed minimum for B7.2 approval: standalone protected inbox, Back/title, themed cards/neutral bell, real timestamps with safe missing-date fallback, data-driven read styling, distinct loading/empty/error/retry/refresh states. No invented grouping/type icons, clear/delete button or fourth tab. Profile entry and wiring existing Map bell are proposed placements. Unknown/null type neutral. No destination inferred from free text: remain nonactionable unless explicit trusted target metadata and authorization exist.

## 7. Functional gaps and permanent data

Existing API supports read-only display; persistent read changes, mark-all, destinations and accurate mutation-driven badges require new contracts. Broadcast read semantics, expiry policy, runtime producers and secure token lifecycle are missing.

DATA-03 evidence reused without database access: Ahmad Khaled6 owns rows1/2 (unread update/read completion), Omar Hassan7 owns row3 (unread completion), Mohammed Ali8 has none. All type=NULL, not broadcast. Enough for basic list/read-display/empty/isolation prerequisites. Integration remains yamak_integration_test; automated tests yamak_test_disposable. NULL device tokens and disabled push mean **inbox readiness does not prove delivery readiness**.

Additional coverage only if scope requires: broadcast receipts, expiry/missing-date edges, pagination volume, target metadata/invalid targets. Controlled fixtures require separate authority; no new permanent accounts needed. Push needs approved test device/provisioning/destinations and containment. No fixtures created or environment acceptance repeated.

## 8. FCM and token lifecycle

| Stage | Actual support/gap |
|---|---|
| Request/grant/deny | Legacy native permission request/token-on-grant; limited denial handling. Expo absent. Inbox must work without permission. |
| Acquire | Legacy global cached token; Expo absent. |
| Refresh/register | Profile PATCH can replace scalar token; legacy registers after auth, no refresh listener/coordinated failure handling. |
| Account switch | Same token may attach to multiple accounts; no server installation reassignment. |
| Logout | Local auth only; no detach/topic unsubscribe/listener cleanup. Offline detach safety absent. |
| Foreground | Legacy local notification/logging; no inbox synchronization. |
| Background/tap/quit | Logging only; no protected routing. OS delivery unverified. |
| Duplicates | No durable event ID, display dedupe or listener cleanup. Push currently creates no inbox record. |
| Invalid/expired | No destination invalidation/Expo receipts. Inbox expiry also not filtered. |

Conceptual candidates: retain native FCM with Expo-compatible native integration; Expo notifications with native device token/direct provider delivery; Expo push token with existing Expo relay service. Native FCM retains current sender intent but needs native configuration; relay adds intermediary and receipt lifecycle. Token namespaces must remain distinct. **No final push architecture/dependency approved.** Current SDK57 capabilities/configuration/native-build constraints must be verified from versioned official docs in a separately authorized task; no HTTP permitted here, so comparison is conceptual, not compatibility certification.

## 9. Security and privacy

- Shared broadcast is_read cannot safely represent each recipient. Never mark a shared row read globally. type=all can also expose attached owner ID/description; define public-field policy.
- Scalar token slots allow stale-account delivery, overwrite and multiple-account attachment. Server-side installation ownership/reassignment needed for robust isolation; any small registration table requires schema approval.
- Manual sender ignores notifications_enabled and prefers possibly stale FCM over Expo. Define opt-out/transport policy, never send both automatically.
- Profile serializer exposes destination tokens to the authenticated profile consumer; avoid logs/UI/storage copies. Dashboard routes show ability gating without additional notification permission/tenant enforcement.
- General topic must never carry private account data. Do not port unused arbitrary-URL opening. Allowlist targets, wait for auth/onboarding, refetch under current owner and reject stale-account taps.
- Do not reproduce legacy token/payload logs. Minimize lock-screen private content; sanitize provider failures. Local logout alone does not prove remote revocation.
- Inbox persistence/business success must survive transport failure. Retries must not duplicate records or turn completed business changes into failed requests.

## 10. Proposed minimal architecture

Inbox first, independent of push permissions: typed API adapter, small shared session-bound provider/hook for inbox and badge, protected `/notifications` outside tabs/Drawer. Reuse fetch/auth/theme/navigation conventions. Stable ID keys, no local authoritative read overrides. Current ascending order remains until explicit decision; newest-first is a proposal. Complete-array fetch/count is adequate for present dataset; pagination deferred unless required by volume.

For read actions approve owner-scoped idempotent mark-one/mark-all/count contracts first. Existing is_read can support targeted rows; broadcasts need per-user receipts or materialized recipient rows, an explicit schema decision. Preserve existing list response compatibility. No proposed endpoint is represented as existing.

Push later references canonical inbox ID and triggers refresh/navigation, never inserts a second client-side record. Backend producer creates once per event/recipient after successful business change; retries reuse identity. No new outbox/event framework without need. Clear/mask state on identity/token change; generation guards reject stale GET/mutation results. Confirmed writes reconcile then refresh with separate refresh-error handling. Taps verify ownership/target and use existing Request Details only when supported; otherwise inbox safely.

## 11. Task breakdown

| Task | Scope | Gate/dependency |
|---|---|---|
| B7.1 | Source analysis/docs | Complete |
| B7.2 | Decide read-only/read actions, broadcast/expiry/order, badge/placements, UI, target policy and push scope | Owner decision closure |
| B7.3 | Backend gaps only if required: safe read/count/broadcast storage/targets/producers | B7.2; separate schema/migration authority; skip for read-only slice |
| B7.4 | Typed API/session state/inbox states | Approved contracts/UI |
| B7.5 | Approved navigation and synchronized badge | B7.4/count semantics; preserve B6/tabs |
| B7.6 | Push architecture decision, then separately authorized integration | Versioned docs, dependency/provisioning and ownership decisions; independent inbox closure |
| B7.7 | Targeted static validation and controlled backend tests if changed | Separate authorization, known tooling limits; existing disposable DB only |
| B7.8 | Inbox runtime acceptance, separately contained push acceptance | Explicit HTTP/Android/token/write/delivery authority and existing execution-time guards; permanent dataset reused |
| B7.9 | Scoped Git closure | Separate staging/commit/push approval; retained runtime limitations |

Roadmap authorizes no execution. Inbox may close separately from push when approved.

## 12. Proposed acceptance criteria

Every scenario **Not Run**; source findings are not runtime passes.

| ID | Scenario | Status |
|---|---|---|
| N01 | Owned/approved broadcast list, stable ordering/IDs and actual timestamps | Not Run |
| N02 | Read display and approved idempotent read write persist; failure preserves truth | Not Run |
| N03 | Badge/list/count synchronize after refresh/read/mark-all, zero hidden/accessibility correct | Not Run |
| N04 | If pagination required: boundaries, no duplicates/missing rows, global unread count | Not Run |
| N05 | Mohammed empty, distinct loading, initial retry and failed refresh preserving rows | Not Run |
| N06 | Unknown/null type, missing/expired dates follow approved policy | Not Run |
| N07 | Valid target/auth/onboarding route correctly; missing/foreign/invalid target safe fallback | Not Run |
| N08 | Ahmad→Omar→Mohammed masks old data/count; foreign detail/read IDs denied without disclosure | Not Run |
| N09 | Slow refresh/write after account/token/logout cannot restore stale state | Not Run |
| N10 | Broadcast read/mark-all for one account never changes another account | Not Run |
| P01 | Request/grant/deny/revoke permissions safely; inbox works without permission | Not Run |
| P02 | Acquire/register/refresh correct token namespace under current auth, no sensitive logs | Not Run |
| P03 | Same-device account switch safely reassigns/detaches old ownership | Not Run |
| P04 | Online/offline logout, registration race and cleanup failure follow explicit safe policy | Not Run |
| P05 | Foreground/background/quit/tap behavior on approved build/device; listeners cleaned | Not Run |
| P06 | Repeated event/send/tap/callback cannot duplicate inbox records/display | Not Run |
| P07 | Invalid tokens/receipts clean only matching registration; opt-out respected, inbox survives failure | Not Run |
| P08 | Delivery only to explicitly approved test devices, no production/topic exposure; distinguish provider acceptance from observed delivery | Not Run |

Existing data supplies basic inbox prerequisites only; broadcasts, targets, mutations and push require approved scope/testing authority.

## 13. Current state and next step

**Ready for B7.2 decision review; not ready for implementation or push acceptance.** Resolve notification-specific UI, read/broadcast rules, ordering/expiry, placements and targets. Push compatibility/provisioning/token ownership remain separate blockers. No dependency or transport approved. B6 and DATA changes and B5.8/B5.9/ENV runtime/tooling limitations preserved. STOP after B7.1 report; no automatic implementation or Notion update.

## 14. B7.2 — Architecture and behavior decisions (2026-12-13)

**COMPLETE / DESIGN AND DOCUMENTATION ONLY.** B7.1 accepted by owner. ND-01–ND-08 are owner-approved requirements; the concrete schema/contracts below are the resulting implementation specification, not implemented functionality. This section supersedes earlier read-only/pagination-deferral/Profile-entry proposals and B7.1 next-step text. No permission for application edits, migrations or runtime actions is implied.

**Owner development-stage clarification (authoritative for B7 and future tasks):** YAMAK mobile is under development and has no production application release. Legacy Mobile is a functional reference, not a mandatory architectural/API contract. Prefer clean, simple improvements to existing contracts over parallel compatibility surfaces. Preserve permanent data, authorization, security and referential integrity; inspect actual Backend/dashboard/integration consumers before shared changes. This does not establish that production infrastructure or other consumers are absent. No destructive database operations authorized. Prior mandatory Legacy compatibility requirements are superseded, not merely deferred.

### 14.1 Decision closure

| Decision | Closed specification |
|---|---|
| ND-01 | Server inbox independent of push and OS permissions; no Firebase initialization or registration prerequisite. |
| ND-02 | One canonical per-user read relationship for personal and broadcast notifications; immutable known read timestamp, nullable historical timestamp. No dual runtime fallback. |
| ND-03 | Preserve original records/flags. Additively carry confirmed personal read state into the relationship without inventing event times; shared broadcast flags cannot identify readers. Legacy response compatibility is not required. |
| ND-04 | Improve existing mine into the canonical cursor listing; add only missing count/read-one/read-all operations. No parallel inbox endpoint, compatibility mode or detail endpoint. |
| ND-05 | Current records have no structured target: readable with no external navigation. Only future explicit allowlisted request identity can reuse existing owner-scoped Request Details. |
| ND-06 | One session-bound React Context using existing fetch/API patterns; server read/count authority; generation protection. |
| ND-07 | Map bell is initial entry; badge, cards, read styling, actual dates, mark-all, refresh, Load more, loading/empty/error/Retry. No new tab/Drawer/Profile entry. Functional layout authorized for planning; final visuals pending. |
| ND-08 | Push deferred; no library selection/install or sender/producer changes. |

### 14.2 Focused source confirmation

Rechecked UserNotification model/create migration, AppUser relation and B7.1 producer/import mapping; no structured request ID/destination exists. DATA-03 row descriptions are evidence of message purpose, not navigation identity. No database/raw private fixture access performed.

Mobile RequestController::index provides local `list`/`metaData`, perPage20/max50 and created_at DESC/id DESC conventions. Its show scopes app_user_id before lookup; Expo my-requests.tsx navigates `/my-requests/[id]` with string ID. UserCarController uses explicit AppUser guard and owner-scoped findOrFail; middleware EnsureApiArea checks token ability. These are the authorization precedents. Cursor continuation is a narrowly justified difference from existing offset pages: new inbox arrivals must not shift already loaded page boundaries.

Existing user-notifications/mine currently returns flat-array/raw is_read/ascending ID; that is a source fact, not a future compatibility constraint. No current route supplies read writes. Response macros and mobile route group remain as recorded in section 5. Relevant current context/rebuild B7.1 and DATA-03 sections were reviewed; B6 and all existing DATA content preserved.

Focused consumer review for this revision: Legacy NotificationsScreen calls mine and expects data.list (already mismatched to current source). Backend MobileParityTest asserts data.0/data.1 and count; ApiRouteRegistrationTest checks the GET route. These tests must be updated to the improved contract. No mine consumer found in inspected Dashboard or Drivers source; Expo has no notification API consumer yet. Dashboard notificationActions.js calls notifications/users and notifications/topics, matched by Backend Dashboard NotificationController; preserve those push contracts. AppUser serializer/profile token fields are shared and unchanged. SeedMongoDumpCommand imports isRead into is_read; it must be aligned with canonical personal read-state import if retained. Source inspection does not certify unknown integrations/deployments absent; recheck known consumers before implementation/publication, without restoring a hypothetical compatibility layer.

### 14.3 Exact proposed schema and compatibility

Add **user_notification_reads** only:

| Column / constraint | Specification |
|---|---|
| id | unsigned BIGINT auto-increment primary key (existing model convention) |
| user_notification_id | nonnull unsigned BIGINT FK → user_notifications.id, ON DELETE CASCADE |
| app_user_id | nonnull unsigned BIGINT FK → app_users.id, ON DELETE CASCADE |
| read_at | nullable timestamp, server UTC; actual first successful read time, null only for imported/preserved historical read state with unknown time |
| Unique | `(app_user_id, user_notification_id)`; prevents duplicates and supports user-first receipt lookup |
| Index | `(user_notification_id)` for FK/reverse relationship; no redundant separate app_user_id index |

No soft deletes, created_at or updated_at on receipts: model timestamps=false, read_at is the sole event time. Relationships: UserNotification::reads hasMany; AppUser::notificationReads hasMany; UserNotificationRead belongsTo notification and appUser. No per-user copy of notification content, device table or destination column in this inbox slice. Existing notification indexes remain; no speculative extra content indexes.

Canonical runtime rule: current user's relationship exists → isRead=true/readAt=stored timestamp (possibly null); otherwise unread/readAt=null. Never consult is_read in runtime list/count/mutations. Broadcast uses the same relationship, independently per user.

Proposed migration is additive: create table, then insert missing relationships for existing nonbroadcast (`type IS NULL OR type != 'all'`) rows with a valid owner FK and is_read=true, read_at=NULL. Include soft-deleted parents/users to preserve known state if later restored; normal visibility still excludes them. This copies a verified boolean state, not a fabricated historical read event. No notification record/flag update, deletion or timestamp substitution. Unique pair makes preservation insert idempotent; unexpected integrity errors must abort rather than be swallowed. Confirm actual existing schema/constraints and preservation counts during separately authorized execution. Existing DATA-03 personal read row remains read; unread rows remain unread.

No broadcast backfill/fan-out: shared true flag cannot identify readers, so broadcasts start unread for each user without an existing relationship. New real reads insert nonnull read_at; repeated reads preserve both known timestamps and historical null, never manufacture an original time. Keep is_read physically as preserved historical/import data for now, not a second runtime truth; no column-drop or historical flag overwrite in B7.3. Retained importer must transactionally add missing historical personal read relationships without erasing newer reads or creating broadcast receipts; no import execution authorized. No new runtime notification producer or push changes.

Rollback is forward-only: down() must throw before any schema/data change, following the existing data-preserving migration precedent. Removing the receipt table/history requires a separately reviewed data-preserving migration, never an automatic drop. Soft-deleting parent/user does not cascade a hard FK delete; queries must still enforce active visibility. No production/integration migration execution authorized by this plan.

### 14.4 Visibility, ordering and pagination

For every **new** endpoint: authenticated actual AppUser + Sanctum/mobile ability; reject other principal classes403 even if ability exists. Parent query excludes soft deletes and applies `(type='all' OR app_user_id=current user.id)` grouped before all other predicates. No client owner field accepted. Preserve existing visibility including expired rows: expired_at is informational, not a newly invented expiry/deletion rule. Ownerless nonbroadcast rows invisible; exact type='all' means broadcast.

Order `created_at DESC, id DESC`; nullable created_at explicitly sorted last. Normalize null to a fixed SQL minimum date only for cursor comparison, never fabricate displayed timestamps. Cursor is an opaque authenticated-encrypted Laravel Crypt payload containing version, current AppUser ID, snapshotId, last created_at/null and last ID. No dependency. Reject tampering, malformed shape, mismatched owner or invalid positive IDs422 with generic cursor error; no leaked plaintext/account values. Cursor provides continuation, not access authority; visibility always reapplied.

First page captures maximum **currently visible** notification ID (0 when none); all pages use `id <= snapshotId`, then strict tuple-less-than continuation. New rows with higher IDs wait for refresh; do not promise a fully historical database snapshot across requests. Late commits with lower IDs, edits to created_at/audience and deletions may change coverage; no duplicates among unchanged records because continuation is strict and UI also deduplicates IDs. Current slice has no source producer editing sort keys, but tests must document these boundaries. Refresh discards cursor/pages and starts anew. Do not add stored server snapshots or new infrastructure to conceal this limitation.

### 14.5 Exact revised mobile API contracts

Base `/api/mobile/v1/user-notifications`. All responses use existing success/error macros, except framework handlers retained for401/404/422 as inspected. JSON numeric counts/IDs, UTC ISO8601 dates/null; no raw DB/token/internal fields.

| Method/path | Input | Success `data` |
|---|---|---|
| GET `/mine` (existing route improved) | query perPage optional integer1–50, default20; cursor optional nonempty encrypted string max4096 | `{list:Notification[],metaData:{totalCount,currentCount,itemsPerPage,hasMore,nextCursor,snapshotId},unreadCount}` |
| GET `/unread-count` | no business parameters | `{unreadCount}` |
| PATCH `/{notification}/read` | positive decimal numeric path ID; empty JSON body | `{notification:Notification,unreadCount}` |
| PATCH `/read-all` | empty JSON body | `{markedCount,unreadCount}` |

Register static mine/unread-count/read-all paths before dynamic path; numeric route constraint. No parallel /inbox, flat-array fallback, API version split or compatibility flag. No page parameter or ambiguous page-number metadata: continuation uses nextCursor/null. Reject unsupported business query/body keys422, including owner/read timestamp/status injection; allow existing locale transport convention (trusted middleware attributes are not client body fields). Validate perPage strictly rather than silently coercing/capping invalid values; malformed numeric route IDs404; valid positive foreign/missing/deleted IDs indistinguishable404. No request-supplied readAt or boolean state.

Canonical Notification resource: `{id:number,title:string|null,body:string|null,description:string|null,type:string|null,isRead:boolean,readAt:ISO8601|null,expiredAt:ISO8601|null,createdAt:ISO8601|null,updatedAt:ISO8601|null,destination:null}`. Remove obsolete duplicate _id and unnecessary userId from this improved mobile resource; authenticated visibility is server-owned. No public owner leakage or dual serializer. All current destinations are null, without title/body parsing. Future structured targets require a separate justified contract, not a dormant schema added here.

metaData: totalCount=visible count within id snapshot at this request's database read view; currentCount=returned list length; itemsPerPage=requested limit; hasMore=one-more-row lookup result; nextCursor=encoded last returned tuple if hasMore, else null; snapshotId=first-page ceiling propagated unchanged. No count implies permission or read status. unreadCount always counts **all currently visible** effective-unread rows, including above snapshot, never only loaded pages. Therefore it may exceed unread items on screen. List/meta/count must be obtained in one coherent read transaction/view per response (do not rely on unspecified default isolation); no claim they remain frozen after response.

Success HTTP200 for all four, including empty list, no-op read and read-all zero. Errors:401 unauthenticated,403 wrong principal/ability,404 absent/foreign/deleted one-item target,422 bad business parameters/cursor,500 unexpected storage failure via existing handler, no provider error relabeling. Use existing response macro for intentional domain errors; retain bootstrap's actual framework error serialization for framework exceptions. Client ApiError must not assume all401 mean expiry. No notification-detail/delete/mark-unread route.

### 14.6 Mutation concurrency and counts

Serialize new inbox mutations for a user inside a DB transaction by locking that authenticated app_users row. This is narrowly scoped; never lock all recipients or shared broadcast read state. Recheck parent visibility under the mutation transaction; lock the one-item parent as needed to avoid deletion during its receipt insert. Avoid lock-order inversion: user then parent then receipt. Same-user operations wait; different-user receipts remain independent. Unique receipt constraint is the final insert-race guard; insert-ignore only uniqueness conflicts, never suppress FK/other storage errors. Timestamp from server once, existing receipt never overwritten.

For mark-all, capture the exact IDs currently visible AND unread (no current-user relationship) at a single selection statement after the user lock. Insert receipts for that fixed set only, in the same transaction, reusing one timestamp. Do not use merely max(id) as evidence that a row was visible at capture. Notifications arriving after capture are not marked by this operation, regardless of generated ID. Concurrent personal/broadcast rows therefore remain unread for the next refresh/count. markedCount=number of newly inserted receipts; preserved historical relationships already count as read. A retry is idempotent for the same records, but a new mark-all invocation can include subsequent arrivals. No claim of an identical response across independent invocations.

Mutation response count is a fresh coherent count in that transaction after its inserts; a notification committing after that read may make the response immediately stale. This is normal: server count is authoritative for its observation, not a forever-zero promise. UI serializes mutation/count reconciliation; any in-flight older list/count response cannot overwrite a newer operation. After success reconcile loaded rows from returned item or captured mark-all generation, then refresh list/count. Do not blindly mark a concurrently refreshed row read. On timeout outcome is unknown: no optimistic false success; safe retry or reconciliation. Failed transaction rolls back receipts/count success, no business/push side effects.

### 14.7 Shared Expo state and functional UI

Proposed one NotificationsProvider below authenticated/onboarding gating beside existing FavoritesProvider, never duplicate it per screen. State: session identity (user.id + token epoch, not persisted token copies), items by ID/ordered pages, unreadCount initially unknown, nextCursor, hasMore, initial/refresh/load-more flags, per-item/read-all pending state and separate read/count/list errors. No AsyncStorage/SecureStore notification cache or new dependency; existing auth storage behavior unchanged.

One typed API module; Context exports useNotifications and actions refresh/loadMore/markRead/markAllRead. Abort when supported plus owner/token/generation checks before every completion. Immediate render mask on session change; clear data/count/cursors/errors and invalidate operations on logout/unmount. One mutation in flight, serialized with refresh/load-more commits or invalidating prior requests; newer operation wins. Load more requires matching cursor/session/generation, appends unique IDs. Session storage failure preserves existing AuthProvider semantics; notifications must not invent a logout or display another account's cache.

Badge count fetched once on provider/session activation; list fetched on inbox entry. Refresh on inbox focus, pull-to-refresh and successful mutations; badge action itself fetches no push token. No continuous polling/app-state listener required in this slice; when no current count exists hide badge rather than display a fabricated zero, preserve last same-session confirmed count on transient error. Display1–99/99+ with accessible full count, hide zero. Re-entering inbox revalidates stale state.

Protected `/notifications`, opened by existing Map bell. Back follows existing route conventions with safe Home fallback on direct entry. No Profile entry, new bottom tab or Drawer change. Header Notifications + Mark all as read (disabled while pending, count unknown/zero or initial load); action never clears/deletes cards. Cards show title/body (no title parsing), actual createdAt localized through existing display conventions, safe missing-date omission, unread dot/weight plus accessible read label. Use neutral existing icon/theme, no fabricated event icon/grouping. Unread card press calls markRead; read card remains readable, no external destination. Body remains available without a detail API. Mutations do not reorder cards. Error shown inline with Retry, no success before server confirmation.

Initial loading distinct from empty; initial failure Retry; empty state after confirmed empty only; refresh failure retains same-session rows with retry; load-more failure retains pages and retries same cursor. Load more footer, no page-number jump. Mark-all failure preserves state with recovery; partial-success/refresh-failure reported separately. Source components/theme are reuse candidates, not approval of the proposed HTML. Functional layout is planning-authorized; dedicated final visual reference remains pending before claiming visual approval.

Navigation extension rule: only server-allowlisted structured `{type:'request',id:<positive ID>}` from a future approved contract could lead to `/my-requests/[id]`; authenticated owner-scoped GET `/api/mobile/v1/requests/{id}` verifies current access first. Foreign/missing target safely stays in inbox with neutral feedback; no arbitrary URL/route string, no trusting push data or old-session identity. Current destination=null means no request navigation requirement/blocker for this inbox implementation.

### 14.8 Proposed affected files and implementation sequence

Paths below are **proposed, not modified**:

| Slice | Proposed paths |
|---|---|
| B7.3-A schema/read foundation | Backend new timestamped `database/migrations/*_create_user_notification_reads_table.php` including additive personal-state preservation, `app/Models/UserNotificationRead.php`; relationships in UserNotification.php/AppUser.php; bounded alignment of SeedMongoDumpCommand.php historical read import |
| B7.3-B query/contract | Backend `routes/api_mobile.php`, `app/Http/Controllers/Api/Mobile/UserNotificationController.php`, new `app/Http/Resources/Mobile/UserNotificationResource.php` |
| B7.3-C writes/count | Same controller/models; private query helpers sufficient, no new service layer unless source complexity proves necessary |
| B7.3-D verification design | New `tests/Feature/MobileUserNotificationInboxTest.php`, existing ApiRouteRegistrationTest.php/MobileParityTest.php; owner/broadcast/race/data-preservation and canonical-contract cases; execution separately authorized |
| Expo foundation/UI | New `src/api/notifications.ts`, barrel api/index.ts; `src/notifications/notifications-context.tsx` and index.ts; protected layout, new `src/app/(app)/notifications.tsx`; existing Map screen only for entry/badge |
| Canonical docs | This plan, Expo PROJECT_CONTEXT.md and docs/rebuild/REBUILD-PLAN.md |

Sequence: B7.3-A additive schema/model/personal-state preservation and import alignment source → B7.3-B/C improve existing mine and add missing mutations/count → B7.3-D consumer-contract/test alignment and review/controlled verification when authorized → B7.4 session state/inbox functional layout → B7.5 Map/badge integration → approved visual review and targeted static validation → separately authorized runtime acceptance → explicitly authorized Git closure. B7.6 push remains independent/deferred. No new runtime producers, RequestNotificationService, Firebase/Expo senders, device fields, Legacy client implementation or test-environment changes. Import alignment preserves data semantics only. Migration source creation and actual application are distinct permissions; no execution on integration/disposable occurs automatically.

### 14.9 Specific acceptance matrix

All below **Not Run**. Supplements section12; replaces its optional-pagination/read-only assumptions. DATA-03 prerequisites reused: Ahmad6 rows1/2, Omar7 row3, Mohammed8 empty, integration/disposable unchanged. No new fixtures/DB access/environment acceptance. Future broadcast/concurrency/volume cases need separately authorized controlled test fixtures, not new permanent accounts.

| ID | Scenario / expected evidence | Status |
|---|---|---|
| D01 | Ahmad sees own + broadcast, never Omar; ownerless personal/deleted excluded | Not Run |
| D02 | Ahmad reads broadcast; Omar remains unread; unique per-user receipt | Not Run |
| D03 | Repeated/concurrent read inserts once, preserves first timestamp; no shared row write | Not Run |
| D04 | Additive preservation creates historical personal read relationships/readAt null, no invented time or original-row changes; broadcast true creates no recipient state; repeated preservation/import does not erase newer reads | Not Run |
| D05 | Mark-all affects captured visible unread set only; repeat without arrivals markedCount0 | Not Run |
| D06 | New/late-committing notification after capture remains unread, including lower-ID race; no false guaranteed zero | Not Run |
| D07 | Equal created_at sorted ID DESC; null last; cursor boundary strict/no duplicate IDs | Not Run |
| D08 | Insert above snapshot between pages excluded until refresh; delete/late-commit limitations documented; perPage1/20/50 and invalid limits/cursors | Not Run |
| D09 | Badge uses global server count, not loaded-page count; old response cannot overwrite newer read/count | Not Run |
| D10 | Missing auth401, wrong class/ability403, own/foreign/missing/deleted read IDs safe indistinguishable404 | Not Run |
| D11 | Current destination null readable; title/body ID-like text never routes; future valid/invalid/foreign target allowlist rule | Not Run |
| D12 | Ahmad→Omar→Mohammed and token replacement immediately mask old pages/count; late operations ignored | Not Run |
| D13 | Logout during list/read/count; storage failure follows existing auth behavior, no cross-account state | Not Run |
| D14 | Initial/refresh/load-more/read failures; transaction rollback, unknown timeout outcome, retry and post-success-refresh failure distinct | Not Run |
| D15 | Existing mine returns canonical list/metaData/count and receipt-based read state; MobileParity/route tests aligned, no parallel endpoint/legacy serializer; original notification data preserved; dashboard push contracts unchanged | Not Run |
| D16 | Expired rows retained consistently in new list/count/read/all, null dates safe, no fabricated timestamps | Not Run |
| D17 | Map entry/back/badge, mark-all, refresh/Load more/empty/loading/error/accessibility; no tab/Drawer/Profile expansion | Not Run |
| D18 | Inbox works with denied/absent push permission and no Firebase/token registration | Not Run |

### 14.10 Deferred push decisions, blockers and next step

Future push must decide installation ownership, token uniqueness/transport namespace, refresh, multiple devices, authenticated reassignment, online/offline logout, invalid-token cleanup, permissions, foreground/background/quit display and allowlisted tap navigation. Preserve existing FCM/Expo functionality; no library/architecture selection, sender changes or external messaging here.

No material schema/API ambiguity remains for the specified inbox slice. Final visual reference remains pending; it does not block B7.3 backend source work. Current lack of structured destinations intentionally yields readable nonnavigating records; producers/target extension deferred. Physical migration/runtime acceptance requires separate execution authorization and existing safety gates, not repeated environment acceptance. Push gaps do not block inbox backend design.

**Ready for separately authorized B7.3 implementation, starting schema/read-state source foundation and additive historical personal-state preservation.** Owner development-stage clarification supersedes mandatory Legacy compatibility for this and future tasks. No parallel inbox endpoint, dual read-state fallback or compatibility serializer is planned. Actual known tests/import consumers require the bounded alignment above; unknown integrations are not assumed absent. No implementation/migration/test execution started. Notion https://app.notion.com/p/435504cf860e81f5abc4fe01bfa65e83 remains ChatGPT-managed; no update made. STOP after reporting.

## 15. B7.3-A — Read-state schema and models (2026-12-13)

**IMPLEMENTED / STATIC SOURCE REVIEW COMPLETE. Migration/import/database/runtime verification NOT RUN.** B7.2 section14 is accepted. This later authorized source-only slice supersedes its implementation-not-started status only for the files below; runtime notification query remains unchanged.

### 15.1 Actual affected source files

Relative to yamak-backend:

1. `database/migrations/2026_12_13_000001_create_user_notification_reads_table.php` (new).
2. `app/Models/UserNotificationRead.php` (new).
3. `app/Models/UserNotification.php` (reads relationship only).
4. `app/Models/AppUser.php` (notificationReads relationship only).
5. `app/Console/Commands/SeedMongoDumpCommand.php` (notification historical-read alignment and receipt-specific cleanup safety gate).

Documentation: this plan, ../../../YamakExpoNew/docs/PROJECT_CONTEXT.md and docs/rebuild/REBUILD-PLAN.md. No Backend context file exists in the inspected source; approved existing canonical plan/context reused, no duplicate context created.

### 15.2 Migration/schema and preservation

Four columns: unsigned BIGINT auto-increment id PK; nonnull unsigned BIGINT user_notification_id/app_user_id; nullable TIMESTAMP read_at. No automatic timestamp/soft-delete columns. Unique `(app_user_id,user_notification_id)` and single user_notification_id index declared before both cascade-delete foreign keys, avoiding a redundant standalone app_user_id index. Parent source migrations `2026_05_20_040000_create_app_users_and_service_requests_tables.php` and `2026_05_20_090000_create_user_notifications_table.php` both use table->id(), compatible unsigned BIGINT. New filename sorts after both parents and existing2026_12_12 migration. Actual deployed column/index definitions NOT VERIFIED.

After schema creation, transaction wraps Query Builder insertUsing/select: inner join existing app_users (valid owner, including soft-deleted), is_read=true, grouped type NULL OR !=all, left anti-join existing receipt pair. No Eloquent soft-delete scopes; eligible deleted notifications/users included. Selects notification ID/owner/SQL NULL only. Inserts missing receipts, never updates existing receipts or parent flags/data. Anti-join plus unique pair provides idempotent preservation, including existing real timestamps. Plain insert, no insertOrIgnore, exception suppression or broad catch. Broadcast readers never inferred. Import and migration use the same SQL eligibility predicate/collation semantics.

Preservation statement is idempotent; the whole schema-creation up() is a normal once-only Laravel migration, not a silently resumable schema repair. MySQL DDL can persist even if subsequent preservation fails; failure propagates and requires separately reviewed recovery of that state before retry, not destructive rollback/recreation or bypass. No migration/schema call was executed here.

### 15.3 Model and import alignment

UserNotificationRead follows existing HasFactory/explicit fillable conventions, timestamps=false, read_at datetime cast; belongsTo notification with explicit user_notification_id FK and belongsTo AppUser. Parent hasMany reads/notificationReads use conventional FKs. No new repository/service. Existing parent fields/casts/auth/token behavior and relationships retained.

Private importUserNotifications remains within handle()'s existing encompassing DB transaction. It now resolves existing soft-deleted notifications with withTrashed()->updateOrCreate (does not restore them), checks eligible personal read using raw joined parents including deleted users, then firstOrCreate by unique pair with null only as creation default. Existing null or real read_at is never updated; incoming unread flags never remove a receipt. Missing/invalid-owner/broadcast records do not generate receipts. Existing broader importer content-update behavior is unchanged, not executed or newly authorized.

Installed Laravel12 Builder source reviewed: firstOrCreate/createOrFirst recovers only a unique-constraint race when the exact pair can be fetched; otherwise rethrows. FK/storage failures propagate to existing outer transaction rollback. Notification+receipt writes therefore succeed/fail together; database behavior remains unexecuted.

Receipt-specific cleanup guard added before existing cleanDatabase() disables foreign keys/truncates parents: populated user_notification_reads throws an explicit safety-gate exception. No receipt truncation added. This prevents the existing cleanup list from leaving preserved receipts pointing to truncated/reused parent IDs. Missing schema also fails rather than silently bypassing receipt protection; migration must precede importer use. Existing DatabaseSafety/force gates retained; no cleanup/import run. This scoped guard is not certification that concurrent cleanup is safe: future authorized import/migration must exclude concurrent writers; no importer/environment redesign here.

### 15.4 Rollback policy

down() unconditionally throws RuntimeException before any DB statement. No drop/delete/reset/parent modification. Matches2026_12_12 forward-only migration precedent and preserves unknown read history. Any future removal/reversal needs separately reviewed data-preserving source and execution authorization. Rollback NOT RUN. This refusal intentionally tightens earlier draft drop-table wording.

### 15.5 Static validation and preservation evidence

| Check | Result / evidence |
|---|---|
| Migration ordering / parent types | Passed source review; filename after both table->id parents; live schema Not Run |
| FK / unique / index coverage | Passed source review; matching unsigned types/cascade, composite user-first index and notification index only |
| Nullable history / soft-deleted inclusion | Passed source review; SQL NULL/raw Query Builder with valid-owner join |
| Personal preservation / broadcast isolation | Passed source review; is_read=true and grouped NULL/non-all predicate, no broadcast fan-out |
| Idempotency / existing timestamps | Passed source review; anti-join insert-only preservation and firstOrCreate defaults, unique pair |
| Import transaction / unexpected errors | Passed source review; existing outer transaction retained, no broad catches/ignored storage errors |
| Relationships / mass assignment | Passed source review; correct conventional/explicit FKs, fillable and datetime cast, no automatic timestamps |
| Rollback / cleanup | Passed source review; forward-only throw, populated-receipt cleanup refusal before FK disabling |
| Whitespace | git diff --check passed; new migration/model trailing-whitespace scans passed |
| Source scope | Backend started clean at main24285241a3909f5134cb073cc723f75ad9def9a0; only five source paths above changed/new. Explicit git diff --exit-code passed for routes/controllers/services/Support/config/tests/composer files. Expo src/package/config unchanged versus HEAD. |
| Existing documentation | Expo pre-existing B6/DATA/B7 text preserved as byte prefix; new checkpoint appended. Plan changes limited to current status/rollback policy and this checkpoint. |
| Migration/import/model database behavior | Not Run; no DB connection/bootstrap, migration/import execution, PHP execution, tests/builds or HTTP/native startup |

No claim of executed SQL, actual DB/index/constraint verification, migration success or runtime acceptance. No dependency/environment/source safety-guard changes outside the scoped importer receipt guard. No Git staging/commit/push.

### 15.6 Current state and next step

**Ready for separately authorized B7.3-B notification query/pagination source work.** The accepted canonical receipt-only runtime query is still future work; existing mine remains unchanged in this foundation slice. Count/read endpoints/resources, Expo state/screen/badge, push/producers/device lifecycle all untouched.

Future separately authorized verification must cover actual schema/index/FKs, additive migration data preservation (including soft-deleted/invalid-owner/broadcast cases), repeated preservation/import and timestamp retention, transaction failures, cleanup refusal and forward-only rollback refusal without data loss. Reuse yamak_integration_test/yamak_test_disposable and accepted DATA-03 accounts6/7/8; no new environment/accounts or repeated acceptance. No database/test data access or modifications performed now. B6/DATA and previous runtime/tooling limits retained. Notion https://app.notion.com/p/435504cf860e8100a8b7cc628c972c33 remains ChatGPT-managed; no update here. STOP after report; do not execute migration or start APIs.

## 16. B7.3-B — Canonical list and cursor pagination (2026-12-13)

**IMPLEMENTED / STATIC SOURCE REVIEW COMPLETE. All database/HTTP/runtime scenarios Not Run.** Section14 remains accepted design; source listing is now implemented, not a claim that the B7.3-A migration has executed. This checkpoint supersedes prior implementation-not-started wording for listing only.

### 16.1 Actual changed files and contract

Backend: `app/Http/Controllers/Api/Mobile/UserNotificationController.php` modified, `app/Http/Resources/Mobile/UserNotificationResource.php` new. Documentation: this plan and existing Expo PROJECT_CONTEXT.md/docs/rebuild/REBUILD-PLAN.md. Pre-existing five B7.3-A foundation paths retained unchanged by this task.

Existing GET `/api/mobile/v1/user-notifications/mine` only; route/middleware unchanged, no /inbox/compatibility/version split. Existing success macro wraps `{list,metaData,unreadCount}` in data. metaData exactly `{totalCount,currentCount,itemsPerPage,hasMore,nextCursor,snapshotId}`. totalCount is visible rows under ceiling, currentCount returned rows, unreadCount all currently visible rows without current-user receipt (including above ceiling).

Raw query parameters: perPage canonical decimal integer string1–50/default20 (no signs/decimals/padding/leading zero/whitespace coercion); cursor optional nonempty string max4096; existing locale lang=ar|en permitted. Unknown query keys (including userId/page/read flags), arrays/invalid limits and nonempty request bodies rejected422 through existing ValidationException handler. Raw QUERY_STRING is used deliberately so TrimStrings cannot normalize invalid input. No client-supplied identity or timestamps. PHP/Symfony normal query parsing semantics apply; no custom HTTP parser added.

### 16.2 Authorization, read query and resource

Existing auth:sanctum/api.area:mobile retained; handler also requires persisted AppUser principal, not trashed, status exactly active and tokenCan(mobile), otherwise403. Middleware handles missing auth401. Active status check is local to this notification endpoint, not a change to authentication globally.

One reusable private visible query: UserNotification soft-delete scope plus grouped type=all OR app_user_id=current user; expiry remains informational. LEFT JOIN user_notification_reads on notification ID AND current user ID. Unique receipt pair prevents row multiplication; no lazy/eager per-item relationship fetch. List/count/max all derive from clones of this same visibility query, with writer PDO forced on the selected connection.

Resource allowlist exactly id/title/body/description/type/isRead/readAt/expiredAt/createdAt/updatedAt/destination. Joined receipt ID determines isRead, not read_at nonnull and never old is_read. Joined read_at has a query-time datetime cast; historical null stays null. Dates use Carbon toJSON (UTC ISO8601) and source application timezone is UTC. destination always null. SQL selection excludes old read flags/owner IDs/token fields; receipt aliases never serialized as fields. No N+1, full model or relationship serialization. No destination inferred from content.

### 16.3 Cursor/security and continuation

Laravel Crypt::encryptString/decryptString over JSON with exact five-field shape: version1, integer userId bound to authenticated owner, positive snapshotId, positive last id<=snapshotId, createdAt raw SQL `Y-m-d H:i:s` or null. Current schema uses second-precision timestamps. Validation checks exact field count/presence/types/bounds, version/owner, timestamp lexical form and DateTime roundtrip. Tampered/decryption/malformed JSON/shape/date/foreign-user payloads produce generic cursor validation errors without decrypted values. Crypt configuration/internal storage failures are not mislabeled cursor errors. No raw cursor logging.

First page max visible ID (zero if empty); later pages keep encrypted ceiling. Strict continuation: for a dated cursor, timestamp less than boundary OR same timestamp/lower ID OR null timestamp; for a null cursor, null timestamp/lower ID only. Ordering explicitly nonnull before null, created_at DESC/id DESC. Separate null branch is equivalent to approved null-last sentinel comparison without inventing a fake timestamp or excluding real minimum-date values. Fetch limit perPage+1, return at most perPage, nextCursor only when extra row exists. No OFFSET or stored snapshots.

Refresh without cursor captures new ceiling; new higher IDs excluded from old pages, included in global unread count. Late commits below ceiling, deletes or edited sort/audience values can alter cross-request coverage; deterministic keyset continuation is not an immutable cross-request snapshot. These accepted limitations remain documented, not hidden behind extra infrastructure.

### 16.4 Coherent read strategy and compatibility limits

Source inspected: installed Laravel12 ManagesTransactions opens PDO beginTransaction without setting isolation; MySqlConnector applies session isolation only when config isolation_level supplied; current database.php supplies none and engine=null. Existing accepted environment evidence records MariaDB10.4.32; inspected local my.ini contains InnoDB settings and no isolation override, but file configuration is not live server/session/table proof. No DB/server metadata queries executed here.

Implementation uses existing configured user/default connection, requires driver mysql (current MariaDB uses this driver) and transactionLevel0, sets **next-transaction** isolation REPEATABLE READ, then Laravel transaction with default one attempt. Does not change global/session isolation defaults or environment configuration. PDO identity captured after isolation setting must still match on transaction entry, guarding Laravel's automatic begin-time reconnect. Laravel Connection source rethrows query errors inside a transaction rather than reconnecting/retrying them. No concurrent writes/locking reads are introduced.

Inside the transaction, one fixed scoped information_schema.tables query checks both notification tables are present/InnoDB; otherwise fail closed. Metadata check is endpoint compatibility enforcement, not repeated environment acceptance or a configuration change. Consistent nonlocking reads then obtain ceiling/total/page/global unread within one InnoDB repeatable-read view on one writer connection. Serialization also completes before transaction ends. Not merely assuming a generic transaction is sufficient.

No prior active transaction is accepted: nested transactions/savepoints cannot establish a new isolation/view. Unsupported driver, pre-existing transaction, lost begin-time connection or missing/non-InnoDB tables fail through existing500 handling instead of returning inconsistent success. This means a future test wrapping the entire endpoint in RefreshDatabase/DatabaseTransactions cannot silently validate the standalone transaction path; B7.3-D must explicitly address test transaction boundaries using the already accepted disposable environment. No test framework/environment change made now. No independent SQLite compatibility is claimed.

Live engine/privilege/isolation behavior and MariaDB SQL execution remain **Not Run**. Existing historical version evidence is not fresh verification. Before authorized runtime acceptance the B7.3-A schema must actually exist; this task did not apply it. Actual concurrent DDL/engine changes during requests are outside the fixed accepted schema premise; no engine/infra redesign introduced.

### 16.5 Static validation and efficiency

| Review | Result |
|---|---|
| Authentication/active principal/visibility | Passed source review; owner/broadcast grouping and soft-delete scope retained independently of cursor |
| Receipt read status/broadcast isolation | Passed source review; owner predicate in join, receipt existence including null read_at, no is_read fallback |
| Efficiency/N+1 | Passed source review; bounded limit51 maximum, one joined page query, fixed aggregate queries, no per-item SQL |
| Query budget | First page5 SELECTs: engine metadata, max, total, page, unread; continuation4 (no max), plus SET/transaction control and existing safety/auth queries. Query count independent of returned rows; execution plans/performance Not Run. |
| Order/nulls/pagination bounds | Passed source review; strict dated/null branches, stable ID tie, extra row, terminal cursor null |
| Cursor errors | Passed source review; encrypted owner/version/shape/bounds/date validation, no decrypted contents in errors |
| Consistent read | Passed source review of explicit RR/InnoDB/same-PDO guards; actual MariaDB behavior Not Run |
| Resource/envelope/errors | Passed source review; allowlist/UTC/null destination, existing macros and actual App Exceptions Handler401/403/422/500 paths retained |
| Whitespace/diffs | git diff --check and focused new-source whitespace/conflict-marker scans passed |
| Preservation | B7.3-A model/import/migration content retained; routes/tests/dashboard senders/services/config/dependencies and Expo src untouched. Existing B6/DATA/canonical document bytes retained as prefixes before appended checkpoint. |
| Tests/builds/HTTP/migrations/DB/import/native startup | Not Run — explicitly prohibited; no PHP/application bootstrap or query execution |

No source-confirmed unresolved listing defect identified after focused review. Supported runtime path intentionally requires independent mysql/InnoDB transaction; actual engine/access/isolation and test-harness compatibility require authorized verification, not an inferred pass. Existing MobileParityTest flat-array assertions are intentionally unchanged and now stale until B7.3-D; route registration remains unchanged. No tests were run or acceptance claimed.

### 16.6 Current state and next step

Ready for separately authorized **B7.3-C read mutations and standalone unread count** under accepted section14. Do not start them in this task. B7.3-A five-path source foundation preserved. Existing DATA-03 accounts6/7/8 and permanent yamak_integration_test/yamak_test_disposable remain; no new accounts/data/environment or repeated acceptance.

Future runtime criteria remain Not Run: active/wrong-principal/ability cases, own/foreign/broadcast/expired/deleted rows; historical null/real/no receipts; malformed/tampered/foreign/date cursors; page sizes1/20/50/errors; equal/null dates; inserts above ceiling/global unread; concurrent changes and consistent count/list observations; empty/terminal pages; engine/isolation/transaction guards and query count/resource serialization. No mutation/push/producer/token/Expo source, tests or dependency changes. Notion https://app.notion.com/p/435504cf860e8114a646c4067f2092d4 remains ChatGPT-managed; no update here. STOP after report.

## 17. B7.3-C — Read operations and standalone unread count (2026-12-13)

**IMPLEMENTED / STATIC SOURCE REVIEW COMPLETE. All database, migration, HTTP, automated and runtime verification Not Run.** Sections14.5–14.6 accepted. Earlier mutation-not-started statements are historical; only these three operations are added in this slice. No Expo implementation or test alignment begun.

### 17.1 Actual files and endpoint contracts

Backend modified: `app/Http/Controllers/Api/Mobile/UserNotificationController.php`, `routes/api_mobile.php`. Documentation modified: this plan, existing Expo PROJECT_CONTEXT.md and docs/rebuild/REBUILD-PLAN.md. No new service/repository or source files.

| Endpoint | HTTP200 success data |
|---|---|
| GET `/api/mobile/v1/user-notifications/unread-count` | `{unreadCount:number}` |
| PATCH `/api/mobile/v1/user-notifications/{notification}/read` | `{notification:<canonical UserNotificationResource>,unreadCount:number}` |
| PATCH `/api/mobile/v1/user-notifications/read-all` | `{markedCount:number,unreadCount:number}` |

Existing mobile Sanctum/api.area middleware and response macros retained. Static routes precede numeric dynamic read route. No parallel API/version/Legacy surface. GET mine unchanged. Query allows locale lang=ar|en only; page/cursor/owner/status/time/business fields rejected422. GET requires empty body; PATCH permits no body or an empty JSON object with JSON content type. Arrays/scalars/nonempty fields/form bodies/malformed JSON rejected422. Numeric path is constrained; handler further requires a positive PHP-representable integer (zero/overflow/noncanonical values404). No client read status/timestamp/identity accepted.

### 17.2 Authorization and visibility

New operations reuse the listing's active persisted/nondeleted AppUser + tokenCan(mobile) checks; missing authentication remains middleware401, invalid principal/ability/status403. Mutations then select the same app_users key FOR UPDATE under transaction, rechecking active status and Eloquent soft-delete scope after waiting for the lock; missing/deactivated/deleted identity403. No global auth contract or token lifecycle change.

Standalone count and mutation responses reuse existing visibleNotifications builder and current-user receipt join. Grouped `(type=all OR app_user_id=current user)` plus notification soft-delete scope throughout; expiration informational. Parent protection uses the same grouped rule without receipt join so no receipt lock is acquired before parent locks. Foreign/missing/deleted one-item IDs all yield indistinguishable404 under existing Handler; no unscoped resource binding/disclosure.

### 17.3 Read-one and mark-all implementation

Read-one: lock/revalidate user → shared-lock visible parent → FOR UPDATE matching current-user receipt → insert only if missing. New UTC server read_at; existing null/real timestamp never updated. Parent/model is_read/updated_at/content never written. Return canonical resource using receipt aliases/query-time datetime cast, then global count; resource contains no owner/device/internal fields and destination=null. Repeated/no-op read200 with original timestamp and latest observed count.

Mark-all: after user lock, **one nonlocking SELECT** captures exact visible unread IDs, ordered ascending. No max-ID approximation or later recapture. All captured parents then revalidated/shared-locked in stable ascending chunks of500 before any receipt locking/insertion. If a parent disappeared or changed out of visibility before protection, operation aborts/rolls back with existing unexpected-error handling rather than silently marking an inconsistent subset. After all parents protected, current receipt pairs locked in stable ID chunks, existing IDs subtracted, missing pairs bulk-inserted with one UTC timestamp for the entire operation. markedCount counts only successfully inserted rows. Repeat without arrivals returns0. No receipt updates/deletes, broadcast inference or shared notification mutation.

Receipt unique `(app_user_id,user_notification_id)` remains final duplicate guard. Plain insert only (boolean failure checked); no insertOrIgnore/upsert, foreign-key suppression or broad storage catch. Same-user new endpoints serialize; an independently writing importer/direct writer that does not participate in the user-lock protocol can still cause unique/deadlock failures, which propagate and roll back rather than overwrite state. Preserved historical receipts skip insertion regardless of null timestamp.

### 17.4 Isolation, consistency and concurrency boundaries

B7.3-B listing's REPEATABLE READ/PDO identity/InnoDB/outer-transaction refusal code is unchanged. New transaction helper applies only to new operations: mysql driver and transactionLevel0 required; **next-transaction** REPEATABLE READ for standalone count, **next-transaction READ COMMITTED for mutations**. No session/global/config/environment changes. Same writer PDO required after transaction start; engine metadata must identify notification tables as InnoDB and, for mutations, app_users too. Unsupported/missing schema/engine/outer transaction or begin-time PDO replacement fails closed.

READ COMMITTED is intentional: mark-all capture uses one statement read view, while final global count uses a fresh statement read view including own writes and post-capture arrivals already committed. Affected resource fields stay stable through user/parent/receipt locks; count is read after writes in the same transaction. Thus the one-item resource remains valid at the count observation without freezing the entire inbox at capture time. This does not weaken multi-query listing consistency, which still requires RR. Standalone count has one data aggregate within its RR transaction.

Lock order: authenticated user exclusive → **all** required notification parents shared, ascending → receipts exclusive/inserts, ascending. Shared parent locks prevent deletion/content/visibility changes during mutation while allowing different users to read the same broadcast parent without updating it. User row serialization is per account, not a global/broadcast lock. FK checks may block concurrent personal-notification inserts referencing the locked user; broadcast/new notifications can arrive independently. Only captured IDs are eligible for mark-all, including when later arrivals receive lower IDs. Late arrivals are never inserted by this invocation and remain unread, possibly visible in final count; commits after count require refresh. Response does not promise unreadCount0 forever.

Laravel transaction default is one attempt: no automatic capture-expanding/deadlock retries. Deadlocks, lock timeouts, unique/FK/storage errors and parent changes abort via existing500 handling; no false200 or authorization relabeling. Known notification access404 and identity403 remain separate. Any partial chunk insert rolls back with the transaction. Client timeout/connection loss at commit has unknown outcome; safe repeated read preserves receipts, repeated mark-all is a new capture and may include later arrivals. Authorized runtime acceptance must verify these MariaDB behaviors and limits; source inspection is not execution evidence.

Exact capture retains IDs in memory; locking/insertion statements bounded to500 IDs, but total capture/transaction duration grows with inbox volume. No queue/asynchronous mark-all, new infrastructure or speculative limits introduced. Existing outer-transaction refusal remains important for B7.3-D test-harness design; no test/environment redesign made here.

### 17.5 Static validation and source preservation

| Check | Result |
|---|---|
| Static route order/numeric constraint/auth group | Passed source review; three routes only, static before dynamic |
| Active principal/locked identity/visibility | Passed source review; consistent owner-or-all/deleted rules; expiration unchanged |
| Receipt-only count/read/isolation | Passed source review; existing current-user join reused; no is_read runtime fallback/shared flag write |
| Idempotency/timestamp/broadcast isolation | Passed source review; only missing pairs inserted; original null/real read_at retained |
| Mark-all capture/count | Passed source review; one exact capture, later IDs never added, actual insert count and fresh global count |
| Locking/transactions/errors | Passed source review; all parents before receipts, shared/exclusive order; explicit RC mutations/RR reads, same PDO/InnoDB/outer-tx guards; no swallowed storage errors |
| Whitespace | git diff --check and focused whitespace/conflict-marker scans passed |
| B7.3-A preservation | SHA256 before/after matched all five foundation source files (migration, three models, importer) |
| B7.3-B preservation | SHA256 before/after matched canonical resource and full mine/decodeCursor method text; visible query unchanged. No listing refactor or relaxed safeguards. |
| Other source | Explicit git diff --exit-code passed for tests/services/Support/dashboard controllers/config/dependencies and Expo src/config/dependencies. Route diff contains only four added lines for three new endpoints. |
| Documentation | Existing Expo B6/DATA/B7 text preserved as byte prefixes; only new checkpoint appended. Plan current status/checkpoint updated; prior evidence retained. |
| Database/HTTP/automated/runtime | Not Run — no PHP/bootstrap, queries/migrations/importer, tests/builds/native startup or network operations performed |

No independent database/index/engine/locking/isolation/runtime pass claimed. Existing test contract alignment deferred to B7.3-D; permanent DATA-03 evidence reused without querying/recreating data. No notification senders/producers/auth/token changes, dependencies, Git staging/commit/push or Notion update.

### 17.6 Current state and next step

**Ready for separately authorized B7.3-D automated test alignment and authorized verification planning/execution.** Existing accepted permanent yamak_integration_test/yamak_test_disposable and accounts6/7/8 retained; no new environment/accounts/repeated acceptance. Schema still requires separately authorized execution before runtime endpoints can work; this task did not execute B7.3-A migration.

Future scenarios all Not Run:401/403/wrong principal/active revalidation, own/broadcast/foreign/deleted/expired IDs; unknown/malformed payloads; no-receipt/real/null historical timestamps and repeated reads; concurrent same-user/broadcast isolation; mark-all capture/new arrivals/lower IDs/parent changes; uniqueness/FK/error rollback across chunks; fresh global count vs pagination; transaction/engine/PDO refusal and deadlock/timeout behavior. Preserve listing/cursor cases and source data. Notion https://app.notion.com/p/435504cf860e814d84fbeb68dbb6d6bb remains ChatGPT-managed; no update here. STOP; no automated execution or Expo implementation started.

## 18. B7.3-D — Backend test alignment and readiness (2026-12-13)

**PREPARED / STATIC REVIEW COMPLETE; all runtime outcomes Not Run.** Authoritative detailed inventory, traceability/expected results, lifecycle, deterministic barriers, guarded commands and remaining gaps: [B7_BACKEND_TEST_PLAN.md](../testing/B7_BACKEND_TEST_PLAN.md). Source-level B7.3-A/B/C acceptance retained; no application correction authorized/performed.

Actual test changes: new Backend `tests/Feature/MobileUserNotificationInboxTest.php` (39 methods, statically expected71 provider-expanded cases); MobileParityTest.php canonical notification list/meta/count assertions and exact fixture cleanup, preserving existing profile/car checks; ApiRouteRegistrationTest.php three route additions plus one focused action/auth/order/numeric/no-parallel-inbox test. Four proposed focused commands target74 total expected invocations (new suite71 plus aligned parity/new route/existing inventory one each). Counts not PHPUnit-discovered/executed yet.

Prepared coverage: exact schema/FK/indexes/models, migration preservation SQL/idempotency/deleted parents/personal-not-broadcast/unknown timestamp/original rows, unique/FK rejection/cascades/forward-only refusal; active/principal/ability/owner visibility; exact resource/envelope/UTC/no owner leak; page1/20/50/invalids/tied+null dates/strict cursor/malformed/tampered/foreign cursors/snapshot/global counts/no N+1; one/all read timestamps/idempotency/isolation/original rows/noops/invalid bodies;501-row chunks, injected post-second-insert rollback; deterministic after-capture arrival/lower-ID late commit/identity change/parent change. All assertions are prepared, not passing evidence.

Source-confirmed lifecycle correction to earlier hypothetical B7.3-B/C test concern: Tests\TestCase already has connectionsToTransact=[], so RefreshDatabase opens no outer transaction. No base/trait/guard change needed. New suite asserts level0, uses committed disposable fixtures, deletes only tracked own IDs, purges peer, and always invokes existing guard teardown. Existing guarded migrate:fresh remains the only proposed test schema setup and will reset **yamak_test_disposable** when separately authorized; never integration. No repeated environment acceptance/provisioning.

Migration metadata tests use actual migrated schema. Preservation test stubs only duplicate Schema::create while executing real up() preservation SQL twice against existing table; explicitly not full populated pre-migration lifecycle certification. down() test verifies actual refusal/no data loss, no destructive rollback. Full populated migration lifecycle remains separately scoped verification gap, not a fabricated pass.

Deterministic query barriers with same-process secondary SafeDatabaseManager connection use copied approved mysql config, named safety validation, actual disposable DB/six-field approved server checks and canonical parent lock ownership. No raw unguarded PDO/new DB/process-isolated PHPUnit. Late-commit case overlaps real transactions, but true simultaneous HTTP requests/lock waiting/duplicate insert races remain **CON01–04 Blocked / Not Run** because blocking single-threaded PDO and the process-owned canonical lock cannot safely schedule guard-owned workers. Sequential receipt/isolation checks are not concurrent-request coverage. Exact proposed later verification and four no-pipe composer test:guarded commands are in the test plan.

Static validation: PHP -l passed on all three test files (syntax only, no bootstrap); source/fixture/trait/guard compatibility reviewed; git diff --check and whitespace/conflict scans passed. SHA256 preservation verifies B7.3-A/B/C controller/routes/resource/models/importer/migration and test guard/base/bootstrap/config/runner unchanged. Existing B6/DATA/context text retained as byte prefixes before appended checkpoint. No database, migration/importer/PHPUnit/HTTP/build/native startup/Firebase/delivery or environment/Git publication actions.

**Ready for separately authorized guarded focused execution with documented limits.** All71 new cases and three aligned selections Not Run; CON01–04 and full populated migration lifecycle remain explicit gaps. Permanent integration dataset/accounts6/7/8 untouched; no new database/permanent accounts. Notion https://app.notion.com/p/435504cf860e81829e6eddF35b8d79cf remains ChatGPT-managed; no update here. STOP; do not run tests automatically or begin Expo implementation/product corrections.

## 19. B7.3-D.1 Guarded execution record (2026-12-15 18:32:26 +03:00)

- **Status:** STOPPED ON FIRST FAILING GROUP (Group A). Group B was unintentionally dispatched in parallel before Group A result was observed (operator sequencing error) and also failed; Groups C/D were refused by guard (exclusive lock held) and did not start PHPUnit. No application/test/guard/config corrections.
- **Runner/DB:** Existing composer test:guarded only. Approved disposable target yamak_test_disposable only. Post-run --verify-only --verify-db exit 0 confirmed actual disposable DB identity (yamak_test_disposable, KW0AALYASSIN:3306 MariaDB 10.4.32, table_count 43, safe manager/guard active). No integration/prod/yamakdb_prod_test access. No standalone migrations.
- **Group A** (MobileUserNotificationInboxTest.php): exit 1. 21 tests, 122 assertions, 1 failure, 0 errors/risky/skipped/incomplete. Failure: 	est_list_visibility_and_global_count_use_receipts_only expected 200 got 422 VALIDATION_ERROR "Unsupported notification parameters" (	ests/Feature/MobileUserNotificationInboxTest.php:250). Remaining 18 methods / 50 planned invocations Not Run.
- **Group B** (MobileParityTest --filter test_mobile_profile_user_cars_and_notifications): exit 1. 1 test, 16 assertions, 1 failure. Same 422 symptom (MobileParityTest.php:180). Unintended post-A execution.
- **Group C** (canonical route registration filter): exit 1 pre-gate, **Not Run** (exclusive lock held).
- **Group D** (mobile compatibility routes filter): exit 1 pre-gate, **Not Run** (exclusive lock held).
- **Totals:** 22 executed, 138 assertions, 2 failures. 52 planned invocations not run.
- **Evidence:** Guard gate passed for A/B; verify-only DB check passed; guard/runner/safety hashes unchanged; worktree unchanged by execution (same pre-existing B7 files). Lock acquirable after run.
- **Limitations preserved:** CON-01..04 blocked/not run; full populated migration lifecycle unverified; Android runtime/push delivery out of scope.
- **Next:** Evidence review/explicit scoped decision required before any correction. No rerun/correction/Expo implementation started.


## 10. B7.3-D.2 Root-cause diagnosis (2026-12-15, source-only, no runtime/tests/DB)

- **Confirmed root cause:** notification endpoints reject a non-empty request body as `Unsupported notification parameters`. Laravel test `getJson()` sends `CONTENT_TYPE: application/json`, `Accept: application/json`, and body `[]` (`json_encode([])`) even for GET requests with no data (`yamak-backend/vendor/laravel/framework/src/Illuminate/Foundation/Testing/Concerns/MakesHttpRequests.php:561-581`, esp. 565/580). Both failing tests call GET `getJson()` with no query params (`tests/Feature/MobileUserNotificationInboxTest.php:250`; `tests/Feature/MobileParityTest.php:179-180`).
- **Mine trigger (exact):** `UserNotificationController::mine()` parses raw `QUERY_STRING` and allows only `perPage,cursor,lang` (`app/Http/Controllers/Api/Mobile/UserNotificationController.php:27-31`); it throws `Unsupported notification parameters` when unsupported query keys exist **or** `$request->getContent() !== ''` (line 29). For the failing request, query keys are empty/allowed but body is `[]`, so line 29 rejects.
- **Same defect in other endpoints:** `unreadCount()` uses `validateOperationParameters()` (`:131-139` -> `:208-233`). `validateOperationParameters()` allows only `lang` query key (`:210-214`) then rejects any non-empty body except a PATCH+JSON empty object `{}` (`:216-232`). Therefore GET `unread-count` via `getJson()` (body `[]`) is also rejected by the same 422. `markRead()`/`markAllRead()` use the same validator (`:148`, `:175`) but current tests send PATCH empty JSON object `{}` via `patchEmpty()` (`tests/.../MobileUserNotificationInboxTest.php:704-713`), which is allowed by controller (`:221-226`); current PATCH test pattern is not affected.
- **Not locale/SetLocale:** `SetLocale` only reads `lang` query / `Accept-Language`, sets app locale and stores trusted `request->attributes['locale']`; it does not merge/replace query/body (`app/Http/Middleware/SetLocale.php:17-49`, esp. 24, 46). Kernel registers it in API group (`app/Http/Kernel.php:41-46`). Controller allowlists `lang` (`:28`, `:36`, `:211`, `:214`), so locale handling is not the rejected parameter.
- **Rejected parameter/origin:** no business query key is rejected; the rejected input is the non-empty JSON request body `[]` originating from Laravel `getJson()` test helper/default JSON request encoding. Error field reported as `parameters` is generic controller validation.
- **Contract assessment:** application validation is stricter than the approved contract and normal Laravel JSON GET usage. Approved contract allows `perPage,cursor,lang` and rejects unknown business parameters/body business input; it does not require rejecting an empty JSON `[]` GET body. Tests follow standard `getJson()` usage. This is an application-side validation mismatch (not a test-contract violation).
- **Smallest correct fix (proposed, not applied):** in `UserNotificationController`, centralize body/query validation so GET notification endpoints accept an empty body or harmless empty JSON container (`[]` or `{}`) with no keys, while still rejecting unknown query keys, malformed JSON, and any body containing business data. Keep PATCH mutation rule strict: allow only empty JSON object `{}`; continue rejecting `[]`, `null`, `true`, malformed JSON, and non-empty objects (preserves `test_mutations_reject_malformed_json_and_nonobject_bodies`). Apply same rule to `mine()` (remove/replace inline `$request->getContent() !== ''` rejection) and `validateOperationParameters()` used by unread-count/read/read-all.
- **Required regression tests after authorized fix:** rerun Group A then B/C/D sequentially. Existing prepared cases already cover the failing GET mine/getJson path, unread-count getJson path (`:255`, `:583`), mutation empty-object acceptance (`patchEmpty`), and PATCH rejection of `[]/null/true/{broken}` (`:591-600`). No test weakening; only app fix if authorized.


## 11. B7.3-D.3 Notification body-validation correction (2026-12-15, source-only)

- **Workspace/identity:** canonical backend `D:\AALYASSIN\Projects\work\YamakProject\yamak-backend`, git root `.../yamak-backend`, origin `https://github.com/ahmadkashami/yamak-backend.git`, branch `main`, HEAD `24285241a3909f5134cb073cc723f75ad9def9a0`. Uncommitted B7/DATA changes preserved (no reset/checkout/clean/stash). Mandatory lightweight verification performed.
- **Changed files (only):**
  - `yamak-backend/app/Http/Controllers/Api/Mobile/UserNotificationController.php`
  - `yamak-backend/tests/Feature/MobileUserNotificationInboxTest.php`
- **Implementation (minimal):** centralized in `UserNotificationController::validateNotificationBody(Request $request, bool $allowEmptyJsonArray)`, invoked from `mine()` and `validateOperationParameters()`. `mine()` now rejects unsupported query keys as before, then validates body via that helper (`allowEmptyJsonArray=true`). `validateOperationParameters()` keeps `lang`-only query allowlist + validation, then body via helper (`allowEmptyJsonArray = ! $request->isMethod('PATCH')`).
- **Body rules (implemented):** if raw body is empty (`''`) => allow. If not empty => `isJson()` must be true else 422 `parameters`/`Unsupported notification parameters.` (preserves prior behavior for non-JSON body content in practice). Decode with `json_decode(..., false, 8, JSON_THROW_ON_ERROR)` to preserve object/array identity; malformed JSON => 422. Allow empty decoded stdClass `{}` always when decodes to empty object. If `allowEmptyJsonArray` true, allow decoded empty PHP array `[]`. Otherwise reject any other decoded value (non-empty arrays/objects, `null`, scalars). Query validation unchanged; unknown business query params still 422 with same envelope/message.
- **GET behavior matrix (`mine`, `unread-count`):** absent body -> allow; `[]` (JSON) -> allow; `{}` (JSON) -> allow; `[1]`, `{"a":1}`, `null`, `"x"`, `1`, `true`, malformed JSON -> reject 422; non-JSON body with content -> reject 422 (via `isJson()` check) unless content is empty. Query: `lang` allowed where validated, unknown params still rejected.
- **PATCH behavior matrix (`/{notification}/read`, `/read-all`):** absent body -> allow; `{}` (JSON empty object) -> allow; `[]`, non-empty objects/arrays, `null`, scalars, malformed JSON -> reject 422 (preserves existing PATCH rejection tests). Query: `lang` only.
- **Regression tests added/reused:** added `test_get_notification_endpoints_accept_absent_and_empty_json_bodies()` (covers absent, `[]`, `{}` for `/mine` and `/unread-count`) and `test_get_notification_endpoints_reject_invalid_bodies_and_unsupported_query_parameters()` (covers invalid bodies + non-JSON body case + unknown query params for both GET endpoints). Preserved `test_mutations_reject_malformed_json_and_nonobject_bodies()` and existing PATCH `{}`/empty-body behavior. Other MobileUserNotificationInboxTest cases unchanged.
- **Revised expected test counts (static):** `MobileUserNotificationInboxTest.php` now has **41** test methods (was 39 in B7.3-D prep baseline; +2 GET body validation tests). Provider-expanded invocations computed from current providers: `operationPaths` 4, `pageSizes` 3, `invalidPageSizes` 11, `invalidListQueries` 8, `invalidMutationInputs` 5. With 7 provider-using methods, expanded invocations = (41-7)+4+4+4+3+11+8+5 = **73** (planned expectation until PHPUnit discovery). Group B/C/D unchanged (1 each). No runtime execution performed in this task.
- **Static validation:** `php -l` passed for `app/Http/Controllers/Api/Mobile/UserNotificationController.php`, `tests/Feature/MobileUserNotificationInboxTest.php`, `tests/Feature/MobileParityTest.php`. `git diff --check` passed for the two changed files. `git diff --stat`: controller +366/-28, inbox test +45/-4.
- **Preservation evidence (not modified in this task):** SetLocale middleware, authz, visibility/cursor/pagination, transaction isolation/locking, migrations/receipt models/history preservation, dashboard senders, env/guard test infra, Expo source unchanged. Guard/runner/safety hashes unchanged by this edit.
- **Runtime/DB:** no PHPUnit run, no DB access, no migrations/HTTP/build. Previous B7.3-D.1 execution history (`../reports/B7_BACKEND_TEST_EXECUTION_REPORT.md`) and B6/DATA docs preserved.


## 12. B7.3-D.4 Guarded sequential regression rerun (2026-12-15, executed)

- **Workspace/identity:** canonical backend `D:\AALYASSIN\Projects\work\YamakProject\yamak-backend`, git root `.../yamak-backend`, origin `https://github.com/ahmadkashami/yamak-backend.git`, branch `main`, HEAD `24285241a3909f5134cb073cc723f75ad9def9a0`. Uncommitted B7/DATA changes preserved; no reset/checkout/clean/stash. Correction markers confirmed: `validateNotificationBody()` at `UserNotificationController.php:220`; two new GET-body regression methods at `MobileUserNotificationInboxTest.php:591` and `:602`.
- **Execution rule followed:** four commands dispatched one at a time; each awaited completion, output read, exit code inspected, and passed before the next dispatch. No parallel batch, no retry, no suppression.
- **Group A:** `composer test:guarded -- --stop-on-failure tests/Feature/MobileUserNotificationInboxTest.php` -> exit 0, `OK (73 tests, 506 assertions)`, time 00:24.574, memory 60.00 MB. Actual 73 invocations matched static expectation; both new regression methods executed/passed. Expected `testing.ERROR` logs from intentional negative-path tests were present but PHPUnit reported no errors.
- **Group B:** `composer test:guarded -- --stop-on-failure --filter test_mobile_profile_user_cars_and_notifications tests/Feature/MobileParityTest.php` -> exit 0, `OK (1 test, 30 assertions)`, time 00:07.852.
- **Group C:** `composer test:guarded -- --stop-on-failure --filter test_notification_inbox_routes_use_mobile_auth_and_canonical_actions tests/Feature/ApiRouteRegistrationTest.php` -> exit 0, `OK (1 test, 20 assertions)`, time 00:00.517.
- **Group D:** `composer test:guarded -- --stop-on-failure --filter test_mobile_compatibility_routes_are_registered tests/Feature/ApiRouteRegistrationTest.php` -> exit 0, `OK (1 test, 27 assertions)`, time 00:00.485.
- **Totals:** 76 tests, 583 assertions, 0 failures/errors/risky/skipped/incomplete, 0 Not Run among A-D, exit codes all 0. Previously failing GET `/mine` paths now pass; GET absent/`[]`/`{}` accepted; invalid bodies and unknown query params rejected; PATCH body strictness preserved.
- **Database safety:** every gate passed with `database_target=yamak_test_disposable`; post-run `composer test:guarded -- --verify-only --verify-db` confirmed `actual_database=yamak_test_disposable`, server `KW0AALYASSIN:3306`, MariaDB `10.4.32-MariaDB`, `table_count=43`, `safe_database_manager=App\Support\SafeDatabaseManager`, effective safety intact. Canonical lock acquirable after final run. No protected/integration/production DB access.
- **Preservation:** no application/test/guard/env changes during D.4; SetLocale, SafeDatabaseManager, guarded runner, phpunit.xml confirmed unmodified; previous B7/DATA changes intact. `../reports/B7_BACKEND_TEST_EXECUTION_REPORT.md` preserved unchanged.
- **Artifacts:** created `../reports/B7_BACKEND_TEST_RERUN_REPORT.md`; Notion task `https://app.notion.com/p/437504cf860e818491a1f04e68273029` is ChatGPT-managed (no update here).
- **Limitations preserved:** CON-01..CON-04 remain Blocked/Not Run; full populated migration lifecycle, Android runtime acceptance, and push delivery remain separate/out of scope. Focused passing tests do not prove full concurrency or production readiness.
- **Recommended next step:** explicit scoped decision on blocked contention/populated-migration verification or close the focused backend test track. No automatic fixes or Expo work.

## B7.4 — Expo typed API, session-bound inbox state and protected screen (2026-12-15, source-only)

**IMPLEMENTED / STATIC VALIDATION REVIEWED. No HTTP, database, migration, Android/Expo startup, device token, Firebase, push delivery or Git publication.** Section14 remains the accepted authority; this record supersedes earlier "Expo implementation not started" wording for B7.4 only. Backend remained read-only. Notion `https://app.notion.com/p/437504cf860e8131bae4c152f789ad21` is ChatGPT-managed; no update made here.

### B7.4.1 Verified workspace and changed files

Canonical Expo root `D:\AALYASSIN\Projects\work\YamakProject\YamakExpoNew`, git root same, origin `https://github.com/ahmadkashami/YamakExpo.git`, branch `main`, recorded HEAD `1466a008eae5db24420e9e91b97cb277fc7cdd80`. Canonical Backend remained `yamak-backend` at HEAD `24285241a3909f5134cb073cc723f75ad9def9a0`. Pre-existing Expo document modifications (`PROJECT_CONTEXT.md`, `docs/rebuild/REBUILD-PLAN.md`) and all B7/DATA work were preserved; no reset/checkout/clean/stash.

New Expo source: `src/api/notifications.ts`, `src/notifications/notifications-context.tsx`, `src/notifications/index.ts`, `src/app/(app)/notifications.tsx`. Modified: `src/api/index.ts` (barrel export only), `src/app/(app)/_layout.tsx` (one provider wrapped under auth/onboarding gating), and the three canonical documents. No Map bell, drawer/tab/profile entry, auth guard, HTTP client, package manifest, dependency lock or native config was changed.

### B7.4.2 Typed API contract

One module wraps the existing `apiGet`/`apiPatch` client and existing `buildApiUrl`/auth-token behavior; no second fetch layer. It models the actual Backend macros and canonical resource: `NotificationsEnvelope<T>`, `UserNotification`, `NotificationsMetaData`, list data, count data, read-one data and read-all data. Calls are exactly `GET user-notifications/mine?perPage=20` (plus `cursor=<exact opaque server value>` only for continuation), `GET user-notifications/unread-count`, `PATCH user-notifications/{id}/read` and `PATCH user-notifications/read-all`. PATCH sends `{}` only. No offset/page parameter, Legacy fallback, parallel endpoint, client owner/read/timestamp/destination field or page-derived count.

`ApiError`/`http-client` behavior was reviewed first: no automatic 401 sign-out/refresh exists, sanitized backend messages are preserved, and the provider surfaces `ApiError` as a recoverable error without inventing "session expired" semantics. A successful HTTP envelope with `success:false`, missing `data` or incomplete fields is rejected locally before state changes.

### B7.4.3 Session-bound provider

`NotificationsProvider` derives `{userId, accessToken}` from `useAuth()` and mounts inside `(app)/_layout.tsx` below the auth/onboarding decision, outside `(drawer)`/`(tabs)`. `NotificationsSessionProvider` owns an operations ref plus a published snapshot. Snapshot state contains no access token: identity is an opaque session symbol derived from the current auth snapshot. A changed user, token or session generation remounts/resets operations, and the new-symbol comparison masks the previous account's rows, count, cursor, errors and flags during the observing render. Logout/unmount invalidates operations and clears rows/cursors/errors; no AsyncStorage/SecureStore notification cache or new state dependency exists.

Generation guards: refresh and confirmed mutations bump `generation`; an internal list sequence rejects older list pages, and a count sequence rejects older count observations. Every completion checks active session/session-object identity and the captured sequence before committing. Late logout/switch/token-replacement/newer-mutation responses cannot restore old state. No token copies are stored in notification state.

### B7.4.4 Pagination and mutations

Unread count is fetched once on provider/session activation; the inbox list is fetched on screen entry (first entry uses initial loading, re-entry validates by refresh). Refresh always starts from `cursor=null` and invalidates older work. Load more reuses only the exact current `metaData.nextCursor`, refuses overlap, deduplicates IDs while preserving first-seen order, and keeps existing rows/pages on failure. `hasMore` is server-provided; a null cursor is terminal. The global count is always server-provided from `/unread-count`, `/mine` or mutation responses, never counted from loaded rows.

Mutations are single-flight. No optimistic success: mark-one replaces only that loaded row from the returned canonical resource, preserves server `readAt` and order, and applies the server count. Mark-all applies the server count only; because the response carries `markedCount`/`unreadCount` and not IDs, it never guesses which loaded rows were in the server-captured set. After confirmed success, a follow-up authoritative list/count refresh runs; a failed follow-up refresh is reported separately from the already-confirmed mutation. Failure preserves prior read state and exposes a retry path; unknown outcomes remain safely retryable/idempotent on the server. `readAt:null` from history is never turned into a client timestamp.

### B7.4.5 Screen and boundary

`src/app/(app)/notifications.tsx` is a protected direct child route with Back/Home fallback, Notifications header, global unread count when known and positive, and Mark all disabled during unknown/zero count, initial/refresh/mutation work. Cards show actual title/body/description/createdAt, omit missing/unparsable dates, use data-driven unread/read indicators, keep the full body readable, and expose accessible labels/states. Unread cards mark only themselves read; read cards are nonnavigating readable views. No text is parsed into a destination. Pull-to-refresh, explicit Load more footer, distinct initial loading/empty/initial error+Retry/refresh error/load-more error/count error/mutation feedback and separate busy/disabled states are implemented with existing theme, `ApiErrorRow`, `BackIcon`, `FlatList`, insets and styles. No visible badge, Map wiring, profile/drawer/tab entry, delete/clear-all/mark-unread or final SCREEN-015 visual approval is claimed. B7.5 can consume `unreadCount` for the approved Map entry/badge.

### B7.4.6 Static validation and limits

- `npx tsc --noEmit`: exit 1 only for the known pre-existing baseline `src/components/app-tabs.web.tsx(27,38) TS2322`; no B7.4 diagnostic.
- Full `npm run lint` was attempted offline; Expo auto-generated an ESLint config and installed ESLint packages. Those generated manifest/lock/config changes were reverted before completion; no dependency/config change remains. Full-project lint still exits nonzero for pre-existing React-hook/ref findings in Map, Favorites, email OTP, home/map components and existing hooks; those were not modified here.
- Targeted ESLint on the six B7.4-touched source files with a temporary config (removed afterward) exited 0 with no findings.
- `git diff --check` reported no whitespace errors (only the existing LF→CRLF working-copy notice for `_layout.tsx`). `git status --short` shows only the two pre-existing documents plus the planned B7.4 source files.
- Not Run: HTTP requests, tests, database/migration work, Metro/Android/Expo startup, real device behavior, push permission/token/delivery, concurrent account switching and final visual approval. CON-01..CON-04 and the populated migration lifecycle remain blocked/deferred from B7.3; passing focused backend tests do not prove those or runtime acceptance.

## B7.3-D.6 — populated migration lifecycle attempt (2026-12-15, stopped on failure)

B7.4 source acceptance above is unchanged. Backend repository identity baseline remained `main` / `24285241a3909f5134cb073cc723f75ad9def9a0`; Expo remained `main` / `1466a008eae5db24420e9e91b97cb277fc7cdd80`. One focused guarded command was run on `yamak_test_disposable`; no integration/production access, guard/source correction, Expo change or Git publication occurred.

The focused test established the real pre-target disposable state with guarded `migrate:fresh` over byte-identical copies of the 22 earlier migrations, committed eight synthetic fixtures, and executed the actual canonical notification-read migration file through Laravel `migrate`. Schema, ledger, historical receipt, and exact original notification/user row comparisons passed. The run then stopped on its own composite fingerprint assertion because that fingerprint included the intentionally changed `receipt_table_exists` field (`1 test, 102 assertions, 1 failure`, exit 1). No retry or correction was made; duplicate/cascade, rollback refusal and post-migration endpoint checks were not reached.

Consequences: full populated migration lifecycle remains **not certified**; B7.3-D.5 concurrency feasibility is a separate review; integration migration remains unready and separately authorized. B7.5 is not started. Full evidence and cleanup/guard status are in `../reports/B7_POPULATED_MIGRATION_VERIFICATION_REPORT.md`; Notion `https://app.notion.com/p/437504cf860e810bbbdfe69b4538f973` is ChatGPT-managed and was not updated.

## B7.3-D.6.1 — fingerprint correction and successful guarded rerun (2026-12-15)

The D.6 failure report above is preserved. Source review confirmed the only changing fingerprint input was the expected `receipt_table_exists` transition; exact original row comparisons had passed. Only `tests/Feature/B7PopulatedMigrationLifecycleTest.php` was corrected: the invariant fingerprint now uses complete ordered original user/notification rows exclusively, while counts, absent/present table, ledger, schema, and historical receipts are separate assertions. PHP syntax and `git diff --check` passed; no application, migration, guard, existing-test, or Expo source changed.

One authorized guarded rerun targeted `yamak_test_disposable` and passed: exit 0, `OK (1 test, 150 assertions)`. It executed the actual canonical migration through Laravel `migrate`, verified 25 pre-target copies, schema/constraints, four historical null receipts, exact original row/count preservation with fingerprint `474287fa071ce04cf24e5c194a516b4629be5919b20a4fd57d5df2c72a91a067`, duplicate/cascade/rollback refusal, and receipt-only endpoint/count/isolation behavior. Fixture/temp cleanup and guard release evidence passed.

Full populated migration lifecycle is now accepted for the disposable environment. Integration migration remains separately authorized; CON-01..CON-04 remain Blocked/Not Run; B7.5 not started. Details: `../reports/B7_POPULATED_MIGRATION_RERUN_REPORT.md`. Notion `https://app.notion.com/p/437504cf860e815d9281f8d849fcb176` is ChatGPT-managed; no update made.

## B7.3-D.5 — concurrent-request feasibility review (2026-12-19)

- Source/documentation review complete: **C — Blocked under current environment and safety constraints**. CON-01..CON-04 remain **Blocked / Not Run**; no concurrency test implementation or execution.
- Accepted prior evidence reused without reruns: D.4 **76 tests / 583 assertions PASS** plus D.6.1 **1 test / 150 assertions PASS** = **77 successful tests / 733 assertions across separate accepted executions**. Populated disposable migration lifecycle accepted. Authoritative pre-target migration count **25**, correcting historical narrative **22**; original failure and success reports preserved.
- Exact scenarios: CON-01 same-user concurrent reads of one notification; CON-02 second same-user mutation blocks/resumes; CON-03 simultaneous different-user broadcast reads; CON-04 simultaneous unique receipt inserts. Existing peer callbacks prove coordinated transaction interleavings, not simultaneous kernel requests. Same-user endpoints serialize before insertion; CON-04 also requires a distinct database-level race, with no API-response claim for that probe.
- Blocking PDO prevents same-thread waiter/releaser progress; canonical flock/current-PID ownership rejects child connections. Installed Laravel process scheduling supplies no authorized worker participation or verified owner-death/session containment. No guard bypass or marker-based ownership proposed. A safe worker enhancement is not yet established as feasible (classification B not asserted).
- Candidate only: one real lock owner, supervised isolated kernel workers, independently verified connections/observer and bounded nonblocking barriers. Every connection must retain SafeDatabaseManager, approved server and exact disposable identity; worker death/quiescence and deterministic cleanup must be proven. No application source change required. Potential future guard/runner/test-support files are identified in the report, not authorized for editing.
- Current state / next step: source-only **B7.3-D.5.1 worker ownership and abnormal-exit containment design review**, separately authorized, before any implementation or experiments. Integration migration, Android/push acceptance and B7.5 remain separate. No DB, PHPUnit, HTTP, workers, migration, dependencies, Expo implementation or Git publication in D.5.
- Evidence: `../reports/B7_CONCURRENCY_FEASIBILITY_REPORT.md` (workspace root). Notion https://app.notion.com/p/437504cf860e81bca88cc6893c28b426 is ChatGPT-managed; no update made. STOP after reporting.

## B7.3-D.5.1 — worker ownership and crash containment review (2026-12-19)

- Bounded source-only review complete. **Recommendation B — Defer**: a safe solution requires worker admission, abnormal-exit containment and persistent fail-closed recovery beyond a small helper. This is the D.5.1 recommendation gate; prior D.5 feasibility **C** remains unchanged. CON-01..CON-04 remain **Blocked / Not Run**.
- Current guard requires actual current-process canonical flock ownership. Candidate workers need independently verified private-channel admission, fixed purpose, SafeDatabaseManager enforcement and per-PDO actual disposable/server identity; no inherited marker or fake owner. Installed Symfony stop/timeout/taskkill paths require a surviving parent; finally/destructors do not establish forced-parent-death containment. Native containment alone would not prove database-session rollback/quiescence before another run.
- Any future implementation would also need unresolved-run/fixture recovery state checked by all supported entry paths before new setup. Existing source supplies neither this gate nor verified crash containment; no new infrastructure/dependency/environment is recommended now. Estimated ordinary-path work is several days, with substantially larger uncertain crash/recovery work and ongoing shared-guard maintenance.
- Accepted evidence preserved without reruns: **76 tests / 583 assertions + 1 test / 150 assertions = 77 successful tests / 733 assertions across separate accepted executions**; populated disposable lifecycle accepted; **25** pre-target migrations authoritative; **B7.4 Expo source acceptance** and its documented limits retained. Previous failure/success/design reports unchanged.
- Current state / next task: owner decision on documented deferral with four concurrency limitations retained; no automatic further design or implementation. No final owner closure assumed. Integration migration and B7.5 remain separate and unauthorized here.
- Evidence: workspace-root `../reports/B7_CONCURRENCY_WORKER_DESIGN_REPORT.md`. Only this report and four canonical documents changed; no application/test/guard/runner/Expo implementation. Source/document checks only; runtime validation Not Run. No DB, PHPUnit, workers, HTTP, dependencies, environment change, staging/commit/push. Notion https://app.notion.com/p/43b504cf860e81b29b99e18c7f365533 is ChatGPT-managed; no update made. STOP.

## B7.3-E Phase 1 — integration receipt migration readiness (2026-12-19)

- Source review/runbook complete; **execution NOT READY / HOLD**, not applied. Owner accepted D.5.1 completion and **Recommendation B — Defer**. CON-01..CON-04 remain **Blocked / Not Run**; no concurrency infrastructure; existing guard/runner preserved.
- Accepted results retained: **77 successful tests / 733 assertions across separate executions** (76/583 focused plus 1/150 populated lifecycle); populated disposable lifecycle and **B7.4 Expo source implementation accepted**. Pre-target migration-copy correction remains **25**, not 22; no current integration counts inferred.
- Current candidate full SHA256: `C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A`. Accepted lifecycle report records only `C9C1DEF9...` and unchanged-source evidence; prefix matches, but strict historical byte-for-byte certification needs the retained full digest/archive. Migration source unchanged.
- Installed Laravel supports single-file `artisan migrate --env=integration --database=mysql --path=<exact canonical receipt migration file> --realpath --no-interaction`. Proposed only: existing integration guards prove actual DB name, not six-field identity on migration PDO. Disposable runner must never target integration. Old DATA-02 backup/migration scripts have obsolete assumptions and are not reusable as-is.
- Runbook specifies identity/ledger/table stop gates, read-only eligibility/schema/receipt queries, complete original-data fingerprints, fresh restricted backup/DPAPI verification and failure policy. No rollback, retry, ledger edit, restore or overwrite. Writer exclusion across backup/migration, actual migration-connection identity, historical full digest and current target-only backup/audit procedure remain unresolved. Reuse permanent `yamak_integration_test`; no reset/repopulation or environment re-acceptance.
- Current state / next step: owner resolution of bounded readiness gates, then separate explicit authorization for database reads, fresh backup, single migration and read-only verification. No automatic apply. Historical reports preserved; only new runbook and four canonical documents changed.
- Evidence: workspace-root `../reports/B7_INTEGRATION_MIGRATION_RUNBOOK.md`. Source/document checks only; DB/backup/migration/tests/runtime Not Run. No application/guard/runner/dependency/Expo/B7.5 changes or staging/commit/push. Notion https://app.notion.com/p/43b504cf860e8118abddcdba7bea72d9 is ChatGPT-managed; no update made. STOP.

## B7.3-E.1 — readiness gate resolution review (2026-12-19)

- Source/documentation review complete. **Recommendation B — A small additional correction or verification task is required. Migration remains HOLD.** This checkpoint updates the preceding E Phase 1 status without deleting historical decisions.
- Gate 1 **Execution-time verification required**: defined a single-owner maintenance procedure covering all HTTP/mobile/dashboard, queue/scheduler/CLI/direct-client writers and respawn launchers for baseline through post-checks. No service stopped or live writer inventory claimed; unknown/uncontrolled writers block apply.
- Gate 2 **Blocked** in current direct CLI: Laravel lost-connection retry can reconnect and invoke runQueryCallback without repeating beforeExecuting. Proposed smallest correction is a separately reviewed local-only fixed-target wrapper installing admission before providers can connect, comparing the actual migration PDO to approved server/database identity, pinning PDO and refusing reconnects, then invoking the normal exact-file migrator in the same process. No guard/migration/application change authorized or made; a separate artisan subprocess would lose the pinned-PDO proof.
- Gate 3 **Source-ready**, with mandatory execution-time checks: exact target-only fresh dump, private ACL/DPAPI/readback integrity, complete original-row multiset fingerprints/ledger/E snapshot and post-comparison/recovery procedure documented. Local execution adapter still needs separate preparation; old DATA-02 scripts/counts are not rerun. Restore remains unrehearsed.
- Gate 4 **Blocked** for independent historical certification: current full SHA256 `C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A`; bounded local report/Git/temp/text-history searches found no independent accepted-run full hash/archive. OpenCode SQLite history was not opened under no-database boundary; search is not exhaustive. Accepted abbreviated prefix is insufficient. Recover trusted evidence or separately authorize one current-source populated lifecycle revalidation with full pre/post source hashes/archive; no test executed here and no old history reconstructed.
- Next proposed task **B7.3-E.2**: separately authorize local adapter preparation/offline review for identity and target-only backup/audit; resolve provenance artifact or focused disposable revalidation separately. No adapter command invented or implemented. Owner-approved writer exclusion and all live checks still precede any apply authorization.
- Preserved: accepted concurrency deferral/CON-01..04 Blocked/Not Run; **77 successful tests / 733 assertions across separate executions**; populated lifecycle; authoritative **25** pre-target copies; **B7.4 source acceptance**; all prior source/guard/runner/reports/dirty work. Configure Once — Populate Once — Reuse Everywhere.
- Evidence: workspace-root `../reports/B7_INTEGRATION_MIGRATION_READINESS_REPORT.md`, with exact proposed sequence and four-gate matrix; runbook pre/post queries retained. Only report/runbook/four canonical docs updated. Source/file checks only; DB/backup/migration/PHPUnit/service/runtime Not Run. No application/guard/test/Expo/B7.5 implementation, new environment/dependency or staging/commit/push. Notion https://app.notion.com/p/43b504cf860e81959ec9d37a189998e8 is ChatGPT-managed; no update. STOP.

## B7.3-E.2 — adapter implementation stopped on offline failure (2026-12-19)

- **STOPPED / INCOMPLETE — offline validation FAILED; integration migration remains HOLD.** Owner explicitly required STOP on offline failure. No correction or retry, guarded lifecycle execution, current-source archival or integration operation followed the failure; subsequent edits record the failure only.
- Local unvalidated draft outside both repositories: `B7_INTEGRATION_LOCAL/adapter.php`, `safety.php`, `inspect.ps1`, `offline.php`, `../../../YamakExpoNew/docs/decisions/new-ui/README.md`. Fixed target/path/hash, proposed operator receipt/ACL gates, actual-PDO admission/pinning, reconnect/replacement/fallback refusal and normal single-file migrator dispatch implemented in draft form. Existing migration/test/guard/runner/business logic unchanged. Do not use the adapter for integration execution.
- Static checks passed: PHP syntax for three PHP files and PowerShell parsing for inspector. First plain-PHP offline execution exited **255**, `RuntimeException: evidence-directory`: synthetic temp directory retained a Windows short-path representation while evidence file path was resolved. No fix/retry. Full offline case-count/PASSED receipt absent; later PDO/manager/reconnect scenarios were not reached. Evidence: `B7_INTEGRATION_LOCAL/evidence/offline-validation.log` and `.exit.txt`.
- Complete pre-execution/current migration SHA256: `C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A`; final preservation comparison unchanged. This is not an after-lifecycle hash. No exact source archive/new accepted current-source baseline established; missing historical provenance not recovered.
- The one existing guarded lifecycle command was **Not Run**, conditional on offline success. No new tests/assertions/lifecycle cleanup result. Prior **77 successful tests / 733 assertions across separate executions**, populated lifecycle, **25** pre-target-copy correction, B7.4 source acceptance and concurrency deferral/CON-01..04 Blocked/Not Run preserved.
- Deferred final integration sequence remains: verify target/hash/authorization; exclude all writers; fresh restricted verified target-only backup and complete original fingerprints/ledger/E; verify and pin actual migration PDO; execute exact file once; verify schema/receipt/data preservation; owner-controlled safe resume. No live exclusion, backup integrity or integration PDO pass claimed.
- Next only with renewed authorization: correct canonical path handling and resume offline validation/review before any lifecycle command. No automatic implementation continuation. Source/document preservation checks only after stop; no database/backup/migration/PHPUnit/services/dependencies/environment/Expo/B7.5 or Git publication operations.
- Evidence: `../reports/B7_INTEGRATION_MIGRATION_ADAPTER_REPORT.md`; local README explicitly marks adapter not ready. Prior reports retained; runbook/four canonical docs append this stop. Notion https://app.notion.com/p/43b504cf860e81cb9b70e22a4d3712c2 is ChatGPT-managed; no update. STOP.

## B7.3-E.2.1 — Windows path correction and authorized rerun (2026-12-19)

- Path defect corrected locally; complete offline validation **PASS: 50 checks, native PHP exit 0**; exactly one unchanged guarded disposable lifecycle revalidation **PASS: 1 test / 150 assertions, exit 0**. No retry/second guarded command. Integration migration remains **HOLD**.
- Root cause: evidence file alone was realpath-resolved while the supplied directory retained its Windows 8.3 alias; case-sensitive textual comparison rejected equivalent paths. Both identities now use strict canonical resolution, case-insensitive separator-boundary containment and canonical file hashing. Relative/unresolved/ambiguous/ADS/traversal/link-ancestor paths are refused. Gate/run/migration paths share the policy. Inspector rejects reparse ancestors before child traversal. Source edits confined to B7_INTEGRATION_LOCAL/{safety.php,adapter.php,inspect.ps1,offline.php}; README updated.
- Attempts preserved under `B7_INTEGRATION_LOCAL/evidence/E2.1`: static 01 passed; offline 01 exited 255 on fixture creation; diagnostic PowerShell -File exited 1 because scripts are disabled; static 02 passed; offline 02 exited 0. No policy bypass/change. Actual short/long alias equivalence and existing Windows junction rejection passed. Native file-symlink creation denied by host permissions; new junction fixture creation unavailable, explicitly not passed. Original E.2 failure report/log/exit 255 unchanged.
- Full before/after/archive SHA256: `C9C1DEF92405FDAE3F163D5F6ABD5ECA601791A791766350147B85666A79820A`. Exact archive: `B7_INTEGRATION_LOCAL/evidence/E2.1/source/2026_12_13_000001_create_user_notification_reads_table.php`; source-before.json/source-after.json record complete hashes and byte equality. New verified current-source baseline, not recovered old historical provenance.
- Guarded run confirmed actual `yamak_test_disposable`, approved six-field identity and canonical lock owner PID 3688; 25 pre-target copies; exact 8-notification/3-user preservation/fingerprint match; schema/historical NULL receipts/duplicate/cascade/forward-only refusal/endpoints passed. Temporary lifecycle directory absent; unchanged teardown completed. Composer ownership warning did not prevent runner/test success; no Git config changes or second probe. No separate post-teardown database residue audit/lock-reacquire claim.
- Historical accepted **77 tests / 733 assertions across separate executions** retained; this additional revalidation **1 / 150** recorded separately. Populated lifecycle acceptance, authoritative **25** correction, B7.4 source acceptance, concurrency deferral and CON-01..04 Blocked/Not Run unchanged. Current-source lifecycle need not be repeated.
- Remaining blocker: adapter inspector uses Windows PowerShell -File, the mechanism observed blocked by host policy; inspector runtime/integration PDO not tested. Require owner-approved supported execution before relying on it; no bypass authorized. Then real writer exclusion, fresh target-only restricted backup/complete audit, actual migration PDO identity and post-preservation gates remain mandatory. No integration/source/production access, backup, service stop or integration apply occurred.
- Final integration sequence remains: resolve supported inspector execution; verify scope/target/hash/authorization; maintain full writer exclusion; verified fresh encrypted backup plus original fingerprints/ledger/E; verify/pin actual migration PDO; exact-file migrate once; schema/receipts/original preservation checks; owner-controlled normal-operation resume. No automatic migrate/rollback/repair/restore, staging/commit/push or Expo/B7.5 work.
- Evidence: `../reports/B7_INTEGRATION_MIGRATION_ADAPTER_RERUN_REPORT.md`. Runbook/four canonical docs and local README updated; earlier report/evidence/guards/runner/migration/lifecycle test and dirty source preserved. Notion https://app.notion.com/p/43b504cf860e81319550eaa16fb18ab4 is ChatGPT-managed; no update. STOP.

## B7.3-E.3 — authorized execution blocked at inspector policy gate (2026-12-19)

- Owner conditionally authorized the exact integration receipt migration. **Status BLOCKED; zero migration attempts.** This is E.3 execution paused for owner intervention, not another analysis task. No database access occurred before the stop.
- Read-only Windows PowerShell policy inspection exited 0 in both sandbox and normal owner contexts: effective **Restricted**, all five scopes Undefined. Inspector is NotSigned and its existing -File invocation cannot run under Restricted. No policy change/bypass, administrator elevation, adapter edit or repeated successful tests.
- Exact owner action and expected outputs are in `../reports/B7_INTEGRATION_MIGRATION_EXECUTION_REPORT.md`: normal Windows PowerShell as the owner, workspace root; if workstation policy permits reviewed local scripts, owner configures CurrentUser RemoteSigned (no admin/machine-wide/Bypass change), verifies effective policy and executes inspector listener mode with exit 0. If prohibited or failing, stop for approved policy support. Sandbox policy must not be altered. Resume same E.3 by rechecking inspector in normal owner context, then remaining mandatory gates; existing migration authorization remains conditional.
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
- Existing execution report updated with all attempts and measurements; historical reports retained. Evidence: `../reports/B7_INTEGRATION_MIGRATION_EXECUTION_REPORT.md` and E3/run-local receipts. No Git staging/commit/push, seeding, new environment/dependencies or B7.5. Notion remains ChatGPT-managed; no update. STOP.

### B7.3-E.3 restoration receipt (2026-12-19)

Owner confirmed Apache restarted and normal operations restored. Independently verified approved Apache PIDs 21216/26104 listening on ports 85/443 and approved MySQL PID 26484 still running; no application endpoint acceptance claimed. Failed run closed; gates.json archived byte-identically as gates.failed.json and old gate path removed, so ended maintenance evidence cannot be accidentally reused. Encrypted backup retained; plaintext/client temporaries absent. Final status remains **BLOCKED before migration dispatch; target ledger 0/table absent, original data/schema verified unchanged before writer release**. No adapter/migration retry. Future attempt requires explicit authorization and fresh maintenance/backup/audit; no new task created.

## B7.3-E.3.1 — pre-dispatch diagnosis and safe diagnostics (2026-12-19)

- **Historical failing predicate remains UNKNOWN**: original handler recorded only RuntimeException class and discarded gate/stage; absent reservation/framework output bounds the stop before dispatch but does not identify a predicate. Original E.3 execution report, archived failed receipt, encrypted backup and prior evidence preserved. No invented PDO/config/baseline cause; no DB/live replay.
- Local correction in B7_INTEGRATION_LOCAL: safety.php adds trusted gate IDs/expected conditions and allowlisted safe observations; adapter.php records execution stage, dispatch flag and structured failure JSON with exit 1. Known configuration fields, counts and match booleans can be observed without values/credentials. Unknown messages/stack traces/DSNs/private payloads withheld. A validated new run may retain failure.json; early closed/archive rejection never writes into old evidence.
- Explicit reuse rejection now requires gates.json and refuses result.json, run-closed.json, gates.failed.json or prior failure.json before inspector/bootstrap. This closes a proven receipt-state gap, **not claimed as the E.3 root cause**. Target/source/identity/pinning/reconnect/freshness/writer/backup/preservation gates remain unchanged and fail closed.
- New diagnostics-offline.php focused coverage; existing offline.php suite retained. Static attempt 01: four PHP syntax exits 0, inspector PowerShell parse errors 0. Complete existing offline attempt 01 **PASS: 50 checks / exit 0**. Focused diagnostics attempt 01 **PASS: 45 checks / exit 0**, including class-only information-loss reproduction, redaction, predicate observations, dispatch flag, invalid/archived/consumed receipt rejection through pure functions and early CLI handler. Synthetic fixtures only; zero DB connections/application kernel bootstraps; no real failed-receipt reuse. Historical runtime predicate not reproduced.
- Evidence: `../reports/B7_INTEGRATION_MIGRATION_FAILURE_DIAGNOSIS_REPORT.md`, local README and `B7_INTEGRATION_LOCAL/evidence/E3.1/`. Current-source archive and previous 77/733 plus separate E.2.1 1/150 remain historical, not rerun. CON-01..04 deferred, B7.4 source acceptance and 25-copy correction unchanged.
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
- Evidence: existing `../reports/B7_INTEGRATION_MIGRATION_EXECUTION_REPORT.md` section 9 and `B7_INTEGRATION_LOCAL/evidence/OWNER-NATIVE-POST-20261219T114427Z/verification.log` / `.exit.txt`. Existing plans/context/data reference updated; no source changes, new reports/tools, staging/commit/push. Notion remains ChatGPT-managed. STOP.

## B7.6 - Push Architecture Decision (2026-12-19, decision-only)

- **Status:** COMPLETED — OWNER ACCEPTED (2026-12-19, decision-only). No app code, dependency, config, credential, DB/migration, runtime test, external message, or Git operation performed.
- **Mandatory corrections (owner-required, apply to any future authorized implementation):**
  - **Atomic uniqueness of active push tokens:** enforce one active installation/token binding at a time (DB uniqueness/transactional upsert). Token collision/reassignment must atomically deactivate the previous active binding before/with the new active binding; no dual-active owners.
  - **Safe account reassignment, logout, session expiry, failed revocation:** reassignment binds installation to current authenticated user only. Local auth/push state clears promptly; server revocation is best effort. Unknown/deleted/expired server sessions are excluded by the deliverable scope. Offline local logout cannot invalidate a still-valid server session: its binding may remain deliverable until revoked, expired or safely reassigned. Retry only for the captured still-current session; never use a new session to revoke an old binding.
  - **Non-sensitive push payloads:** minimal non-PII payload only (kind, canonical 
otificationId, allowlisted 	argetType, optional numeric/internal 	argetId, timestamp). No message body/PII/secrets/tokens. Client fetches canonical inbox via authenticated API.
  - **Provider acceptance vs actual device delivery:** track separately (ccepted_by_provider/ticket vs receipt/result vs device-delivery/opened evidence). Expo/provider ticket acceptance is NOT proof of device delivery/display. Acceptance evidence must be labeled distinctly from runtime device evidence.
- **Scope reviewed:** B7 plan ND-08/§14.10, `YamakExpoNew` actual source/config (`package.json`, `app.json`, `app.config.ts`, no `eas.json`, no `google-services.json`), Laravel actual source (`AppUser`, `UserNotification*`, mobile inbox/read endpoints, dashboard `NotificationController`, `ExpoNotificationService`, `FirebaseNotificationService`, `config/services.php`, auth/profile controllers). Existing Firebase/Expo push code is dashboard-send-only legacy; no mobile registration endpoint, no mobile logout endpoint, no Expo push client dependency.
- **Official/version-compatible references (Expo SDK 57 / RN 0.86 / Expo project):** Expo push overview / what-you-need-to-know / send-notifications / FCM-credentials / SDK 57 notifications docs (`docs.expo.dev`, retrieved 2026-12-19). Key facts used: Expo Push Service accepts Expo push tokens and uses FCM/APNs under the hood; Android requires Firebase project + FCM V1 credentials uploaded to Expo/EAS for Expo Push delivery; `expo-notifications` supports `getExpoPushTokenAsync` (Expo token) and also `getDevicePushTokenAsync` (native FCM/APNs token) but direct-FCM path needs native Firebase/app config; push tokens can change and must be refreshed; notifications permission is OS-controlled; foreground handling is app-controlled.

### Decision table

| Topic | Decision | Rationale (KISS / least risk) |
|---|---|---|
| Transport architecture | **Recommend: `expo-notifications` client token registration + Expo Push Service via backend Expo sender path.** Do **not** adopt direct FCM client SDK / direct device-token FCM as primary path now. | Fits current Expo managed app (no Firebase native packages/files). Reuses existing `ExpoNotificationService`/config shape; avoids adding RN Firebase native integration, `google-services.json`/Gradle plugin wiring, and dual token ecosystems. Inbox remains canonical and transport-independent. |
| Existing Firebase direct sender | Keep as legacy/dashboard-only compatibility path for existing stored FCM tokens; **not** the B7.6 mobile architecture. Do not expand scope. | Preserves existing backend consumers/behavior (KISS, no regression). |
| Client library / compatibility | Planned client dep when authorized: `expo-notifications` (SDK 57 compatible, same Expo SDK line). No `@react-native-firebase/*`. Development build/EAS build required for real push; Expo Go not a push acceptance target. | Version-compatible with installed Expo 57. No native Firebase dependency explosion. |
| Backend sender | Reuse/extend `ExpoNotificationService` (Expo Push API v2) behind a mobile-push application service; keep dashboard `NotificationController` behavior intact. | Smallest delta; existing service already validates Expo token format and sends. |
| Token namespace | Canonical mobile push token = **Expo push token** (`ExponentPushToken[...]` / `ExpoPushToken[...]`). Treat `fcm_token`/`notification_token` on `app_users` as legacy dashboard fields; do not overload them for new mobile installation ownership. | Prevents ambiguous namespace collision with legacy dashboard tokens and existing direct-FCM branch. |
| Installation identity / ownership | Add dedicated **push installation** record (separately authorized schema): internal id, `app_user_id` nullable FK, `expo_push_token`, `platform`, `app_package`/app id, `device_installation_id` (client-generated stable UUID stored in SecureStore), `permission_state` (granted/denied/undetermined/provisional as applicable), `is_active`, `last_registered_at`, `last_seen_at`, `last_error_code`, `invalidated_at` timestamps. Unique by `device_installation_id`; token indexed/unique as policy allows. | Solves reassignment/multi-device/logout/invalid-token safely; current single columns on `app_users` cannot represent installations. |
| Registration | Mobile registers only after explicit authenticated session and permission grant; send device_installation_id + expo token + platform/app metadata to new authenticated endpoint. Upsert by device_installation_id; attach current user; mark active. | No registration before auth/permission; no client-supplied owner id beyond auth. |
| Refresh / reassignment | On app start/auth restore (authenticated), permission change, or token change listener: re-register same device_installation_id. If token moves to another user/device record, deactivate previous owner binding for that installation and bind to current authenticated user only. | Handles token rotation and account switching without cross-account leakage. |
| Logout / auth loss | Clear local auth promptly; start a captured-session best-effort revoke with a 3-second abort bound without awaiting network completion. Server revoke requires both account and bound Sanctum token. On 401/session clear, discard local push state. | An obsolete revoke cannot deactivate a newer session binding. Offline local logout alone cannot guarantee server revocation. |
| Invalid-token cleanup | Process Expo push tickets/receipts; on `DeviceNotRegistered` / equivalent fatal token errors mark installation inactive and stop retrying that token. Keep inbox records untouched. | Required by Expo docs; avoids stale-token loop. |
| Permission handling | OS permission prompt only at explicit user action/approved onboarding moment (not on cold start). Denial/undetermined = no push registration; inbox continues fully. Provide in-app status only; never claim OS push enabled from inbox state. | Preserves ND-08 inbox independence and least surprise. |
| Foreground behavior | Foreground: do not create duplicate local inbox record from push payload; show OS/in-app banner only per approved UX; tapping/receiving triggers inbox refresh/reconciliation by canonical notification id when present. | Canonical inbox is server-owned; push is transport only. |
| Background/terminated/tap | Background/terminated: OS displays notification. Tap opens app and routes only through allowlisted route map (`/notifications` default; `/my-requests/{id}` only for validated owned request target). Unknown/missing target => inbox. No arbitrary URL/navigation. | Meets ND-08 safe tap routing and preserves isolation. |
| Delivery receipts / duplicate prevention | Backend stores/records provider ticket/receipt outcome per send attempt where feasible; dedupe by canonical business event + recipient + notification/inbox id (idempotency key). Client ignores duplicate deliveries by canonical notification id; inbox refresh is source of truth. | Prevents duplicate inbox rows / duplicate user-visible effects. |
| Credential / test-device containment | Use separate Firebase project/FCM credentials for dev/test; Expo credentials stored in Expo/EAS project secrets/credentials, never in repo. Test sends only to explicitly allowlisted test installations/users/devices; no broadcast to real users. No credentials added now. | Safe containment; no secret leakage. |
| Payload contract | Minimal data payload: `kind`, `notificationId` (canonical inbox id when available), `targetType` (`notifications`|`request`), `targetId` (optional), `sentAt`. No secrets/PII beyond necessary identifiers. | Supports tap routing + idempotent refresh without coupling transport to inbox schema. |

### Minimal integration plan (separately authorized phases)

1. **B7.6a (decision accepted):** no code; confirm test Firebase project/EAS project ownership and credential custody (owner action).
2. **B7.6b (schema/auth contract, separately authorized):** add push-installation table/migration + model/service; add authenticated register/unregister endpoints; preserve existing `app_users` legacy fields; no dashboard behavior change.
3. **B7.6c (Expo client, separately authorized):** add `expo-notifications` + minimal registration service/hook gated by auth+permission+explicit trigger; store device_installation_id in SecureStore; wire logout cleanup; no inbox behavior change.
4. **B7.6d (send path, separately authorized):** create inbox notification first (canonical), then attempt Expo push to active installations; record ticket/receipt; cleanup invalid tokens.
5. **B7.6e (controlled runtime acceptance):** dev build + explicit test devices only; verify P01–P08 with evidence; no production broadcast.

### Limitations / blockers (must remain explicit)

- No Expo push dependency/config/credentials present now; no EAS config in repo; no `google-services.json`; no real push runtime evidence.
- Current `app_users.notification_token` / `fcm_token` are legacy/shared ambiguous fields and currently client-updatable via profile endpoint; safe installation ownership requires new schema/contract (separately authorized).
- No mobile logout API; current logout is local session clear only, so server-side installation revocation requires new endpoint/flow.
- Dashboard send path creates no inbox row and uses legacy token fields; production/event-driven producer is still undefined (ND-08 item 1).
- Direct FCM remains possible later but higher complexity for this Expo-managed codebase; not recommended now.
- B7.6 does **not** authorize implementation, migration, credential setup, device tests, or Git operations.

## B7.5 - Map Notification Action & Unread Badge (2026-12-19)

- **Scope confirmation (no discrepancy):** matches approved B7.5/ND-07/14.7/14.8 scope. Map bell is the initial entry only; unread badge uses existing shared notification state/count; no new tab/Drawer/Profile entry, no push, no backend/API/schema/migration/test changes, no dependency/native config changes.
- **Implementation (Expo source only):** YamakExpoNew/src/app/(app)/(drawer)/(tabs)/map.tsx now reads unreadCount from existing useNotifications() (NotificationsProvider already mounted in (app)/_layout.tsx). Bell press navigates to existing protected /notifications inbox (
outer.push('/notifications' as never), consistent with existing typed-route workaround pattern). Inert onPress/placeholder comment removed.
- **Badge behavior:** shown only when unreadCount is a known number > 0 (unknown/null shows no badge, no fabricated zero). Display is exact count 1-99 and 99+ for larger values; accessibility label exposes full count (Notifications, N unread) while decorative badge text is hidden from accessibility tree. Zero count hidden.
- **Preserved:** existing drawer/menu action, map/location/service/vehicle behavior, tabs/routes, auth/onboarding gating, FavoritesProvider, notification inbox/list/read APIs/hooks, and all B6/B7.4 behavior. No duplicate API, no second count fetch, no polling/listener added.
- **Focused static verification:** 
px tsc --noEmit (YamakExpoNew) exits with only pre-existing baseline src/components/app-tabs.web.tsx(27,38) TS2322; no B7.5 TS error. git diff --check reports only LF/CRLF warnings on touched Expo files, no whitespace/content errors. ESLint CLI not runnable in this workspace (no eslint.config.*; same known limitation recorded in B7.4) â€” Not Run. No automated tests run (none added; previously accepted tests not repeated).
- **Not Run / limitations:** no Android/Expo runtime/manual UI acceptance, no real device/simulator verification, no HTTP/API runtime check, no cross-account runtime smoke, no push/token/delivery work, no visual-design approval beyond functional wiring, no backend tests rerun. Existing unrelated baseline TS/lint issues remain unchanged.
- **Status:** B7.5 source IMPLEMENTED / STATIC VERIFICATION PARTIAL (documented). Stop after B7.5; no commit/push/merge.

- **Owner acceptance (2026-12-19):** B7.5 Completed - Owner Accepted (Source Only). Source wiring accepted; no runtime/device/HTTP/push/visual-final acceptance implied.



## B7.6a - Test Firebase / Expo Credential Readiness (2026-12-19, decision-only)

- **Status:** COMPLETED - OWNER ACCEPTED (2026-12-19). Readiness review documentation only; no external resources created, no deps/config/code/credentials/DB/data/notifications/Git changes by agent.
- **Owner-approved environment setup (recorded):** Firebase project `yamak-dda8b` (shared development project, explicitly approved by owner; dedicated production Firebase project deferred to Go-to-Production requirements). Android package `com.yamak.assist`. FCM V1 API enabled. Dedicated service account `yamak-expo-push-dev`, role `Firebase Cloud Messaging API Admin`. Expo owner `alkashami`, Expo project `YamakExpoNew`, EAS project ID `03fb0a92-f7e5-42f1-ae28-210dca989584`. FCM V1 credentials uploaded and assigned successfully (owner-confirmed). `YamakExpoNew/app.json` updated and `YamakExpoNew/eas.json` generated (owner actions). `google-services.json` existence confirmed by owner; content compatibility not yet verified by agent. Android Emulator selected for testing. Secure credential directory `D:\AALYASSIN\SecureCredentials\YAMAK\Dev\Android` (path recorded only; contents not read/exposed).
- **B7.6 acceptance:** architecture accepted by owner; mandatory corrections below are binding for any later authorized implementation.

### Mandatory corrections (binding)

| Correction | Required rule |
|---|---|
| Atomic active-token uniqueness | DB-enforced invariant: an Expo push token (or device installation active slot) cannot be active for two owners/installations at once. Registration/reassignment uses transactional upsert/compare-and-deactivate; on collision keep one active binding and deactivate stale binding atomically. |
| Safe reassignment/logout/session-expiry/failed revocation | Bind installation only to the authenticated account/session. Clear local auth promptly; best-effort revoke must match both account and bound server token. Retry only while the exact captured session and revoke intent remain current; do not retry old logout using a newer login. Offline local logout leaves a still-valid server session potentially deliverable until revoked, expired or safely reassigned. |
| Non-sensitive push payloads | Payload contains only non-PII routing metadata: kind, canonical 
otificationId, allowlisted 	argetType, optional numeric/internal 	argetId, sentAt. No body/title/PII/secrets/tokens. Client fetches inbox/details via authenticated API. |
| Provider acceptance vs actual device delivery | Record separately: (1) provider/ticket accepted, (2) provider receipt/result, (3) actual device delivery/display evidence, (4) tap/open evidence. Ticket acceptance != device delivery. Reports must label evidence level. |

### Minimum readiness requirements (KISS)

| Area | Minimum required | Already exists (repo evidence) | Owner must prepare manually |
|---|---|---|---|
| Isolated Firebase test project | Separate Firebase project for YAMAK test/dev push only; no production/shared project; Firebase Cloud Messaging API (V1) enabled. | No Firebase project config in repo. ndroid/app/google-services.json absent; .gitignore ignores google-services.json and firebase credential JSON. | Create/select isolated Firebase test project in Firebase Console; enable FCM; restrict access to owner/approved testers only. |
| Expo/EAS project ownership | Expo account owns the EAS project; EAS project linked to this app; only authorized maintainers can manage credentials. | pp.json has name/slug/scheme and ndroid.package/ios.bundleIdentifier = com.yamak.assist, but no as.json, no EAS projectId/owner linkage visible. | Confirm Expo account ownership; run/link EAS project for this repo when authorized; ensure least-privilege access; store project linkage decision in existing plan evidence. |
| Android package | Exact package com.yamak.assist registered in Firebase Android app and matching EAS/build. | Confirmed in pp.json and ndroid/app/build.gradle (
amespace/pplicationId = com.yamak.assist). | In Firebase test project add Android app with package com.yamak.assist; download generated google-services.json for that app. |
| FCM V1 credentials | Firebase service-account JSON (FCM V1) for the test project uploaded to Expo/EAS credentials (not committed). | Backend already has FIREBASE_CREDENTIALS/FIREBASE_PROJECT_ID config keys and legacy direct-FCM service; no credential files present. .gitignore ignores firebase service-account JSON. | Generate service-account key in Firebase/Google Cloud for test project; keep outside repo; upload to Expo/EAS FCM V1 credentials for the correct EAS project/app when authorized. |
| google-services.json | Test-project google-services.json for com.yamak.assist placed only where authorized build expects it; never committed. | No google-services.json in repo/root/android app. .gitignore ignores it. pp.json currently has no ndroid.googleServicesFile field. | Download from Firebase test app; store securely outside repo; provide to authorized build flow only. If/when authorized, reference path via config without committing secret file. |
| Approved test devices | Small explicit allowlist of Android test devices/installations/accounts; development/EAS build installed; Expo Go not used for push acceptance. | No device registry/config in repo (correct). | Prepare 2+ physical Android test devices (or approved emulators only if explicitly accepted), record device/model/OS/account mapping in internal secure note (not repo secrets), install authorized dev build, use test user accounts only. |
| Secure credential storage | Credentials in EAS secrets/Expo credentials/OS secret store; least privilege; no repo, no chat plaintext, no logs. | .gitignore already ignores .env*, keys, mobileprovision, google-services.json, firebase credential JSON. | Store service-account JSON and any local env secrets in approved secret manager/local secure vault; rotate if exposed; never paste secrets into tickets/chat/logs. |

### Concise owner step-by-step (manual only)

1. **Firebase test project (isolated):** create Firebase project named for YAMAK test push (not production). Enable Cloud Messaging API (V1). Add Android app with package com.yamak.assist (nickname YAMAK Test). Do not add production data.
2. **Download test config:** download google-services.json for that Android app. Save to an owner-controlled secure location outside the repo (do not copy into git).
3. **Service account key (FCM V1):** in Firebase Project Settings > Service accounts (or Google Cloud IAM), generate a Firebase service-account private key for the test project only. Save JSON outside repo. Limit IAM to minimum needed; do not share.
4. **Expo/EAS ownership:** confirm the Expo account that owns YamakExpoNew / slug YamakExpoNew is the intended owner. If not already linked, when authorized create/link EAS project to this app and confirm com.yamak.assist identifier. Restrict access.
5. **Upload credentials securely (when authorized):** upload FCM V1 service-account JSON to Expo/EAS credentials for the test project/app (EAS credentials or Expo dashboard). Keep local copy in secure vault only. Do not commit or paste into chat.
6. **Approved test devices:** select explicit Android test devices (owner/tester only), install the future authorized development build, sign in with test accounts, record allowlist internally. No real-user broadcast.
7. **Readiness confirmation before B7.6b+:** confirm items 1-6 complete, provide only non-secret evidence (project IDs/names redacted as needed, package match, confirmation credentials uploaded, device count/model class). Do not provide credential contents.

### Readiness result / blockers

- **Ready now (code/config evidence):** Android package com.yamak.assist is consistent; gitignore already protects common credential files.
- **Missing / owner action required:** isolated Firebase test project; FCM V1 enabled; test google-services.json; service-account key; EAS project ownership/linkage confirmation; secure credential upload; approved test-device allowlist; dev build path decision (EAS/build) when authorized.
- **Not done (by instruction):** no external resources created, no deps installed, no app code/config modified, no credentials exposed, no DB/data changes, no notifications sent, no Git operations.
- **Next after owner confirms readiness:** separately authorized B7.6b contract/schema planning (no migration execution without explicit authorization).


## B7.6b - Backend Push Registration (2026-12-19, source-only; migration not applied)

- **Status:** COMPLETED - OWNER ACCEPTED WITH DOCUMENTED LIMITATIONS (2026-12-19). Implemented (source + focused tests) / NOT APPLIED TO EXISTING DBs. No app config/credentials read/exposed, no dependency changes, no Expo client changes, no push notifications sent, no Git operations.
- **Scope (KISS, B7.6-approved):** dedicated push-installation persistence + authenticated mobile register/revoke endpoints only. Inbox remains canonical/transport-independent; legacy pp_users.fcm_token / 
otification_token / 
otifications_enabled preserved untouched; dashboard NotificationController/Firebase+Expo send services unchanged.
- **Migration source (created, NOT applied):** yamak-backend/database/migrations/2026_12_19_174500_create_app_push_installations_table.php creates pp_push_installations with pp_user_id nullable FK (
ullOnDelete), device_installation_id (unique), xpo_push_token (nullable), ctive_expo_push_token (nullable unique = DB-level atomic active-token uniqueness), platform/app package/permission state, is_active, timestamps (last_registered_at/last_seen_at/revoked_at), last_error_code. Reversible down() drops table only (no data-touch). **Owner/explicit authorization required before applying to any existing DB.**
- **Model/controller/routes:** App\Models\AppPushInstallation; App\Http\Controllers\Api\Mobile\PushInstallationController (
egister PUT, 
evoke POST) under existing uth:sanctum + pi.area:mobile; routes added in 
outes/api_mobile.php (push-installations.register, push-installations.revoke). Ownership derived only from authenticated AppUser (mobile ability) + locked user row; no client-supplied owner id.
- **Behavior/rules:** validates Expo push token namespace (ExponentPushToken[...]/ExpoPushToken[...]), device installation id, platform/package/permission fields. Register is transactional/idempotent upsert by device_installation_id; refresh updates timestamps/token; reassignment binds current authenticated user and atomically deactivates conflicting active token holders (same-device or other-device) so one active token binding exists at a time. Revoke is idempotent, scoped to authenticated owner, does not reveal/modify non-owned installations, clears active token binding and marks revoked. Expired/deleted Sanctum token cannot register/revoke (401). Non-sensitive API responses (no token/secret echo).
- **Mandatory corrections applied in source design:** atomic active-token uniqueness (DB unique + transaction/lock), safe reassignment/logout/session-expiry/failed-revocation handling (server revokes owned installation; unknown/non-owned treated safely; expired session blocked; client-side retry/stale-state remains required in future Expo client), non-sensitive payload contract preserved (no push send/body work), provider acceptance vs device delivery distinction unchanged/documented (no send path added).
- **Tests (focused, existing approved disposable test environment):** 	ests/Feature/MobilePushInstallationTest.php added (7 tests, 68 assertions) covering auth/ability, invalid input, idempotent upsert/refresh, same-device reassignment, cross-user token collision atomic uniqueness, scoped/idempotent revoke, expired/deleted token rejection, non-Expo token namespace rejection. 	ests/Feature/ApiRouteRegistrationTest.php updated for new route registration/middleware/action assertions.
- **Evidence:** php -l passed for migration/model/controller/test/routes. php artisan test --filter=MobilePushInstallationTest => **PASS 7 passed (68 assertions), 3.83s** (PHPUnit metadata deprecation warnings from unrelated existing tests only). No other suites rerun.
- **Limitations / not run:** migration NOT applied to yamak_integration_test or any existing DB; no real Expo/EAS/Firebase runtime proof; no device delivery test; no ticket/receipt pipeline; no logout endpoint added (revoke endpoint exists for future client/logout flow); no mobile client registration/revocation wiring; no production Firebase project; google-services.json content compatibility still unverified; B7.6c+ not started.


### B7.6b correction (2026-12-19) — Sanctum session binding / deliverability guard
- **Finding (gap):** initial B7.6b source bound installations to `app_user_id` only; no Sanctum session/token binding. A deleted/expired session could leave an active row deliverable-looking if client revoke failed offline.
- **Smallest correction (source-only, migration still unapplied):** updated unapplied migration `2026_12_19_174500_create_app_push_installations_table.php` to add nullable `personal_access_token_id` FK (`personal_access_tokens`, `nullOnDelete`) + index. Updated `AppPushInstallation` with `personal_access_token_id`, `personalAccessToken()` relation, and `scopeDeliverable()` (excludes inactive/revoked/missing owner/missing active token/missing session binding/inactive user/deleted or expired Sanctum token). Updated `PushInstallationController` to store current token id on register and clear token binding on conflict deactivation/revoke.
- **Focused tests added/updated:** `MobilePushInstallationTest` now asserts token binding on register; added regression proving expired/deleted Sanctum session is excluded by `scopeDeliverable()` when client revoke fails offline; added concurrent token reassignment test proving one active binding remains for the same Expo token.
- **Evidence:** `php -l` pass (migration/model/controller/test). `php artisan test --filter=MobilePushInstallationTest` => **PASS 9 passed (91 assertions), 4.09s**.
- **Unavoidable offline-logout limitation:** if client is offline before revoke, server cannot revoke at logout moment; stale active row may remain. Mitigation: expired/deleted Sanctum sessions are non-deliverable by scope/session binding (and deleted token FK nulls binding). No background cleanup job or push delivery implemented.
- **Remaining limits:** migration not applied to any existing DB; concurrency proof is transactional/unique-constraint level (not multi-process HTTP race harness); no real push delivery/receipt/device evidence; no Expo client wiring.


## B7.6c - Expo Push Integration (2026-12-19, YamakExpoNew source-only)

- **Status:** IMPLEMENTED (source + focused static/mocked-contract tests) / NOT RUNTIME-VERIFIED. No real token registration, no external push sends, no EAS builds, no emulator/device execution, no migration application, no DB mutations, no Git operations.
- **Repo/branch:** `YamakExpoNew` (`main`, `1466a00`) dirty with pre-existing B7.4/B7.5/owner env-setup changes; B7.6c changes added on top. No git ops.
- **Dependency/config (only required):** installed `expo-notifications` via `npx expo install expo-notifications` (Expo SDK 57 compatible: `~57.0.26`). Reused existing EAS project config (`extra.eas.projectId=03fb0a92-f7e5-42f1-ae28-210dca989584`, owner `alkashami`) and Android package `com.yamak.assist`.
- **Android/config:** `app.json` updated with `android.permissions` + `POST_NOTIFICATIONS`, `android.googleServicesFile: "./google-services.json"` (local path only), and `expo-notifications` plugin (default channel `yamak-default`). `.gitignore` updated to ignore `google-services.json` / `GoogleService-Info.plist`. No credential content read/written/committed.
- **Client implementation (KISS):**
  - `src/api/push-installations.ts`: typed wrappers for existing backend endpoints `PUT push-installations/register` and `POST push-installations/revoke`.
  - `src/notifications/push-installation.ts`: stable installation id in SecureStore (`yamak_push_device_installation_id_v1`); explicit permission read/request helpers; Android channel setup; Expo push token lookup using EAS projectId; register/refresh with stale-session guards (same userId+accessToken before/after awaits), in-flight dedupe, and token/user/session dedupe; best-effort revoke with stale-session guard; auth-failure/session clear; token-change listener hook.
  - `src/notifications/PushRegistrationBridge.tsx`: mounted inside existing authenticated app providers; configures notifications once; syncs on authenticated session restoration, app foreground active, and push token change; clears local push binding when unauthenticated; handles notification tap routing via allowlist and refreshes canonical inbox.
  - `src/notifications/push-routing.ts`: strict allowlist resolver (`targetType=request` + numeric id -> `/my-requests/[id]`; otherwise `/notifications`); no arbitrary URL/path.
  - `src/auth/auth-context.tsx`: logout does best-effort server revoke before local session clear, but always clears local session/binding even if revoke fails (offline/logout/session-expiry safety). 401 handler clears local auth/push binding (no revoke with invalid token).
  - `src/api/http-client.ts`: minimal 401 hook to trigger local session invalidation handler.
- **Behavior rules satisfied in source:** registration ownership is backend-derived from authenticated Sanctum session (client sends device/token metadata only); inbox remains server-canonical/independent of OS permission; no local inbox row created from push receipt/tap; stale async register/revoke avoided by session identity checks; account switch/logout/session-expiry clears local registration binding.
- **Focused tests/evidence:** `npx expo install expo-notifications` completed. `node --test D:\OpenCodeTemp\opencode\yamak_b76c_push.test.mjs` => **PASS 6/6** (static/mocked-contract checks: routing allowlist, permission/register/revoke/token wiring, SecureStore stable ID, stale-session/401 guards, logout revoke-before-clear + offline-limitation marker, app.json Android/plugin config). `npx tsc --noEmit` => only pre-existing unrelated `src/components/app-tabs.web.tsx(27,38)` TS2322 error (unchanged baseline); no B7.6c TS errors.
- **Offline logout limitation (corrected by final verification):** if offline/revocation fails, local logout does not delete or expire the Sanctum token on the server. A still-valid server session may remain deliverable until revoked, expired or safely reassigned. The deliverable scope excludes expired/deleted sessions, but cannot observe an offline local logout. No durable logout-retry queue, token-logout endpoint or background cleanup job is implemented; abort cannot undo a request already processed by the server.
- **Configuration/runtime prerequisites remaining:** place real Firebase Android `google-services.json` for `com.yamak.assist` locally at `YamakExpoNew/google-services.json` (ignored; not committed); keep EAS/Firebase FCM V1 credentials aligned; run EAS/dev build or supported runtime (Android emulator/device per owner) to obtain real Expo push token; verify permission prompt, token issuance, register/refresh, revoke on logout, 401/session-expiry handling, tap routing, and no inbox-regression on real runtime. No push delivery path implemented (B7.6d).

## B7.6c - Final Verification and Bounded Corrections (2026-12-19)

- Status: implemented / focused offline behavioral verification PASSED; owner/runtime acceptance NOT CLAIMED. STOP after B7.6c. This section supersedes the initial B7.6c static-test, routing and logout-order claims above.
- C01: `YamakExpoNew/src/notifications/push-behavior.test.mjs` executes production TS/TSX through installed TypeScript with platform, React hooks, storage, timers and HTTP dependencies mocked. Existing Node test runner retained; `npm test` runs both repository test files. The PHP fixture executes the real backend revoke controller against in-memory persistence/auth doubles, without Composer/Laravel bootstrap, environment files or database drivers. Requires existing Node/TypeScript and PHP on PATH; no new dependency. These are controlled module tests, not React renderer/device/HTTP/database acceptance.
- C02: backend revoke previously accepted an older still-valid token belonging to the same account after installation reassignment. It now requires both account ownership and exact `personal_access_token_id` under the existing row lock. Existing mobile/status authorization remains intact. Client cancels queued revoke when renewed registration supersedes it; generation checks prevent late failures from restoring obsolete pending retries. Same-session retry succeeds; account/session switch, auth clear and renewal discard pending intent. Backend stale-session/foreign-account/missing-binding/unknown/idempotent/current-session cases execute with mocks.
- C03: real HTTP-client tests verify obsolete stored/pinned-token 401s preserve newer authentication. Auth state clears before awaiting storage cleanup. Storage writes are serialized and cleanup checks the expected token, so an older clear cannot delete credentials saved by a newer login; both cleanup-before-login and login-before-cleanup interleavings passed.
- C04: canonical inbox contract currently returns `destination: null`; membership of a notification ID does not authorize its payload-supplied request target. All push taps now use `/notifications`, including known/foreign/malformed/stale payloads. Existing backend request detail lookup remains scoped by authenticated `app_user_id`; no authorization or request endpoint changes.
- C05: logout local state publishes immediately and never awaits network revoke; existing best-effort request uses captured credentials and a 3000ms abort signal. Mocked never-resolving network and delayed installation lookup/new session cases passed. Storage cleanup failure may leave persisted credentials; storage completion is not implied by the immediate in-memory clear.
- Retry limitations: no safe automatic retry after logout/auth loss, token expiry/deletion, account/session change, registration supersession, or process restart (pending state is memory-only). Do not authenticate as a new session to revoke an old installation. A valid old server session may remain deliverable until revoked, expired or safely reassigned; no delivery/cleanup implementation or offline revocation guarantee is claimed. Server binding comparison protects newer-session reassignment even if an old request was already dispatched; client abort alone is insufficient.
- Final validation: **33/33 Node tests PASS**, including **21 backend controller assertions** inside one test; PHP syntax PASS for controller and fixture. Reproducible from `YamakExpoNew`: `node --test --experimental-strip-types src/notifications/push-safety.test.mjs src/notifications/push-behavior.test.mjs` (also `npm test`). Existing installed Node 22.22.3 used directly because restricted launcher lookup failed. Initial expanded run: 27/28 passed, one mock interop/state fixture failed; corrected the fixture, then 29/29 and final 33/33 passed. Existing Node module-type warning retained; no package module-mode change.
- TypeScript check: FAILED only on pre-existing `src/components/app-tabs.web.tsx(27,38)` TS2322; file untouched. Targeted existing ESLint CLI: BLOCKED by missing `eslint.config.*`; no config generated and no package installed. No build, emulator, real token registration, notification sending, credential reads, live probes, database bootstrap/migration or Git operations. Existing project plans/context updated; B7.6d not started.

## B7.6d - Backend Notification Delivery (2026-12-20, source-only)

- Status: **IMPLEMENTED / FOCUSED GUARDED DISPOSABLE TESTS PASSED**; owner/runtime/device acceptance NOT CLAIMED. STOP after B7.6d; B7.6e not started.
- Repositories verified read-only: Backend root `D:/AALYASSIN/Projects/work/YamakProject/yamak-backend`, origin `https://github.com/ahmadkashami/yamak-backend.git`, branch `main`, HEAD `24285241a3909f5134cb073cc723f75ad9def9a0`; Expo root `D:/AALYASSIN/Projects/work/YamakProject/YamakExpoNew`, origin `https://github.com/ahmadkashami/YamakExpo.git`, branch `main`, HEAD `1466a008eae5db24420e9e91b97cb277fc7cdd80`. All pre-existing dirty/untracked work preserved; no staging/commit/push.
- Added `app/Services/UserNotificationDeliveryService.php`: persists the canonical `UserNotification` first, selects recipient installations through the existing `AppPushInstallation::scopeDeliverable()`, and reuses the existing `ExpoNotificationService`. Dashboard `NotificationController` and legacy FCM behavior are untouched.
- Added source-only `database/migrations/2026_12_20_000000_create_user_notification_deliveries_table.php` and `app\Models\UserNotificationDelivery.php`: one durable row per send attempt with idempotency key, provider ticket/error, acceptance time, receipt status/check time, confirmed delivery time and open time. Provider ticket acceptance remains `provider_status=accepted` + `receipt_status=pending` + `delivered_at=NULL`; only an explicit delivered receipt sets `delivered_at`. Migration was **not applied** to integration or any permanent database.
- Idempotency: `sha256(user-notification:<id>:<installation-id>)` with a unique DB key; an existing attempt is returned without a second provider call, and a unique-constraint race re-reads the existing row. Payload is generic/non-sensitive (`kind=notification`, `notificationId`, `targetType=notifications`, `sentAt`) and excludes notification title/body and secrets.
- Invalid-token cleanup: `DeviceNotRegistered`/equivalent fatal errors deactivate only the exact installation/token used by the attempt, and only when `last_registered_at` is not newer than the claimed attempt. A refreshed registration with a newer token/timestamp is not revoked. Inbox records are never touched by cleanup.
- Added `tests/Feature/UserNotificationDeliveryTest.php` (5 tests, 53 assertions) using PHPUnit-mocked `ExpoNotificationService`: inbox-before-send/generic payload, deliverable-only selection, idempotent retry, invalid-token cleanup isolation, and accepted-ticket vs confirmed-receipt distinction. Corrected a minor test teardown defect (`forceDelete()` on a query builder) found during the first focused run; no production source behavior changed by that correction.
- Validation: `php -l` PASS for all four new PHP files. `php scripts/yamak-test-guarded.php --verify-only` PASS pre-bootstrap. `php scripts/yamak-test-guarded.php --filter UserNotificationDeliveryTest` PASS **5/5, 53 assertions** on `yamak_test_disposable` with guarded exclusive lock; 19 PHPUnit deprecations reported, no failures. No live HTTP/provider call, integration migration, permanent DB mutation, new dependency, tool development, test broadening or Git operation.
- Limitations: no runtime HTTP producer/endpoint was wired and no dashboard behavior was changed; no real Expo/EAS token, build, device, receipt API polling or owner acceptance. Receipt recording accepts independently supplied status and is not a provider receipt-polling implementation. Provider acceptance is not proof of OS delivery. Existing pre-existing backend test suites were not repeated; B7.6e remains unstarted. Notion remains ChatGPT-managed.

## B7.6e — Runtime Push Verification, final execution record (2026-12-20)

- Status: **MIGRATION/SCHEMA/LEDGER/DATA PRESERVATION PASS; DEVICE REGISTRATION NOT VERIFIED; REAL PUSH NOT VERIFIED/NOT AUTHORIZED**. Owner authorized the two exact migrations on `yamak_integration_test` only; no production access, broad send, receipt migration rerun, retry, custom tool, Git operation or Notion update.
- Evidence: `B7_INTEGRATION_LOCAL/runs/B7.6E-20261220T171042Z/B7.6E-SUMMARY.md` plus JSON/log artifacts in the same run directory. Historical next-step text below is superseded by this final record.
- Read-only checks reused accepted B7.3-E.3 post-verification PASS, B7.6b/c/d source evidence, DATA-03 and existing emulator/environment reports; completed setup/tests were not repeated.
- Effective integration check PASSED: `app_env=integration`, `mysql 127.0.0.1:3306/yamak_integration_test`, no config cache, `actual_database=yamak_integration_test`.
- Current ledger status: `2026_12_13_000001_create_user_notification_reads_table` **Ran [3]**; `2026_12_19_174500_create_app_push_installations_table` **Pending**; `2026_12_20_000000_create_user_notification_deliveries_table` **Pending**. Only these two missing push files are in scope.
- Exact migration source SHA256: push registration `F2A171AD8F7EFA990D2732ABD79638DC5FDF8E9DDC88F8B956EFB212F3DF4B6B`; delivery `7858A2D719408AD003E64E039720BF50C0F08FC32E426B3A8CD54FD1F964B3FE`.
- Environment observations: `emulator-5554` online; `com.yamak.assist` installed (versionName 1.0.0); Expo integration dotenv check PASS; Expo SDK `~57.0.25`, `expo-notifications ~57.0.26`; Metro 8081 listening; backend 8000 listening on `192.168.8.125`. App env uses `http://127.0.0.1:8000/api/mobile/v1/`. After owner approved agent handling of the existing emulator, only `adb -s emulator-5554 reverse tcp:8000 tcp:8000` was added; final list is `tcp:8081 -> tcp:8081` and `tcp:8000 -> tcp:8000`. No other emulator/network/source change.
- Synthetic account check: AppUser `6` (“Ahmad Khaled”) is active with **2** canonical inbox rows. Push registration/real token cannot be verified until the pending installation migration is applied and the emulator app registers; no device allowlist token was read.
- Prepared exact native commands (NOT executed; owner must maintain target verification, writer exclusion and fresh verified backup before apply; no bare/directory migrate, `--force`, seed, rollback, ledger edit or custom adapter):
  1. Preflight:
     ```powershell
     Set-Location -LiteralPath 'D:\AALYASSIN\Projects\work\YamakProject\yamak-backend'
     Get-FileHash -LiteralPath 'database\migrations\2026_12_19_174500_create_app_push_installations_table.php','database\migrations\2026_12_20_000000_create_user_notification_deliveries_table.php' -Algorithm SHA256
     & 'C:\xampp_new\php\php.exe' artisan yamak:env-check --mode=integration --verify-db --env=integration
     if ($LASTEXITCODE -ne 0) { throw 'Target verification failed; stop' }
     & 'C:\xampp_new\php\php.exe' artisan migrate:status --env=integration --no-interaction
     ```
  2. Apply only the two pending files individually, after all gates pass:
     ```powershell
     & 'C:\xampp_new\php\php.exe' artisan migrate --env=integration --database=mysql --path='D:/AALYASSIN/Projects/work/YamakProject/yamak-backend/database/migrations/2026_12_19_174500_create_app_push_installations_table.php' --realpath --no-interaction
     if ($LASTEXITCODE -ne 0) { throw 'Push installation migration failed; preserve evidence and stop' }
     & 'C:\xampp_new\php\php.exe' artisan migrate --env=integration --database=mysql --path='D:/AALYASSIN/Projects/work/YamakProject/yamak-backend/database/migrations/2026_12_20_000000_create_user_notification_deliveries_table.php' --realpath --no-interaction
     if ($LASTEXITCODE -ne 0) { throw 'Delivery migration failed; preserve evidence and stop' }
     ```
- Simplest safe test trigger after migrations **and** verified device registration (no public endpoint/custom infrastructure):
  ```powershell
  php artisan tinker --execute='$r = app(App\Services\UserNotificationDeliveryService::class)->createAndDeliver(6, ["title"=>"B7.6e verification","body"=>"B7.6e runtime check"]); foreach ($r["deliveries"] as $d) { echo json_encode(["notification_id"=>$r["notification"]->id,"delivery_id"=>$d->id,"ticket"=>$d->provider_ticket_id,"status"=>$d->provider_status], JSON_UNESCAPED_SLASHES).PHP_EOL; }' --env=integration
  ```
- Executed gates PASS: owner preflight on actual `yamak_integration_test` with no config cache; verified exact migration hashes above; writer exclusion held through post-checks (`TRX=0`, `sessions=0`, scheduler OFF, MySQL PID unchanged); fresh encrypted backup verified with decrypt roundtrip; plaintext SQL/client.cnf removed (restore rehearsal NOT performed).
- Migrations PASS: exact native Laravel commands applied each file once, sequentially, exit 0: `2026_12_19_174500_create_app_push_installations_table` then `2026_12_20_000000_create_user_notification_deliveries_table`. No retry, broad migrate, force, seed, rollback, ledger edit, adapter or custom tool. Receipt migration `2026_12_13_000001_create_user_notification_reads_table` remained `Ran [3]` and was not rerun.
- Post-state PASS: 45 tables; exactly two new empty tables; all 42 original non-ledger tables and all original row fingerprints preserved; ledger original rows unchanged with exactly two appended rows (id 27 batch 4, id 28 batch 5); `cross=0`/`trx=0`/`sessions=0`. Raw `preservation_all_match=NO` refers only to the two expected ledger rows, not a preservation failure. Writers restored; backend rebound to `0.0.0.0:8000`, `127.0.0.1:8000/api/mobile/v1/` returned 200 through adb reverse; both approved `tcp:8081` and `tcp:8000` reverses retained.
- Device limitation: `com.yamak.assist` was confirmed installed/debuggable on `emulator-5554`, Metro used approved `scripts/start-integration.mjs` with integration bundle, and Expo Go was stopped/not used. Both direct `MainActivity` and `yamakexponew://expo-development-client/?url=http%3A%2F%2F127.0.0.1%3A8081` launches hit `loadJSBundleFromAssets`, `Unable to load script` red box and ANR. APK manifest has no DevLauncherActivity or `exp+yamakexponew` scheme, so it did not load the Metro bundle as a true Expo development-client build. No login, permission prompt, token issuance or installation row was observed.
- NOT VERIFIED: device registration/token, one-push ticket/arrival, receipts, inbox refresh, unread badge, foreground/background/tap behavior and P01–P08 runtime acceptance. Both `app_push_installations` and `user_notification_deliveries` remained empty; no notification/provider call was made. A separately authorized real push and a working development build remain required. No production access, broad send, destructive operation, environment rebuild, new dependency or Git change. Notion remains ChatGPT-managed. STOP after B7.6e.

## B7.6e - Secure Android Firebase configuration (2026-12-20)

- Implemented in `YamakExpoNew/app.config.ts`: `android.googleServicesFile` uses `process.env.GOOGLE_SERVICES_JSON` first, then `D:/AALYASSIN/SecureCredentials/YAMAK/Dev/Android/google-services.json` for local development. Removed the obsolete repository-local path from `app.json`. This supersedes earlier instructions to copy the file into the checkout.
- Verified the existing secure JSON exists, parses, and contains an Android client matching `com.yamak.assist`; no credential contents displayed or copied. Existing Android settings, Maps/notification plugins, iOS configuration and integration API routing preserved. No Firebase recreation, keystore regeneration or dependency change.
- EAS prerequisite: supply `GOOGLE_SERVICES_JSON` as a file environment variable containing the approved existing JSON in the environment used by the intended build profile. EAS exposes the uploaded file path to dynamic config; the Windows fallback is local-only. Remote variable provisioning and cloud build availability were not verified or changed. Existing FCM V1 credentials remain a separate requirement. Reference: https://docs.expo.dev/eas/environment-variables/usage/#file-environment-variables
- Validation: focused offline config evaluation PASS for local fallback, simulated EAS override and preservation of existing Android/iOS/settings/plugins. Typecheck FAILED on existing `src/components/app-tabs.web.tsx(27,38)` TS2322; lint BLOCKED because installed ESLint CLI/config are absent. Repository diff check reports pre-existing trailing whitespace at `PROJECT_CONTEXT.md:5552`; focused changed-file diff check recorded separately. No build, startup, live API, migration, token registration or push send.
- Current state: configuration source complete. B7.6e migrations were executed and preserved per the final execution record above; device registration remains NOT VERIFIED because the installed `com.yamak.assist` did not load the integration Metro bundle. A working development build/EAS file variable verification and separate one-push authorization are required before any real push. Future iOS setup remains supported and deferred; no Android-only platform restriction added. Notion remains ChatGPT-managed. STOP after B7.6e.
