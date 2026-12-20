# YAMAK Permanent Integration Test Data Reference

> Current workflow: [PROJECT_PLAN.md](../PROJECT_PLAN.md). Reuse the existing permanent environment and dataset. This document preserves historical configuration, identities, results and instructions; agents must not access any database or repeat provisioning/automated tests. Account inventories are historical, not reverified during cleanup.


Local-only. Verified 2026-12-13. Do not stage this reference or the private fixture package into either application Git repository. Contains only synthetic record names and nonsecret IDs; no plaintext credentials, access tokens or original personal data.

**COMPLETED — PERMANENT INTEGRATION DATASET ACCEPTED WITH DOCUMENTED LIMITATIONS.**

This is data acceptance, not successful application runtime testing. Verification evidence and precise limits: [DATA-03_VERIFICATION_REPORT.md](../reports/DATA-03_VERIFICATION_REPORT.md). Preparation history: [DATA-02_IMPLEMENTATION_REPORT.md](../reports/DATA-02_IMPLEMENTATION_REPORT.md).

## Permanent database policy

Use the existing approved XAMPP server and permanent `127.0.0.1:3306/yamak_integration_test` for authorized integration testing. Verify actual database and approved server/listener identity before queries. Never point PHPUnit/RefreshDatabase or destructive commands at integration. `yamak_test_disposable` remains the separately guarded automated-testing database; `yamakdb_prod_test` is a local read-only source, not the integration target. Neither was connected in DATA-03. Never access Production.

Dataset preparation, migration and environment acceptance are complete; do not repeat them per feature. The baseline 24 requests and original fixtures must be preserved. Favorites are local application AsyncStorage data, not a backend table.

## Approved account inventory

| Display name | App user ID | Customer cars | Requests | Inbox notices | Supported scenarios |
|---|---:|---:|---:|---:|---|
| Ahmad Khaled | 6 | 2 | 6 | 2 | Populated primary, multiple cars, all six statuses, read/unread inbox, Favorites prerequisites |
| Omar Hassan | 7 | 1 | 2 | 1 | Independent populated owner, pending/completed requests, isolation from Ahmad |
| Mohammed Ali | 8 | 0 | 0 | 0 | Empty cars/requests/inbox and account-switching prerequisites |

Credentials remain private in the access-restricted DATA-02_LOCAL package, outside Git. Do not copy them here, into reports or Notion. No token was issued or login requested for DATA-03. All new customer phones/device tokens are NULL and notifications disabled. Phone authentication/contact actions are not covered.

## Companies and branches

| Company ID | Company | Branch ID | Branch |
|---:|---|---:|---|
| 3 | Kuwait Roadside Assistance | 3 | Hawally Branch |
| 3 | Kuwait Roadside Assistance | 4 | Salmiya Branch |
| 4 | Gulf Auto Services | 5 | Farwaniya Branch |

Addresses and coordinates are synthetic public-area examples, not private homes. Optional geographic catalog IDs and media can remain NULL; do not invent relationships or treat these as verified business locations.

## Provider vehicles and services

| Vehicle ID | Vehicle | Branch | Current driver (ID) | Services |
|---:|---|---|---|---|
| 3 | Roadside Recovery Truck | Hawally Branch | Khaled Abdullah (3) | Roadside Recovery (5), Tire Assistance (7) |
| 4 | Mobile Battery Service | Salmiya Branch | Faisal Salem (4) | Battery Assistance (6) |
| 5 | Tire Assistance Vehicle | Farwaniya Branch | Yousef Ibrahim (5) | Tire Assistance (7), Battery Assistance (6) |

All three prepared vehicles are active/online, with valid synthetic Kuwait-area coordinates, consistent company/branch/current-driver assignments, driver_vehicle links and branch_service/vehicle_service associations. Names are meaningful; optional vehicle types were not invented. Driver/company/branch phone fields are NULL. Legacy fixtures remain intact and can still appear in public catalogs; select the prepared IDs for normal meaningful examples.

## Customer cars

| Car ID | Owner | Make | Model | Year |
|---:|---|---|---|---|
| 1 | Ahmad Khaled | Toyota | Camry | 2022 |
| 2 | Ahmad Khaled | Nissan | Patrol | 2024 |
| 3 | Omar Hassan | Hyundai | Tucson | 2023 |

make/model columns are nullable VARCHAR(255), and year remains VARCHAR(191), from accepted DATA-02 migration evidence. No schema operation was repeated in DATA-03.

## Prepared request examples and status coverage

| Request ID | Account ID | Status | Channel |
|---:|---:|---|---|
| 67 | 6 | pending | app |
| 68 | 6 | contact_initiated | phone |
| 69 | 6 | accepted | app |
| 70 | 6 | completed | app |
| 71 | 6 | not_completed | app |
| 72 | 6 | cancelled | app |
| 73 | 7 | pending | app |
| 74 | 7 | completed | app |

Whole integration database: pending6, contact_initiated5, accepted5, completed6, not_completed5, cancelled5 =32 requests. New requests contain coherent histories and service links. Request71 uses materials_unavailable for not_completed; request72 uses customer_cancelled for cancelled. No historical reasons were invented. Original 24 requests and associated rows retain exact baseline fingerprints.

## Advertisements and notifications

Ads1/2: Roadside Assistance in Kuwait; Battery Support in Hawally. Both active at verification, expiration2030-12-31, NULL navigation links and embedded neutral PNG placeholder images. No remote media/delivery destination is present. Future checks should account for the fixed display window without silently extending it.

Inbox rows1/2 belong to Ahmad (unread request update and read completion); row3 belongs to Omar (unread completion). Mohammed has none. type is NULL, not all, so these examples are owner-scoped. These are database inbox entries only, not delivered pushes. New notification/device destinations remain NULL.

## Feature-to-data coverage matrix

READY means required persisted data prerequisites exist for the stated scenario. PARTIALLY READY means coverage exists with a stated data gap. MISSING DATA means a required feature dataset is absent. NOT APPLICABLE means no database dataset is required. No requested feature is wholly MISSING DATA or NOT APPLICABLE; backend Favorites membership specifically is NOT APPLICABLE.
| Feature | Data readiness | Available data and limits |
|---|---|---|
| Home | PARTIALLY READY | Active services, online providers, coordinates and two active ads exist; imagery remains placeholder/nullable. |
| Services | READY | Three meaningful active services with actual vehicle and branch offerings. |
| Advertisements | PARTIALLY READY | Two active titled ads, inert NULL links and inline PNG placeholders; realistic artwork absent. |
| Map | READY | Three online vehicles with current drivers, valid synthetic Kuwait-area coordinates and service filters. Device location/maps runtime not verified. |
| All Vehicles | READY | Prepared vehicles 3/4/5 with different service combinations; preserved legacy fixture also remains. |
| Vehicle Details | PARTIALLY READY | Provider/company/branch/driver/services available; phone/WhatsApp contact destinations and rich media deliberately absent. |
| Service Requests | READY | Eight coherent prepared requests across six statuses and two isolated owners. Read data ready; creation/contact actions not exercised. |
| Request Details | PARTIALLY READY | All eight new requests have coherent history/services and required reasons; eight original terminal histories lack reasons. |
| My Cars | READY | Ahmad has two cars, Omar one, Mohammed none; ownership and unique prepared cars verified. |
| Favorites | READY | Stable provider IDs 3/4/5 and account IDs 6/7/8 supply prerequisites. Membership remains local AsyncStorage; no backend rows are required or seeded. |
| Notifications | READY | Three owner-scoped inbox examples with read/unread states; no broadcast data. Push delivery is disabled and outside this readiness claim. |
| Account isolation | READY | Separate car/request/inbox owners plus an empty account; actual API authorization/storage isolation not runtime-tested. |
| Empty states | PARTIALLY READY | Mohammed has zero cars, requests and inbox notices. Global catalog emptiness and actual device Favorites storage state are not supplied/verified. |
## Known limitations

- Eight preserved legacy cancelled/not_completed history entries lack reason links. Use the eight prepared requests for coherent history/reason scenarios. Do not repair legacy history without separate authorization.
- Ads use inline placeholder imagery; rich company/driver/vehicle/service media and real campaign artwork are not supplied. Rendering/visual acceptance is unverified.
- NULL phone fields deliberately prevent meaningful phone-auth/call/WhatsApp destination testing. Do not substitute a real user's number. Push delivery and real external destinations are not prepared or accepted.
- Empty account-specific lists exist; global catalog emptiness, local Favorites membership and storage races require separately scoped verification. There is no need for a backend Favorites seed.
- Backup checksum/decrypt/coverage evidence is available, but restore rehearsal is Not Run and verified recoverability is NOT claimed. DPAPI requires the same Windows installation/machine keys; backup remains local to the same host.
- DATA-03 did not exercise application UI, APIs, authentication, authorization enforcement, native storage, Android, network isolation or delivery. Existing B6 and other runtime/tooling deferrals remain unchanged.

## Reusing the dataset

1. Choose the account/scenario and prepared provider/car/request IDs above. Reuse these accounts rather than creating per-feature users or fixtures.
2. Obtain authorization for the actual testing actions. DATA-03 itself authorizes only read-only data verification; it does not authorize login, token issuance, runtime HTTP/Android actions or writes. Preserve the permanent environment and its existing execution-time guards.
3. Keep credentials/tokens private and retain the established runtime isolation rules. New synthetic contacts are safe data, not proof that every legacy destination or future application flow is safe.
4. For read-only checks, verify exact integration/server identity, use a read-only session/transaction and scoped queries. Never rerun backup/preparation/migration scripts just to begin a feature test.
5. Any future test that changes data must have its own explicit scope and preservation/cleanup agreement; the permanent baseline must not be reset, overwritten or silently reseeded. Prepared record drift must be reviewed rather than repaired automatically.
6. Keep test results separate from this data-readiness reference. When records change in an authorized future task, update the reference using actual evidence.

## Backup evidence and location policy

Existing encrypted backup: DATA-02_LOCAL/backup.sql.dpapi, outside application repositories and restricted to workspace owner, execution account and SYSTEM. DATA-02 evidence covers42 tables/138 original rows, successful dump, per-table schema/row coverage and successful decrypt/SHA256 roundtrip. DATA-03 rechecked encrypted file checksum only; it did not decrypt again, create a backup or perform a restore. Recovery instructions: DATA-02_LOCAL/RECOVERY.md. Full checksums and private evidence stay in that restricted package. Recovery requires separate approval; checksum/decryption alone do not establish recoverability.

Current state: dataset accepted with documented limitations for future authorized testing. No automatic runtime testing, preparation rerun or Git closure. STOP.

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

## B7.6d — delivery test data isolation (2026-12-20)

- Permanent integration dataset and accounts were not touched. Delivery tests ran only through the guarded `yamak_test_disposable` PHPUnit entry point and cleaned up their own synthetic users, tokens, installations, notifications and delivery rows.
- New delivery-attempt migration exists as source only and was not applied to `yamak_integration_test`; no push token, fixture, inbox row, receipt or delivery record was created in the permanent dataset.
- Limitations: no real device/test installation allowlist, live push send, provider receipt polling or owner runtime acceptance. B7.6e remains unstarted. Notion remains ChatGPT-managed.

## B7.6e — pre-authorization data check (2026-12-20)

- Reused permanent dataset without modification. Read-only integration check confirmed AppUser 6 (Ahmad Khaled) active with 2 canonical inbox rows. Pending migrations: push installations and delivery attempts. No push installation or delivery row exists/was created, and permanent data was not changed.
- Synthetic account passes the data prerequisite; device registration/token and real push remain NOT VERIFIED until the owner authorizes the exact migrations, maintains writer exclusion/fresh backup, and approves one test installation/push. Notion remains ChatGPT-managed.
