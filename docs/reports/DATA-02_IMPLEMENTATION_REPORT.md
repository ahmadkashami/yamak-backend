# DATA-02 — Permanent Realistic Integration Dataset Implementation Report

Date: 2026-12-13. Status: IMPLEMENTED / DATABASE VERIFICATION PASSED. Application runtime acceptance NOT RUN.

## 1. Authorization and exact scope

DATA-01 was accepted. DATA-02 authorized a restricted local target backup, ONLY the existing car-column widening migration on integration, and additive realistic data preparation with stable mappings. Existing-record name changes were optional only for positively identified synthetic accounts. This implementation made ZERO existing-record display-name corrections: all original records, names, primary keys and relationships remain unchanged. New meaningful accounts supply normal testing coverage. No source records were copied because DATA-01 found no useful missing domain coverage there; existing target reason catalog and domain rules were reused.

Notion: https://app.notion.com/p/435504cf860e81ee81f2cee54ff03b14 ; ChatGPT manages updates. No Notion edit performed.

## 2. Execution-time identity and safety

All connection phases positively selected and verified the exact database before inspection or mutation against the existing approved six-field MySQL server baseline. Each new connection corroborated the unique IPv4 local listener and approved C:/xampp_new/mysql/bin/mysqld.exe executable. Target: 127.0.0.1:3306/yamak_integration_test. Source: yamakdb_prod_test, read-only. Disposable: yamak_test_disposable, read-only fingerprint verification only, no automated tests or writes. Production was never connected.

No environment acceptance, enrollment, guard redesign, environment/configuration edits or application bootstrap occurred. Existing DatabaseSafety/TestExecutionGuard infrastructure was preserved; the isolated process uses their approved baseline and listener validation without invoking destructive PHPUnit flows. PDO multi-statements were disabled. No HTTP, Android, application startup, tokens or runtime tests.

One other idle target connection was observed. No active target operation was present at execution gates. A task-specific named lock serialized this process; the data transaction additionally used SERIALIZABLE isolation and locked every existing target table's rows/ranges FOR UPDATE before writes. Snapshots were compared after backup, before migration, before insertion, inside the transaction and after commit. No other session was killed or modified. No global maintenance or environment-wide change was made; this is bounded drift/transaction protection, not a claim that every external client was administratively paused.

## 3. Backup and recovery readiness

PASSED. Approved local MariaDB mysqldump 10.4.32 completed with exit0, empty stderr and successful completion footer. Used a consistent transaction snapshot of InnoDB tables, with triggers/routines/events options. All 42 expected CREATE TABLE statements and all 138 individual INSERT row statements matched the per-table baseline counts. Pre/post backup target row and schema fingerprints were identical. The dump intentionally contains no DROP/DELETE/TRUNCATE or database creation/selection statements.

Backup and full evidence reside under access-restricted, local-only DATA-02_LOCAL/, outside both application Git repositories. Directory inheritance is disabled; access is limited to the workspace owner, the execution account and SYSTEM. Encryption: Windows DPAPI LocalMachine. Encrypted file was read back, decrypted and SHA256 matched against the verified plaintext dump; temporary plaintext SQL and client credential file were removed. Hashes, sizes and detailed evidence are private. SQL-row hashes were retained per original row; no original contact/token values appear in this report.

Credible recovery instructions are in DATA-02_LOCAL/RECOVERY.md: reverify exact identity, obtain separate recovery authorization, preserve the then-current target, decrypt on the same Windows installation, verify checksums, and use the schema/data backup only through a reviewed recovery procedure. Never import it over populated target tables. Recovery requiring target reconstruction, row removal or narrowing needs separate authorization. No restore/rehearsal, new database or destructive recovery action was performed. Backup is on the same local host; it is a rollback safeguard, not independently verified off-host disaster recovery. The account with ACL access also needs the same Windows machine DPAPI keys.

## 4. Actual migration result

PASSED: executed the existing `2026_12_12_000001_widen_user_cars_make_and_model_columns.php` up() through an isolated Illuminate Schema builder bound to the identity-verified PDO connection. No Laravel application providers, artisan migration discovery/execution, or model events were started. All migration files were compared with the ledger first; this was the ONLY pending migration. The ledger was recorded once after actual column verification.

| Column | Before | After |
|---|---|---|
| user_cars.make | VARCHAR(191), nullable | VARCHAR(255), nullable |
| user_cars.model | VARCHAR(191), nullable | VARCHAR(255), nullable |
| user_cars.year | VARCHAR(191), nullable | Unchanged |

Existing defaults, utf8mb4_unicode_ci collation, other columns, keys, indexes and relationships were preserved. Migration count 24 -> 25. Source/disposable schema fingerprints remained unchanged. This DDL autocommits independently of the later data transaction. The existing migration is forward-only; no rollback/down() or narrowing was attempted.

## 5. Before/after table counts

Physical rows, including soft-deleted rows. Total target rows 138 -> 211: 72 additive dataset records plus one migration ledger row.

| Table | Before | After | Delta |
|---|---:|---:|---:|
| ads | 0 | 2 | 2 |
| app_settings | 0 | 0 | 0 |
| app_users | 3 | 6 | 3 |
| branch_service | 0 | 5 | 5 |
| branches | 1 | 4 | 3 |
| cities | 0 | 0 | 0 |
| companies | 1 | 3 | 2 |
| countries | 0 | 0 | 0 |
| driver_vehicle | 0 | 3 | 3 |
| drivers | 1 | 4 | 3 |
| failed_jobs | 0 | 0 | 0 |
| images | 0 | 0 | 0 |
| migrations | 24 | 25 | 1 |
| model_has_permissions | 0 | 0 | 0 |
| model_has_roles | 0 | 0 | 0 |
| onboarding_slides | 0 | 0 | 0 |
| onboardings | 0 | 0 | 0 |
| password_reset_tokens | 0 | 0 | 0 |
| permissions | 0 | 0 | 0 |
| personal_access_tokens | 13 | 13 | 0 |
| request_idempotency_keys | 2 | 2 | 0 |
| request_reasons | 10 | 10 | 0 |
| request_service | 25 | 33 | 8 |
| role_has_permissions | 0 | 0 | 0 |
| roles | 4 | 4 | 0 |
| service_request_status_histories | 25 | 41 | 16 |
| service_request_status_history_reasons | 1 | 3 | 2 |
| service_requests | 24 | 32 | 8 |
| services | 2 | 5 | 3 |
| states | 0 | 0 | 0 |
| user_cars | 0 | 3 | 3 |
| user_notifications | 0 | 3 | 3 |
| user_otps | 0 | 0 | 0 |
| users | 1 | 1 | 0 |
| vehicle_service | 0 | 5 | 5 |
| vehicles | 1 | 4 | 3 |
| website_carousels | 0 | 0 | 0 |
| website_features | 0 | 0 | 0 |
| website_service | 0 | 0 | 0 |
| website_sliders | 0 | 0 | 0 |
| website_themes | 0 | 0 | 0 |
| websites | 0 | 0 | 0 |

## 6. Permanent test accounts and record mappings

| Customer | Target app_user_id | Safe email | Coverage |
|---|---:|---|---|
| Ahmad Khaled | 6 | ahmad.khaled@yamak.example.invalid | Toyota Camry 2022, Nissan Patrol 2024, six request statuses, read/unread inbox examples |
| Omar Hassan | 7 | omar.hassan@yamak.example.invalid | Hyundai Tucson 2023, independent pending/completed requests and isolated inbox |
| Mohammed Ali | 8 | mohammed.ali@yamak.example.invalid | Empty: no cars, requests or notifications |

Fresh random test-only passwords were generated and stored only in DATA-02_LOCAL/credentials.json, under the restricted ACL. All six customer/driver credential hashes were checked with password_verify without authentication or token issuance. Synthetic customers are marked email-verified so a separately authorized password login does not require a verification-message flow. Phone/device-token fields are NULL and notifications disabled. No phone-based testing or login was performed. Private credentials must not be pasted into Git, reports or Notion.

New entity mappings (names are synthetic):

| Entity | ID | Meaningful display name |
|---|---:|---|
| ads | 1 | Roadside Assistance in Kuwait |
| ads | 2 | Battery Support in Hawally |
| branches | 3 | Hawally Branch |
| branches | 4 | Salmiya Branch |
| branches | 5 | Farwaniya Branch |
| companies | 3 | Kuwait Roadside Assistance |
| companies | 4 | Gulf Auto Services |
| app_users | 6 | Ahmad Khaled |
| app_users | 8 | Mohammed Ali |
| app_users | 7 | Omar Hassan |
| drivers | 3 | Khaled Abdullah |
| drivers | 4 | Faisal Salem |
| drivers | 5 | Yousef Ibrahim |
| user_notifications | 1 | Your roadside request is being reviewed |
| user_notifications | 2 | Roadside assistance completed |
| user_notifications | 3 | Your tire assistance is complete |
| services | 6 | Battery Assistance |
| services | 5 | Roadside Recovery |
| services | 7 | Tire Assistance |
| vehicles | 3 | Roadside Recovery Truck |
| vehicles | 4 | Mobile Battery Service |
| vehicles | 5 | Tire Assistance Vehicle |

Additional new-record ID mapping:

| Table | New IDs |
|---|---|
| ads | 1, 2 |
| app_users | 6, 7, 8 |
| branch_service | 1, 2, 3, 4, 5 |
| branches | 3, 4, 5 |
| companies | 3, 4 |
| driver_vehicle | 1, 2, 3 |
| drivers | 3, 4, 5 |
| request_service | 51, 52, 53, 54, 55, 56, 57, 58 |
| service_request_status_histories | 64, 65, 66, 67, 68, 69, 70, 71, 72, 73, 74, 75, 76, 77, 78, 79 |
| service_request_status_history_reasons | 11, 12 |
| service_requests | 67, 68, 69, 70, 71, 72, 73, 74 |
| services | 5, 6, 7 |
| user_cars | 1, 2, 3 |
| user_notifications | 1, 2, 3 |
| vehicle_service | 1, 2, 3, 4, 5 |
| vehicles | 3, 4, 5 |

Full stable logical-key -> table/ID/fingerprint mappings are private in manifest.json. Existing-record correction mapping is explicitly empty: before -> after for every original display name is unchanged. No unknown account was renamed or merged.

## 7. Added coverage and business-rule verification

Added: customers3, companies2, branches3, services3, drivers3, vehicles3, driver_vehicle3, vehicle_service5, branch_service5, cars3, requests8, request_service8, histories16, history-reason links2, ads2 and inbox notices3. Total72. Three UPDATE statements only assigned vehicle_id on drivers inserted within the SAME new-data transaction; no pre-existing record was updated.

Hawally and Salmiya belong to Kuwait Roadside Assistance; Farwaniya belongs to Gulf Auto Services. Drivers Khaled Abdullah, Faisal Salem and Yousef Ibrahim respectively match these branches and vehicles. Roadside Recovery Truck offers recovery+tire, Mobile Battery Service offers battery, Tire Assistance Vehicle offers tire+battery. Current driver, driver's vehicle_id and driver_vehicle links agree. Vehicles are active/online with explicit synthetic public-area Kuwait coordinates; optional unsupported type values were not invented.

Ahmad has one request in each approved status; Omar has pending/completed requests. Requests have consistent owner/provider/branch/driver/vehicle relationships and supported service pivots. New app requests start pending; the synthetic phone-channel example starts contact_initiated without invoking a phone action. Histories start with a synthetic app_user actor and follow RequestLifecyclePolicy. Provider transitions reference the mapped synthetic driver. Cancellation uses customer_cancelled; noncompletion uses materials_unavailable, resolved from existing target reason codes. Every new history's transitions, actor identity, chronology, final request status and reason policy were checked.

Final combined status distribution:

| Status | Requests |
|---|---:|
| accepted | 5 |
| cancelled | 5 |
| completed | 6 |
| contact_initiated | 5 |
| not_completed | 5 |
| pending | 6 |

No backend Favorites table or row was added. New provider IDs3/4/5 support later Vehicle Details/Favorites verification through existing APIs and local account-scoped storage. No local Favorites content was seeded.

Ads have meaningful titles, active dates through 2030-12-31, NULL links and self-contained inline neutral PNG placeholders. This avoids remote images and external destinations; realistic campaign artwork and actual image rendering remain unverified. Inbox examples are persisted data only, scoped to Ahmad/Omar with type NULL (supported nullable field); no type=all broadcast row was added, preserving the empty account's notification isolation. No push was sent.

## 8. Preservation, idempotence and integrity

PASSED: every original row in all target tables retained its exact row fingerprint, including all 24 original requests, 25 existing request-service links, 25 history entries, one history-reason link, accounts, provider fixtures and 13 access-token rows. OTP/idempotency/admin/role records were preserved. No active tokens, source credentials or device destinations were copied or issued.

PASSED: 50 declared FK relationship checks returned zero orphans; the undeclared branch_service.service_id relation was also checked. Ordered PK/FK/unique/index metadata matched DATA-01 exactly. New car ownership, empty-account isolation, service combinations, driver assignments, request tenant alignment and new history policies passed. Source/disposable complete per-table row and schema fingerprints matched their before states. Their only access in this task was read-only verification.

PASSED: a subsequent controlled apply invocation resolved the committed mapping and verified exact mapped rows, with ZERO INSERTs and ZERO UPDATEs and unchanged counts. Existing-row collisions/ambiguous matching stop execution rather than overwrite. New identities use target-generated IDs; no source PK is reused. Successful manifests retain full row fingerprints, so later user edits cause a safe conflict requiring review rather than silent reset/reinsertion.

Process files: DATA-02_LOCAL/common.php, backup.php, migrate.php, prepare.php and verify-final.php. They are local CLI-only controls, outside application source/Git, with no production-accessible endpoint. prepare.php defaults to verify; apply must be explicitly selected only for an authorized execution. First execution requires the verified backup, completed migration and exact baseline. Manifest is written before COMMIT and finalized after COMMIT; if commit receipt writing is interrupted, the precommit manifest can be accepted only when every mapped row/ID/fingerprint matches. Missing/partial/mismatched mappings STOP; no blind reinsert. Failed transactions roll back. AUTO_INCREMENT gaps may remain after failures; no existing IDs are renumbered. The targeted migration is a one-time phase, not rerun by dataset replay.

## 9. Privacy and external side effects

New names/addresses/coordinates are synthetic. Contacts use reserved .invalid emails; customer/driver/company/branch phone fields are NULL. No guessed real Kuwaiti phone range was used. New customers have notifications_enabled=false, notification_token=NULL, fcm_token=NULL and no OTP/reset credentials. No personal homes, identity documents, real photos or remote image destinations were copied.

Database safety inspection found zero target triggers, events or routines, event_scheduler OFF, and no active CONNECT/FEDERATED external-storage plugin. Direct PDO data writes did not load application providers, mail/SMS/WhatsApp/FCM clients, queues, model events or authentication controllers. Thus this process initiated no external delivery. Its only persisted notification activity was the three authorized inbox inserts. No global host egress monitoring or runtime delivery acceptance is claimed; existing untouched destinations are not certified safe for future application actions. Future runtime work must retain the existing isolation gates, especially for legacy records or contact workflows.

## 10. Limitations and honest validation status

- Eight ORIGINAL cancelled/not_completed history entries lack reason links. This pre-existing policy gap is now measured; original history was preserved and no repair was authorized. All NEW histories passed the current policy. Do not treat legacy histories as clean lifecycle examples.
- Ads use inline placeholder imagery. Actual image/UI rendering, accessibility and visual acceptance are NOT VERIFIED; no marketing-photo fidelity claimed.
- Phone-based auth/contact tests are not covered because phone values are deliberately NULL. Email/password rows and hashes are prepared; login, tokens and mobile account switching were NOT RUN.
- Backup restore rehearsal was NOT RUN; checksum/decryption/coverage passed, and a restricted recovery procedure exists. Same-host DPAPI dependency and same-host storage limitation remain.
- Application runtime/HTTP/Android tests, PHPUnit, builds and frontend lint/typecheck were NOT RUN: this task changed only local database preparation/evidence and documentation, with runtime tests prohibited. Existing unrelated static/runtime limitations remain unchanged.
- Initial conservative session gate encountered one idle connection and was refined to reject active operations, with full transactional locks/drift checks retained. A CLI argument-scope error stopped the first prepare invocation before DML; it was corrected, then execution and zero-write replay passed. No failed data transaction or partial dataset commit occurred.

## 11. Documentation and current state

Updated YAMAK_TEST_DATA_PLAN.md, YAMAK_ENVIRONMENT_CONFIGURATION_PLAN.md, ../../../YamakExpoNew/docs/PROJECT_CONTEXT.md and YamakExpoNew/docs/rebuild/REBUILD-PLAN.md. Created this report and the restricted DATA-02_LOCAL control/evidence/backup package. DATA-01_inventory.local.json remains the unchanged historical analysis snapshot; current counts/evidence are recorded separately. Focused documentation whitespace/link checks and Expo git diff --check passed; pre-existing whitespace in the environment plan was preserved. Private backup/credentials/manifest ACLs and absence of plaintext dump/client-credential temporaries were verified. Backend working tree remains clean; Expo pending diffs are limited to the two canonical documentation files. Existing B6 source/publication and unrelated dirty documentation were preserved. No application source, environment configuration or safety infrastructure changed; no Git staging/commit/push.

DATA-02 is implemented and database-verified. Ready for separately authorized DATA-03 verification with the limitations above. No automatic runtime tests, tokens, Android operations or Git closure. STOP.
