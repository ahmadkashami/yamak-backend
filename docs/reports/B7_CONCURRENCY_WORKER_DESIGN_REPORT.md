# B7.3-D.5.1 — Worker Ownership & Crash Containment Design Review

Date: 2026-12-19. **Recommendation B — Defer because implementation complexity and unresolved safety risks outweigh the immediate benefit.**

This is the bounded design review requested after D.5. No implementation is recommended now. The D.5 feasibility classification **C — Blocked under current environment and safety constraints** remains accurate; CON-01 through CON-04 remain **Blocked / Not Run**. The letters belong to different decision gates: D.5.1 B is a recommendation to defer, not a claim that D.5 classification B has become established.

## 1. Mandatory repository verification

| Repository | Canonical root verified with Git | Origin verified | Branch | HEAD |
|---|---|---|---|---|
| Backend | `D:/AALYASSIN/Projects/work/YamakProject/yamak-backend` | `https://github.com/ahmadkashami/yamak-backend.git` | `main` | `24285241a3909f5134cb073cc723f75ad9def9a0` |
| Expo | `D:/AALYASSIN/Projects/work/YamakProject/YamakExpoNew` | `https://github.com/ahmadkashami/YamakExpo.git` | `main` | `1466a008eae5db24420e9e91b97cb277fc7cdd80` |

Both match the expected baselines. Read-only Git commands used command-local canonical safe.directory exceptions; no global configuration change.

Pre-existing Backend modifications: seed command, notification controller, AppUser and UserNotification models, mobile routes, route/parity tests; pre-existing untracked notification resource, receipt model/migration and two B7 test files. Pre-existing Expo modifications: context/rebuild docs, API barrel and app layout; untracked notification API/screen/directory. All preserved. Only the five documents listed in section 8 are changed by this task.

## 2. Source evidence reviewed, without repeating D.5

Paths below are relative to Backend unless stated otherwise.

| Source | Verified fact relevant to this decision |
|---|---|
| `app/Support/TestExecutionGuard.php:17-56`, acquire/assertOwned/release | Genuine ownership is a live process-local flock handle plus matching getmypid(); shutdown release is registered. No worker authorization state exists. |
| `scripts/yamak-test-guarded.php:110-123` | PHPUnit executes in the lock-owning process; finally releases the lock. It does not supervise a separate worker lifecycle or inspect unresolved prior worker runs. |
| `tests/bootstrap.php`; `tests/TestCase.php:20-40` | Direct bootstrap and recreated applications require canonical ownership; actual identity checks precede RefreshDatabase. There is no supported child entry that can use this path as-is. |
| `app/Support/SafeDatabaseManager.php:20-53` | Both connection construction paths require assertOwned and approved baseline, then resolved connection configuration checks. A child cannot legitimately claim parent ownership. |
| `app/Support/DatabaseSafety.php:370-416` | MySQL configuration must use exact disposable database, fixed host/port and no URL/options/socket/routing redirects. These policy checks can be reused; they do not authenticate a worker. |
| `tests/Feature/MobileUserNotificationInboxTest.php:754-770` | Existing owner-process peer pattern independently verifies actual database and all six approved server fields before writes. Reusable identity checks, not cross-process authorization. |
| Installed `vendor/laravel/framework/src/Illuminate/Concurrency/ProcessDriver.php:27-40` | Process pool starts artisan closure invocations and waits for results. It does not implement the required owner/worker safety protocol. |
| Installed `vendor/symfony/process/Process.php:224-231,942-970,1206-1226,1528-1536` | Destructor calls stop; timeout checks call stop; Windows signaling invokes taskkill /F /T. These require surviving PHP control flow. No automatic parent-crash guarantee follows from them. Nothing was executed. |
| Installed `Process.php:1242-1264` | create_new_console permits surviving parent exit; supported process options are not an implemented Windows Job Object containment policy. Not enabling this option is insufficient proof of crash containment. |

Bounded searches of guard/support, scripts, tests, Symfony Process and Laravel Process source found no Job Object assignment/kill-on-close implementation, durable unresolved-run recovery gate or database-session quiescence protocol. This is a finding about the inspected implementation, not a claim that Windows has no such facilities. Native APIs, extensions, host permissions and runtime behavior were not probed.

Read D.5 report and current D.5 checkpoints in the backend test plan, notifications plan and Expo context/rebuild documents. D.5 scenario design is retained by reference and is not redefined here.

## 3. Minimal candidate worker ownership design — evaluated, not approved

The smallest credible candidate would retain one genuine lock owner, two bounded request workers and an owner-process observer. It would need all of the following; omitting crash recovery does not make the design safe.

1. **Owner first:** use the existing canonical runner's real flock, assertOwned, effective testing policy and approved server baseline. Complete any separately authorized disposable setup only in that owner before dispatch. Independent launchers and direct PHPUnit must continue to reject concurrent access.
2. **Fixed worker entry:** a test-only program accepts a fixed scenario/action and owner-supplied synthetic fixture IDs. No arbitrary serialized closure, PHP filename, shell command, target database or migration operation. Each worker handles one prescribed in-memory HTTP-kernel request (or the explicitly separate CON-04 database probe), then exits. Workers must not invoke PHPUnit, RefreshDatabase, migrate:fresh or independently reacquire the owner's flock.
3. **Verified admission, distinct from ownership:** an owner-created private IPC channel would bind a fresh one-use run admission to the actual spawned process handle, channel and fixed role. Before PDO resolution, the worker would need live verification from the real lock holder. A PID, parent PID, file or environment marker alone cannot prove this. Endpoint provenance, channel access restrictions, replay rejection and launch ordering would need an actual Windows/PHP implementation; none is currently present. A capability supplied through an environment variable alone is insufficient.
4. **Keep assertOwned truthful:** the child must never set owner=getmypid or masquerade as the parent. SafeDatabaseManager would require a separately reviewed participant admission check while maintaining strict owner checks for normal tests. This changes the current trust model, even if configuration restrictions stay identical. Reuse existing DatabaseSafety rules unchanged wherever possible.
5. **Verify every actual connection:** effective testing environment and SafeDatabaseManager before connection; then exact `yamak_test_disposable` plus hostname, port, server_id, datadir, version and version_comment against the existing approved baseline before fixture writes. Record actual connection IDs and bind proof to PDO lifetime; reconnect invalidates admission/identity until reverified. No raw alternative client bypass or extra test database.
6. **Bounded purpose and effects:** distinct application/auth state, existing in-memory mobile authentication approach, no real tokens; mail/HTTP side-effect controls in each app; fixed response envelope/result messages. Nonblocking framed IPC with request and connection IDs must let the owner observe lock waits while a worker's PDO blocks. No arbitrary sleep as evidence. Do not silently fall back to sync execution.
7. **Fail closed across subsequent runs:** before a worker is allowed to connect, persist a run-incomplete record under the canonical owner. Every supported entry would have to reject a new disposable lifecycle while that record is unresolved, even if flock is now acquirable. Clearing it requires verified process/session quiescence and exact fixture cleanup, not merely a missing PID or a timeout. Atomicity/durability, crash between launch and registration, stale PID/connection-ID reuse and recovery ownership are unresolved design work.

A private channel can prevent accidental/unsupported execution only if its implementation is verified. These PHP guards are not a security boundary against arbitrary malicious code running with the same OS account and database credentials; expanding that threat model would require unrelated isolation work and is not proposed.

## 4. Abnormal-exit containment assessment

| Event | Candidate behavior while control survives | Guarantee achievable from existing source / unresolved gap |
|---|---|---|
| Normal worker completion | Collect response, close/purge connection, join worker; owner observes transaction/session completion, cleans exact fixtures, then releases lock | Existing fixture/identity patterns reusable. Cross-process join/session protocol is new and not implemented. |
| Worker exception or nonzero exit | Stop further dispatch; rollback if reachable; cancel/join peers; verify sessions; clean exact IDs; fail run | Parent-side stop machinery exists. Successful termination and completed DB rollback still require verification. |
| Worker timeout or blocked PDO | Owner's bounded supervisor issues cancellation/stop, waits for exit and database quiescence; never counts timeout as pass | Symfony checkTimeout requires active polling/control. Worker cannot poll while blocked. Session lock-wait timeout bounds some waits, not all queries, commits or rollback. |
| Parent exception with normal unwinding | Attempt stop/join/identity-safe cleanup before release; retain unresolved-run record on any failure | finally can help on these paths only; current runner has no worker-aware release ordering. |
| Forced parent termination / abrupt runtime failure | OS-backed containment would have to prevent further worker execution; next owner refuses unresolved run until sessions and fixtures are reconciled | Neither PHP finally, shutdown callback, destructor, heartbeat nor pipe EOF guarantees this. No verified parent-death containment exists in inspected source. |
| Database connection failure / lost commit response | Stop peers; do not blindly retry; reconcile actual state via a newly verified connection once available | Commit outcome can be unknown. Failure to establish identity/session state leaves recovery blocked. A disconnect is not evidence that a committed row was undone. |
| Orphaned worker / lock released while worker active | Deny all new runs through persistent unresolved-run gate; controlled recovery must prove worker and session are gone | Current flock only serializes its owners; it cannot fence an already admitted orphan. An independent worker acquiring the same lock would serialize requests or violate ownership semantics. |
| Incomplete cleanup | Retain failed/unresolved state; block next test lifecycle until separately authorized exact-ID recovery | Existing live teardown is reusable; it cannot run after parent death. Durable fixture/session manifest and recovery policy are absent. No automatic database reset is proposed as recovery. |

### Why existing process stop is insufficient

The actual counterexample is: owner admits worker → worker begins a mutation → owner is forcibly terminated → its canonical flock becomes available while worker may still execute or its server-side transaction may still be settling → another guarded run acquires flock and begins setup. A pre-query owner check has a check-to-use race and cannot retract a query already sent. EOF/heartbeat checks have the same gap during blocking PDO.

Windows Job Object kill-on-close is a possible OS containment direction, not an established facility of this project's PHP wrapper. Safe assignment before execution, handle lifetime, assignment failure, breakaway/descendants and abnormal-exit behavior would all need verification. Merely adding a Job Object still does not prove MySQL has finished processing/rolling back disconnected sessions before the next run. A live parent can check this; a dead parent cannot. A persistent fail-closed recovery gate would therefore still be needed unless an equally strong existing mechanism were demonstrated. No new native helper, extension, supervisor or service is proposed for implementation in this scope.

The existing single-process model avoids introducing this separate surviving worker admission path. This review does not re-open its accepted environment certification or claim that OS lock release alone guarantees all possible database recovery behavior.

## 5. Changes and complexity if pursued later

These are impact estimates, not an approved file allowlist or implementation authorization.

| Area | Required work | Burden |
|---|---|---|
| Ownership policy | TestExecutionGuard participant admission and unresolved-run checks; preserve actual owner semantics and independent-run refusal | High-risk shared safety change |
| Connection safety | SafeDatabaseManager admission plus PDO-bound actual identity/reconnect checks; review bootstrap/base/provider impact | Broad regression surface beyond four cases |
| Worker lifecycle | Fixed entry, IPC, process handles, deadlines, failure aggregation, session tracking and deterministic barriers | Medium to high implementation effort |
| Crash containment/recovery | Verified native containment or equivalent; durable run/fixture manifest; all-entry recovery gate and quiescence checks | Largest unresolved component; exceeds a small test helper |
| Tests/documentation | Four concurrency cases, separate DB-only CON-04 probe, guard regressions and abnormal-exit negative cases | Requires later authorized controlled execution; source review cannot certify these |

Planning estimate: **several developer-days (roughly 3–5) for ordinary-path worker admission, request dispatch and barriers**, assuming suitable existing IPC/process primitives. A complete crash-safe version is **not credibly a small patch**; allow **one to two additional weeks or more** for a containment/recovery implementation and focused acceptance if native integration proves possible. These are judgment estimates, not measured commitments; a new native helper/dependency would invalidate this bounded estimate and trigger deferral rather than expansion.

Maintenance would cover Windows process behavior, Laravel bootstrap and PDO lifecycle, every new test entry, identity policy, timeout/error paths and recovery records. Any runner/guard update would need cross-process failure regressions. Reusability exists for future contention tests, but no approved backlog justifies this platform investment now. Security exposure increases through the child admission path, IPC access, stale/replayed authorization and recovery-record handling. Required process termination/session-observation privileges are unverified; no privilege expansion is authorized.

## 6. Value and simpler alternatives

CON-01/02 would add direct serialization/wait evidence; CON-03 would establish different-user request overlap; CON-04 adds actual unique-key contention evidence. These are useful gaps, but they do not justify silently changing the accepted environment's ownership model. Existing schema, idempotency, isolation, rollback and coordinated-arrival evidence remains valuable and must keep its accurate limits. Same-user endpoints acquire the user lock before inserting, so the direct unique-key race remains a separate database-level probe, not proof of full request concurrency.

Smallest safe alternative: retain accepted tests and explicitly defer CON-01..CON-04. No new tests, new environment, dependency or safeguards needed. Additional same-process callbacks would not resolve the missing simultaneous-request evidence. Manually launching two clients or parallel PHPUnit would retain the same authorization/cleanup problem and is not recommended. A future feature with an approved need for reusable concurrency infrastructure may justify revisiting this decision; none is assumed now.

## 7. Decision and next task

**B — Defer because implementation complexity or safety risks outweigh the immediate benefit.** This applies the request's explicit deferral rule for substantial guard redesign, new infrastructure or unproven safety assumptions. A small safe reusable implementation is not established. The technical D.5 result stays C; choosing B at this decision gate does not waive missing safety guarantees or authorize experimental worker execution.

Recommended next task: **owner decision on documenting deferral of the concurrent-verification track with the four limitations retained**. The local documentation now records this recommendation; final owner acceptance/closure has not been assumed. No further automatic infrastructure design task, test execution or implementation is recommended. Integration migration, B7.5, runtime/mobile/push work require their own separate scope and authorization.

If the owner later prioritizes this investment, a concrete worker admission/containment/recovery design and negative-case acceptance plan would be prerequisites, including direct worker invocation, stale/replayed admission, owner death before/after launch/connection/commit, worker timeout, reconnect identity mismatch, observer refusal and incomplete cleanup. They are future criteria, not tests implemented or run here.

## 8. Documentation, preservation and validation

Created `B7_CONCURRENCY_WORKER_DESIGN_REPORT.md`; appended a concise D.5.1 checkpoint to:

- `../testing/B7_BACKEND_TEST_PLAN.md`
- `../tasks/B7_NOTIFICATIONS_PROJECT_PLAN.md`
- `../../../YamakExpoNew/docs/PROJECT_CONTEXT.md`
- `../../../YamakExpoNew/docs/PROJECT_PLAN.md`

Preserved D.5 and all previous failed/successful execution reports. Prior accepted evidence is reused, not rerun: **76 focused backend tests / 583 assertions PASS** plus **1 populated migration lifecycle test / 150 assertions PASS**, totaling **77 successful tests / 733 assertions across separate accepted executions**. The **25** pre-target migration correction remains authoritative. **B7.4 Expo source acceptance preserved** with its documented static/runtime limitations; this is not new device or final visual acceptance.

Validation: current repository identities and targeted source inspected; document readback, prefix/hash preservation and whitespace checks performed for this documentation-only change. Exact results are reported in delivery. No guard, runner, test, application or Expo implementation change. Prior file content preserved by append-only updates.

Runtime validation **Not Run** by explicit restriction: no database access, PHPUnit, worker/test process execution, HTTP, migration, dependency installation, external documentation, new environment, Expo lint/build/start or B7.5 implementation. Shell tools were used only for authorized source/file/Git inspection and documentation operations; no containment experiments ran. No Git staging, commit or push.

Notion https://app.notion.com/p/43b504cf860e81b29b99e18c7f365533 is ChatGPT-managed; no Notion update made in this local review.

**STOP after reporting. No implementation or integration migration.**
