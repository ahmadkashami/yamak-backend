# B7.3-D.5 — True Concurrent Request Verification Feasibility

Date: 2026-12-19. Status: **Review complete; C — Blocked under the current environment and safety constraints.** CON-01 through CON-04 remain **Blocked / Not Run**. This is a source-based feasibility decision, not an executed concurrency result.

## 1. Repository verification receipt

| Checkout | Verified root | Origin | Branch | HEAD |
|---|---|---|---|---|
| Backend | `D:/AALYASSIN/Projects/work/YamakProject/yamak-backend` | `https://github.com/ahmadkashami/yamak-backend.git` | `main` | `24285241a3909f5134cb073cc723f75ad9def9a0` |
| Expo | `D:/AALYASSIN/Projects/work/YamakProject/YamakExpoNew` | `https://github.com/ahmadkashami/YamakExpo.git` | `main` | `1466a008eae5db24420e9e91b97cb277fc7cdd80` |

Both match the supplied baselines. Git initially refused dubious ownership; command-local `-c safe.directory=<canonical forward-slash path>` allowed read-only verification. No global Git configuration changed.

Backend pre-existing modified paths: `SeedMongoDumpCommand.php`, `UserNotificationController.php`, `AppUser.php`, `UserNotification.php`, `routes/api_mobile.php`, `ApiRouteRegistrationTest.php`, `MobileParityTest.php`. Pre-existing untracked paths: notification resource, receipt model, receipt migration, `B7PopulatedMigrationLifecycleTest.php`, `MobileUserNotificationInboxTest.php`. Expo pre-existing modified paths: `PROJECT_CONTEXT.md`, `docs/rebuild/REBUILD-PLAN.md`, `src/api/index.ts`, `src/app/(app)/_layout.tsx`; untracked notification API, screen and `src/notifications/`. All preserved. No staging, commit, push, branch change, reset, clean or stash.

## 2. Accepted evidence and authoritative correction

Read the backend test plan, regression rerun report, populated migration rerun report, notifications project plan, environment configuration plan and relevant Expo context/rebuild checkpoints.

- B7.3-D.4: **76 tests / 583 assertions PASS**, across four separate guarded commands.
- B7.3-D.6.1: **1 test / 150 assertions PASS**, actual populated disposable migration lifecycle.
- Aggregate: **77 successful tests / 733 assertions across separate accepted executions**; not one combined run, not 77 distinct test methods, and not new execution in this review.
- Authoritative pre-target migration count: **25**, recorded by D.6.1; the earlier narrative **22** was inaccurate. Preserve the original failed lifecycle report and original failed backend report unchanged.
- Disposable lifecycle is accepted; integration migration remains separately unauthorized. Android, push, visual approval and B7.5 remain separate.

NBT31/32/33/39 passed as part of the accepted focused suite. Their callbacks coordinate peer writes before/after precise primary SQL boundaries. NBT32 genuinely overlaps transactions with a late commit, but its statements are scheduled serially by one PHP thread. NBT26 is sequential user isolation; NBT04 is sequential duplicate rejection. None establishes simultaneous application-request contention.

## 3. Current implementation and evidence gaps

Source references below are relative to `yamak-backend`.

| Evidence | Source and consequence |
|---|---|
| Mutation isolation and user serialization | `app/Http/Controllers/Api/Mobile/UserNotificationController.php:248`, `operationTransaction`: independent mysql transaction at level zero; next transaction READ COMMITTED; same PDO checked; InnoDB required; active app-user row acquired with FOR UPDATE before mutation. Same-user requests serialize even for different notification IDs. |
| Parent locks | Controller `:295`, `lockVisibleParents`: shared locks in ascending ID order, chunks of 500; verifies full visible parent set. Different users reading the same broadcast can share its parent lock. |
| Receipt locks/inserts | Controller `:312`, `insertMissingReads`: existing receipts FOR UPDATE in notification-ID order; ordinary INSERT for missing pairs; no upsert/ignore and no timestamp overwrite. Absent-pair behavior still needs real contention evidence. |
| Unique constraint | `database/migrations/2026_12_13_000001_create_user_notification_reads_table.php`, `up`: unique `(app_user_id,user_notification_id)`, two cascade FKs, nullable read_at. Accepted lifecycle verifies this schema; source alone is not a fresh live schema receipt. |
| Exact mark-all capture | Controller `:173`, `markAllRead`: one ordered unread-ID capture after user lock, locks those exact parents and inserts only captured missing receipts. No max-ID inference or expanding recapture. |
| Count reconciliation | Controller `:289`, `currentUnreadCount`: fresh receipt-based visible global count inside mutation transaction; includes later committed arrivals visible to that statement under READ COMMITTED. Response count is not a perpetual post-response guarantee. |
| Rollback | Installed `vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php`, `transaction/handleTransactionException`: thrown operation errors roll back. Accepted injected second-chunk/storage/visibility cases support rollback; not actual deadlock-victim recovery evidence. |
| Deadlocks | Controller supplies no attempts argument; installed transaction default is **1**. No automatic application retry can be claimed. Duplicate 1062, lock timeout 1205 and deadlock 1213 must be recorded distinctly, with SQLSTATE, transaction level and committed-state checks. Normal CON-01/02/03 should not silently accept unexpected errors as success. Exact rendered error body remains unverified. |

Remaining evidence: actual overlapping kernel requests with distinct connections and isolated auth/application state; observed contender lock wait and resumption; compatible different-user progress; simultaneous duplicate insert attempts; actual transaction/response outcomes on failure. No claim of deadlock freedom follows from ordered locks alone.

## 4. Exact guard limitation

- `scripts/yamak-test-guarded.php` acquires the canonical lock and invokes PHPUnit **in the same process**, retaining it through finally.
- `tests/bootstrap.php` also acquires that lock; `tests/TestCase.php::createApplication` demands ownership, verifies effective safety and actual server/database identity before test traits.
- `app/Support/TestExecutionGuard.php:17,43,60,140`: canonical Windows path, nonblocking exclusive flock, process-local handle and `owner === getmypid()`. Parallel/process-isolated PHPUnit and alternate configuration/bootstrap are rejected. No supported worker participation mode exists.
- `app/Support/SafeDatabaseManager.php:20,42`: every newly resolved or explicit connectUsing connection in testing requires actual current-process ownership and approved baseline before PDO construction.
- `app/Support/DatabaseSafety.php::assertTestingConnectionConfigurationAllowed`: exact disposable database, fixed local host/port, no read/write routing, URL redirect, socket redirect or PDO option overrides.
- `MobileUserNotificationInboxTest.php:754`, `peerConnection`, independently checks SELECT DATABASE() and all six approved server fields for the same-process named peer before writes. Test teardown rolls back peer work, purges it, removes temporary configuration and deletes exact fixtures. Base `connectionsToTransact=[]` avoids an outer request transaction.

A new process has neither the static owner nor the live lock handle. Acquiring the canonical lock independently fails while its coordinator owns it; setting a parent PID/environment marker cannot satisfy assertOwned legitimately. Meanwhile ordinary blocking PDO cannot yield the owner thread while a contender waits. Nested requests/listeners therefore cannot prove the blocked request resumed after a separately scheduled commit. PHPUnit parallelism is only one rejected option, not the underlying explanation.

## 5. Available mechanisms and limits

| Mechanism | Locally supported evidence | What it can prove / limitation |
|---|---|---|
| Independent named Laravel connections under owner | Existing peerConnection pattern | Real database transactions and controlled arrivals; blocking lock waits cannot be concurrently driven to release in this single thread. |
| QueryExecuted / beforeExecuting barriers | Existing tests and installed connection APIs | Deterministic capture, user-lock entry and rollback injection boundaries; callbacks run synchronously. QueryExecuted cannot announce a lock wait before its blocked statement completes. |
| Laravel concurrency sync driver | Installed `Illuminate/Concurrency/SyncDriver.php` | Collection map; sequential simulation only. |
| Laravel concurrency process driver / process pool | Installed `ProcessDriver.php`, `ConcurrencyManager.php` | Launches independent artisan processes; potentially useful Windows scheduling machinery, but no guard-compatible authorization, identity preflight, request harness or owner-death containment. Not executable as-is. Runtime process support was not probed. |
| Fork driver | Installed manager requires Spatie Fork; `vendor/spatie/fork` absent | Not an available installed path; no dependency install allowed. No Windows fork solution assumed. |
| Fibers/cooperative scheduling | No installed async PDO request path identified | A fiber does not make blocking PDO asynchronous. Suspending before a query yields an interleaving, not evidence of an active SQL waiter. |
| Async mysqli/raw alternate client | Outside existing PDO/SafeDatabaseManager path | Not an acceptable bypass; extension availability not probed. Database-only activity would still not prove complete application requests. |
| Nonblocking supervisor IPC and lock-wait observation | Design possibility only | Bounded pipes/message framing and connection-ID-specific database lock observation could avoid arbitrary sleeps. Neither controlled workers nor verified observer permissions/metadata support are established here. |

Do not run an integration HTTP server, uncontrolled background workers, or a second independent PHPUnit runner. Future in-memory HTTP-kernel dispatch in isolated controlled processes could exercise real middleware/controller/response behavior without external HTTP; that would not certify web-server/network behavior.

## 6. Per-scenario feasibility matrix

Definitions copied exactly from the existing backend test plan. All designs below are requirements for a separately authorized future harness, not currently runnable instructions or implemented tests. Common timeout, cleanup and safety rules in section 7 apply to every row.

| ID | Exact existing scenario | Required concurrency and committed fixture | Synchronization / expected locks | Expected state and responses | Classification |
|---|---|---|---|---|---|
| CON-01 | Two same-user reads start concurrently for same notification | Two authenticated PATCH `/{N}/read` kernel requests for active mobile user U; one visible unread N, no receipt and no other visible notifications | A reports acquired U lock; B enters mutation while A remains uncommitted; observe B waiting on U; release A and join B. Repeat reversed actor order as a separate future case if authorized. | One `(U,N)` receipt; B retains A's original timestamp; original notification unchanged; both 200 with read resource and unreadCount 0. API success alone without overlap/wait evidence is insufficient. | **C now**; kernel concurrency blocked by guard/scheduler. |
| CON-02 | Prove second same-user mutation blocks then resumes | A PATCH `/{N}/read`, B PATCH `/read-all` for same U; committed visible unread N and M, no receipts | A holds U before insert; B reaches FOR UPDATE; observer ties waiter to B's actual connection and U blocker; only then release A. B captures after acquiring U, thus captures M alone. | Exactly two receipts; N keeps A time; A unreadCount 1; B markedCount 1/unreadCount 0; both 200. Must prove blocked-to-resumed transition, not infer it from elapsed time. | **C now**. |
| CON-03 | Simultaneous broadcast reads by different users | Two authenticated PATCH `/{N}/read` requests, distinct active U/V; one ownerless broadcast N, no receipts or other visible rows | Both acquire distinct user locks and shared N lock before either inserts/commits; release insertion barriers together; observe independent progress, not same-user serialization. | `(U,N)` and `(V,N)` receipts exactly once each; both 200/read=true/unreadCount 0; independent timestamps, parent unchanged. No requirement that wall-clock timestamps differ. | **C now**. |
| CON-04 | True simultaneous unique receipt insert attempts | Two real database transactions attempt ordinary INSERT of the same `(U,N)` pair, no existing receipt; valid committed U/N. Separately retain CON-01 kernel requests as endpoint evidence. | Both report ready before INSERT; A inserts and stays uncommitted; B's actual insert is observed waiting on the unique key; release A commit, collect B outcome. Missing-row reads/engine locking may cause deadlock in alternative schedules; record actual outcome. | Primary committed-winner schedule: one row with A timestamp, loser 1062, loser rollback and level zero; no overwrite. 1213/1205 are distinct failures/alternate outcomes requiring rollback evidence, never relabelled duplicate success. **No API responses for this direct database race.** Normal endpoint callers serialize on U first, so forcing them past that lock would change the scenario's application semantics. | **C now** for simultaneous DB race; no claim that a database probe alone proves request concurrency. |

CON-02's mark-one/mark-all pairing is a proposed concrete instance of the documented generic mutation definition, not an assertion that the original plan specified those two endpoints. CON-04's separation is required by the actual user-lock implementation; do not disable user serialization to manufacture competing endpoint inserts.

## 7. Safety, timeouts and cleanup required for any future design

1. Retain one real process-owned canonical flock for the entire lifecycle, before fixture setup until all participants stop, connections close and cleanup finishes. Independent runs still fail immediately on contention. No fake owner, inherited marker or alternate lock path.
2. Every connection must resolve through SafeDatabaseManager; validate effective configuration before connecting, then exact `yamak_test_disposable` and all six fields against the existing approved baseline before writes. Repeat after reconnect; bind proof to actual PDO identity. Do not enroll a new baseline or create another database.
3. Committed synthetic fixtures only, recorded exact IDs, isolated in-memory mobile auth, no production tokens; no outer transaction around endpoint execution. Only one owner controls any already-approved disposable setup lifecycle; workers never run RefreshDatabase or migrations. Reuse mail/HTTP side-effect controls in every isolated application.
4. Barriers must acknowledge specific request/connection IDs and SQL boundaries. Bounded nonblocking coordination must let the supervisor continue while PDO blocks in a worker. Do not infer waiting from a READY message or arbitrary sleep; require actual lock-wait evidence. If approved metadata observation is unavailable, affected wait claims are Blocked rather than passed.
5. Proposed bounds for future review: 5 seconds per barrier, session-only innodb lock-wait timeout 5 seconds, overall scenario deadline 20 seconds. Values are proposed, not verified environment configuration. No global server changes. Any missed barrier, identity mismatch, unexpected response/error, observer denial or timeout fails the case and stops further dispatch. No automatic retry masking a race.
6. On success/failure, release barriers or cancel and join all owned participants; rollback open transactions, disconnect/purge all application and observer connections, then delete exact synthetic notification/user IDs through the existing fixture cleanup pattern and verify no receipts remain for those IDs. Preserve pre-existing rows. Remove only run-owned IPC artifacts/config/listeners. Cleanup failure is a failed/incomplete run, not a pass.
7. Abnormal owner death must not leave writable workers alive after flock is released by the OS. A PID/heartbeat check before a query is insufficient to fence a query already running. A future worker proposal requires verified Windows process-tree containment plus database-session shutdown/quiescence before another owner can proceed; no such facility is established by current source. If this cannot be guaranteed, remain C. Killing or abandoning participants without verification is not cleanup evidence.

No safeguards were altered or tested here. Existing accepted server identity is evidence from prior reports, not a freshly queried identity.

## 8. Decision and smallest next task

**C — Blocked under the current environment and safety constraints.** A is ruled out by blocking PDO plus process-local ownership. B is not established: simply adding workers would require a new, safety-reviewed participant authorization/lifecycle mechanism, and existing source supplies neither that mechanism nor verified abnormal-exit containment. It would be misleading to call that already feasible using unchanged safeguards.

Recommended verification architecture, only if later authorized and proven safe: one canonical lock-owning coordinator; a fixed pair of supervised, isolated in-memory HTTP-kernel workers; one independently verified observer; framed nonblocking barriers; committed exact-ID fixtures; bounded outcomes and joined cleanup. Worker participation must be explicitly distinct from claiming canonical ownership, and the guard must fail closed for all other callers. This is a candidate to review, not authorization to relax assertOwned or a claim of Windows operational readiness.

**Smallest next task: B7.3-D.5.1 — source-only worker ownership and abnormal-exit containment design review.** Determine whether the candidate can preserve the canonical lock invariant under owner crash and prove session quiescence using existing Windows/PHP facilities, without dependencies or environment redesign. Specify a concrete protocol and negative acceptance cases before requesting any implementation. If not, close concurrent verification as blocked with accepted test evidence retained. No experiments or new environment acceptance are implied.

Potential future affected files, only after a favorable separate design decision: `app/Support/TestExecutionGuard.php` (explicit verified participant policy, keeping assertOwned truthful), `SafeDatabaseManager.php` (participant admission), `scripts/yamak-test-guarded.php` (owned lifecycle), new test-only worker/coordinator/IPC support under `tests/Support/`, a dedicated concurrency feature test and targeted guard regressions. `DatabaseSafety.php`, test bootstrap/base and provider hooks require focused impact review; change only if the final protocol needs it. Application controller, models, migration, API routes and Expo implementation require no proposed product changes. Exact future allowlist is unresolved; no infrastructure changes authorized or made now.

## 9. Documentation and validation receipt

Created this report; appended the D.5 checkpoint to `../testing/B7_BACKEND_TEST_PLAN.md`, `../tasks/B7_NOTIFICATIONS_PROJECT_PLAN.md`, `../../../YamakExpoNew/docs/PROJECT_CONTEXT.md` and `../../../YamakExpoNew/docs/PROJECT_PLAN.md`. Prior failure/success reports and B6/DATA records preserved. Existing approved plans/context reused; no duplicate root context created.

Validation: source inspection and repository identity verification completed. Documentation readback, focused diff and whitespace checks recorded with delivery. Runtime verification **Not Run** by restriction: no database connections, PHPUnit, workers, HTTP requests, migrations, experiments, dependency installation, lint/build or external documentation fetching. Accepted successful tests were not repeated.

Notion task: https://app.notion.com/p/437504cf860e81bca88cc6893c28b426 — ChatGPT-managed; no Notion update made in this local review.

**STOP. No concurrency implementation, integration migration, Expo implementation or B7.5 work.**
