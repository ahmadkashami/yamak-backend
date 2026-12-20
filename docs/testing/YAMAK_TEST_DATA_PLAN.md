# DATA-01 — Permanent Realistic Integration Test Dataset

> Current workflow: [PROJECT_PLAN.md](../PROJECT_PLAN.md). Reuse the existing permanent environment and dataset. This document preserves historical configuration, identities, results and instructions; agents must not access any database or repeat provisioning/automated tests. Account inventories are historical, not reverified during cleanup.


Date: 2026-12-13. Status: DATA-03 COMPLETED — PERMANENT INTEGRATION DATASET ACCEPTED WITH DOCUMENTED LIMITATIONS. Runtime acceptance NOT RUN.

Sections 1–12 retain the DATA-01 analysis baseline; section 13 records DATA-02 implementation. Section 14 is the current DATA-03 read-only acceptance state. Historical execution boundaries do not authorize new operations.

## 1. Owner requirements and boundary

Build a permanent, reusable Kuwait-market dataset using suitable local source data and realistic synthetic supplements. Preserve existing integration records and numeric IDs; no per-feature provisioning. Favorites remain account-scoped local AsyncStorage IDs, with no backend Favorites table. This task permits read-only inspection and documentation only. No data transfer, DML, DDL, migrations, seeders, imports, restores, token creation, runtime tests, environment/source/safety changes, database creation or Git mutations. Never access Production. Notion task: https://app.notion.com/p/435504cf860e8110a4efe0babe018279 ; ChatGPT manages updates; no Notion edit performed here.

## 2. Verified database identities and evidence

Source: `127.0.0.1:3306/yamakdb_prod_test` (local source, strictly read-only).
Target: `127.0.0.1:3306/yamak_integration_test` (permanent integration dataset).
Automated PHPUnit: `yamak_test_disposable` (not connected or inspected).

Local listener was uniquely observed at 0.0.0.0:3306, with executable `C:/xampp_new/mysql/bin/mysqld.exe`. Both PDO connections selected the exact intended database using SELECT DATABASE(); all six server identity fields (hostname, port, server_id, datadir, version, version_comment) matched the existing approved TestExecutionGuard baseline before metadata or records were inspected. No baseline enrollment or environment acceptance repeated. CIM access was denied; Get-Process supplied the executable identity successfully. Baseline and credentials were read internally and are not reproduced.

Inspection used standalone PHP/PDO, existing Composer autoload and parsed integration credentials without Laravel application/provider/test bootstrap. Each connection used session READ ONLY transactions, subsequently rolled back; only SELECT metadata/count/aggregate queries followed identity verification. Multi-statements disabled. No application hooks or external messaging executed. Session SET/transaction control changed no persisted data or configuration. Existing destructive PHPUnit guards were neither invoked against these databases nor altered. Machine-local sanitized metadata evidence: `DATA-01_inventory.local.json` (no record payloads, names, contacts, credential/token values or host identity values).

Counts are physical rows, including soft-deleted records. Different read-only snapshots were used for metadata/counts and aggregate checks; future implementation must recheck drift. Existence/counts do not certify app visibility or full lifecycle validity.

## 3. Schema comparison and migration compatibility

Source has 39 tables; target has 42. All source tables exist in target. Target-only tables: request_reasons, service_request_status_histories, service_request_status_history_reasons. Source records 22 migrations; target records 24. Target adds the two 2026_11_04 tracking/lifecycle migrations. Source service_requests lacks vehicle_id, channel, latitude and longitude; its status default is active, while target defaults pending. Other shared column definitions match in the inspected metadata, including types, nullability, defaults, extra and collation. Full columns/keys/indexes are preserved in the local metadata artifact.

IMPORTANT: both databases still have user_cars.make/model varchar(191), and neither records `2026_12_12_000001_widen_user_cars_make_and_model_columns`. Current source migration expects varchar(255). No migration was run. Proposed short car names fit 191, but full current Edit Car API schema compatibility remains unresolved; separately authorize schema remediation if required. Do not silently run it as a dataset operation or claim complete migration compatibility.

All inspected tables in both databases use InnoDB. Primary/foreign keys and unique indexes were inspected in both databases. Declared FK orphan counts are zero. This does not validate polymorphic actors, undeclared relations, company/branch consistency or complete history semantics. Preserve all FK enforcement. Important unique keys: app_users.email; drivers.email; users.email/mobile; roles and permissions(name,guard_name); country_code; vehicle_service(vehicle_id,service_id); driver_vehicle(driver_id,vehicle_id); branch_service(branch_id,service_id); request_service(service_request_id,service_id); history reasons(status_history_id,reason_id); reason code; idempotency(app_user_id,key). Do not assume names are unique. Full constraint inventory appears below.

## 4. Table-level inventory

Source / target exact COUNT(*) results:

| Table | Source | Target |
|---|---:|---:|
| ads | 0 | 0 |
| app_settings | 0 | 0 |
| app_users | 1 | 3 |
| branch_service | 0 | 0 |
| branches | 0 | 1 |
| cities | 0 | 0 |
| companies | 0 | 1 |
| countries | 0 | 0 |
| driver_vehicle | 0 | 0 |
| drivers | 0 | 1 |
| failed_jobs | 0 | 0 |
| images | 0 | 0 |
| migrations | 22 | 24 |
| model_has_permissions | 0 | 0 |
| model_has_roles | 0 | 0 |
| onboarding_slides | 0 | 0 |
| onboardings | 0 | 0 |
| password_reset_tokens | 0 | 0 |
| permissions | 0 | 0 |
| personal_access_tokens | 0 | 13 |
| request_idempotency_keys | 0 | 2 |
| request_reasons | Absent | 10 |
| request_service | 0 | 25 |
| role_has_permissions | 0 | 0 |
| roles | 4 | 4 |
| service_request_status_histories | Absent | 25 |
| service_request_status_history_reasons | Absent | 1 |
| service_requests | 0 | 24 |
| services | 0 | 2 |
| states | 0 | 0 |
| user_cars | 0 | 0 |
| user_notifications | 0 | 0 |
| user_otps | 0 | 0 |
| users | 1 | 1 |
| vehicle_service | 0 | 0 |
| vehicles | 0 | 1 |
| website_carousels | 0 | 0 |
| website_features | 0 | 0 |
| website_service | 0 | 0 |
| website_sliders | 0 | 0 |
| website_themes | 0 | 0 |
| websites | 0 | 0 |

## 5. Reusable data and missing coverage

The assumed rich source dataset is absent. Its only populated tables are app_users(1), users(1), roles(4), migrations(22). Source customer name matches the bounded technical-name pattern; no realistic customer/provider/request records are available for bulk reuse. Raw names/contact data were not exported. Preserve target roles/admin identity and map semantic role name+guard only after private review; do not copy source authentication material or migration ledger.

Target has three technically named customers and one technically named company, branch, driver and vehicle; both service names match the same heuristic. Pattern matching is a quality signal, not a full human-name classification. Keep these legacy records/IDs intact. Add realistic separate records rather than renaming fixtures whose behavior may depend on them. Existing target requests: pending4, contact_initiated4, accepted4, completed4, not_completed4, cancelled4; request_service25; histories25; history reasons1. Reuse as historical regression coverage only after owner/relationship/history audit. One reason link is insufficient to certify all cancellation/noncompletion histories; full policy audit remains a DATA-02 precondition. Source has no request history to transfer.

Missing: customer cars; meaningful populated and empty reusable accounts; multiple providers/branches/drivers/vehicles; all vehicle_service and driver_vehicle links; branch_service links; advertising; notification inbox examples; geographic catalogs; optional image/onboarding content. The existing single online vehicle has no service pivot, so online status alone does not prove it is eligible for requests. Geographic catalogs need supplementation only for flows that actually require them; nullable location FKs do not justify inventing geography relationships.

There is no separate request-status catalog table: status is a string governed by RequestLifecyclePolicy. Notifications are supported by user_notifications/AppUser relations; delivery and mobile screen acceptance were not exercised. Optional onboarding/images/settings/web content remain zero, outside the minimum core manifest unless their existing screens require coverage.

## 6. Transfer mappings and collision policy

Prefer NO source entity transfer: it adds no missing domain coverage and introduces identity/privacy collisions. Matching numeric IDs exist for app_users(1), users(1), roles(4), migrations(22). An ID collision is not proof of identical records. Never overwrite, merge by ID, copy tokens or copy migration bookkeeping.

For any later owner-approved source reuse, maintain an external local versioned mapping manifest keyed by (source database, table, source PK) -> target PK, with sanitized expected values and manifest revision. No new backend mapping table. Existing target IDs remain unchanged; new entities use target-generated IDs. Map unique natural keys only after comparing sanitized identity and domain semantics; conflict means STOP, not update/ignore. Include soft-deleted rows in collision checks. For nonunique-name entities use recorded target ID plus expected fingerprints; refuse ambiguity and missing/mismatching mappings. Store technical manifest keys outside user-facing fields. Atomic writes and manifest recovery must handle a crash after database commit but before mapping-file replacement: recover by unique synthetic email where available, otherwise bounded fingerprint review; never blindly reinsert.

Dependency mapping: companies -> branches; services -> branch_service; app_users -> user_cars/notifications/requests; drivers and vehicles require two-pass nullable circular assignment (insert parents with nullable links, then assign vehicle.current_driver_id and driver.vehicle_id); driver_vehicle and vehicle_service use mapped IDs; requests map customer/company/branch/driver/vehicle consistently; request_service uses mapped services; histories map request and actors; history-reason pivot maps immutable reason codes to target IDs. Validate actor_type/actor_id explicitly (not all are FKs). Resolve existing target request_reasons by code, preserving its approved Arabic labels. Never fabricate retrospective history or actors for existing requests. New examples get explicitly synthetic coherent histories.

## 7. Proposed realistic synthetic manifest (not inserted)

| Entity | Proposed records and purpose |
|---|---|
| App users | Ahmad Khaled: populated primary; Omar Hassan: populated isolation; Mohammed Ali: empty account with zero cars/requests/inbox. |
| Synthetic emails | ahmad.khaled@yamak.example.invalid; omar.hassan@yamak.example.invalid; mohammed.ali@yamak.example.invalid. Check uniqueness including deleted rows. |
| Companies | Kuwait Roadside Assistance / مساعدة الطرق الكويتية; Gulf Auto Services / الخليج لخدمات السيارات. |
| Branches | Hawally Branch and Salmiya Branch under Kuwait Roadside Assistance; Farwaniya Branch under Gulf Auto Services. |
| Drivers | Khaled Abdullah (Hawally), Faisal Salem (Salmiya), Yousef Ibrahim (Farwaniya); unique example.invalid emails; fresh test-only password hashes if separately approved. |
| Services | Roadside Recovery / سحب المركبات; Battery Assistance / مساعدة البطارية; Tire Assistance / مساعدة الإطارات. Preserve existing services; do not equate fixture labels by guess. |
| Provider vehicles | Roadside Recovery Truck (vehicles.model_name, Hawally, Khaled); Mobile Battery Service (Salmiya, Faisal); Tire Assistance Vehicle (Farwaniya, Yousef). No invented vehicles.name column. |
| Relationships | Each driver paired with its vehicle in current_driver_id, vehicle_id and driver_vehicle; recovery truck offers recovery+tire; battery vehicle offers battery; tire vehicle offers tire+battery; branch_service mirrors actual offerings. |
| Customer cars | Ahmad: Toyota / Camry / 2022 and Nissan / Patrol / 2024. Omar: Hyundai / Tucson / 2023. Mohammed: none. Store make/model/year separately. |
| Requests | Ahmad: one per six supported statuses; Omar: independent pending and completed requests; Mohammed: none. Map all service/vehicle/driver/provider links and request-time public synthetic Kuwait locations. |
| Advertising | Roadside Assistance in Kuwait; Battery Support in Hawally. Existing title/link/photo/date/status fields only; local bundled image and inert example.invalid link; active display window selected at implementation, never real tracking URL. |
| Inbox | Ahmad: one unread request update and one read completion notice; Omar: one isolated notice; Mohammed: none. user_notifications fields only, no push dispatch. Confirm supported type semantics before insertion. |

Proposed account names are meaningful and fictional, never opaque fixture names. Preserve roles/status/platform/type vocabulary from actual validators; exact branch/vehicle statuses and optional type values must be checked before execution rather than invented here. Use short validated text within current widths. Phone fields: NULL where allowed; otherwise use a validation-compatible non-dialable placeholder approved after checking the actual flow. No unverified Kuwaiti number range is asserted safe. No real +965 destination. This phone requirement remains unresolved for phone-based login testing and must block any delivery-capable implementation path.

Request channels are app, phone, whatsapp; app starts pending, contact channels start contact_initiated. Allowed transitions: pending/contact_initiated -> accepted/cancelled; accepted -> completed/not_completed/cancelled. No transition out of terminal states or contact_initiated -> pending. Cancellation/noncompletion require existing reason codes; other requires a note. Assign only synthetic actors for new histories, matching actual policies. Do not call outbound contact channels while populating data. Favorites use these provider vehicle IDs only in local account AsyncStorage during later authorized UI tests; do not seed server Favorites.

## 8. Privacy and sanitization

Sensitive fields identified from schema: names, emails, phone/mobile/phone_num, addresses/block/street/zip, birth_day, gender, driver_license/license dates, photos/media paths, customer/provider/request coordinates, password hashes, reset_pass_code/reset_pass_expire_date, notification_token/fcm_token, last_login, OTP/reset/access token data, idempotency keys/payload fingerprints, free-text notification bodies/history notes and job payloads. Treat source users/app_users as private even though their labels look synthetic.

Allowlist fields per table; exclude all source passwords, access/reset/OTP/device tokens, sessions, failed_jobs and idempotency rows. Replace any approved source personal names with manifest names; emails use example.invalid; addresses describe public synthetic locations, never homes; dates/notes/photos must be synthetic. Never copy remote media URLs blindly: use approved local assets, otherwise mark media coverage pending. New credentials must be fresh test-only hashes with secrets handed off privately, never recorded in this plan. Set notification destinations NULL and notifications_enabled false on new accounts; keep existing target credentials/tokens untouched (13 tokens are present; validity/ownership not inspected). Revocation needs separate authorization.

Before DATA-02 writes, verify runtime egress isolation for email/SMS/WhatsApp/FCM/webhooks and queues. Mail log alone is insufficient. Prefer direct transactional inserts that bypass app events; inspect actual hooks first and do not invoke runtime delivery. No configuration/firewall changes authorized here. Existing destinations are not certified safe, so application runtime tests remain out of scope.

## 9. Backup and recovery recommendation

Before authorized writes: pause conflicting target writers by agreed operator procedure, reverify approved listener/server/database, and take an encrypted/access-restricted logical target backup including schema, data, triggers and routine/event definitions where supported. Use consistent transaction snapshot only after confirming transactional engines; otherwise stop and agree a non-destructive consistency procedure. Record checksum, tool version and restore instructions without secrets. Backup may include existing tokens/PII and must remain outside Git. No backup or restore executed now; no source dump needed.

Keep a task-local insertion journal of new IDs and immutable before-state evidence; all dataset writes in one target transaction, no DDL or FK disabling. Error -> rollback. After commit, prefer preserving dataset and corrective additive work; deletion/restore is NOT authorized by this plan. Any recovery that removes rows or restores over target requires separate owner authorization and review. Restore rehearsal must use an already authorized isolated destination; do not create another database.

## 10. Safe DATA-02 sequence

1. Obtain explicit implementation scope; preserve permanent environment, existing dirty work and accepted guard infrastructure.
2. Resolve schema widening decision separately; no implicit migrations. Finalize validation-compatible inert phone values, credential handoff, notification types and local media. Verify existing history semantics before labeling old rows reusable.
3. Recheck exact approved identities, metadata, counts, constraints and drift; fail closed. Verify target transactional engines, writer coordination and outbound isolation without creating credentials/tokens or repeating environment enrollment.
4. Take approved target backup and verify checksum/access/recovery procedure. Finalize allowlisted versioned manifest, stable mappings and dry-run counts/conflicts; abort on ambiguity.
5. Execute separately approved additive transaction, parent order then circular assignments/pivots then dependent rows. Source connection remains READ ONLY; target only. No fixture renames, existing-row rewrites, destructive action, schema changes or token generation.
6. Verify synthetic rows/mappings, business invariants and existing-record preservation inside transaction. Commit only if checks pass; journal IDs and recovery evidence securely.
7. Rerun idempotent dry-run: zero planned inserts/updates for identical manifest; no new duplicates. Document actual counts, IDs privately and validation status. UI/login/UAT remains separately authorized.

## 11. Verification criteria and current validation

Passed: exact source/target identities and baseline; table/column/PK/FK/unique metadata inventory; physical row counts; migration-list comparison; declared FK orphan aggregates (zero); bounded technical-name aggregates; shared numeric-ID collision counts; source policy inspection.

DATA-02 criteria: unchanged original rows/IDs and token/OTP counts; no source changes; expected additive count deltas; unique emails and pivots; no FK or logical tenant/actor orphans; matching driver assignments; online current-driver vehicles with actual service pivots; customer car ownership; isolated empty account; coherent channel/status/history/reasons; safe contacts/assets; no delivery/jobs; repeat run changes zero rows. Existing legacy history issues must be documented, not silently repaired. Counts include deleted rows, so verify active visibility separately when authorized.

Not Run: application runtime/HTTP/Android tests, login/token issuance, PHPUnit, builds, lint/typecheck, backup/restore, transfer/idempotency execution or delivery acceptance. This documentation-only task does not invoke Expo tooling or change app source/configuration.

## 12. DATA-01 completion state (historical; superseded by section 13)

DATA-01 complete as analysis and plan. DATA-02 is ready for owner review and bounded implementation authorization, with explicit preconditions above; NOT ready for unconditional execution or full schema/runtime acceptance. Main finding: source contributes no realistic domain dataset, so additive synthetic supplementation is recommended. No data was transferred or modified. STOP.

## Appendix: inspected target constraints

Full per-column types/nullability/defaults/extra/collation and both schemas' ordered index/FK metadata are in DATA-01_inventory.local.json. The following compact list makes primary/unique keys and FK dependencies reviewable without private records.
- ads: PRIMARY (id). FK: none declared.
- app_settings: PRIMARY (id). FK: none declared.
- app_users: app_users_email_unique (email); PRIMARY (id). FK: none declared.
- branch_service: branch_service_branch_id_service_id_unique (branch_id, service_id); PRIMARY (id). FK: branch_id -> branches.id.
- branches: PRIMARY (id). FK: city_id -> cities.id; company_id -> companies.id; country_id -> countries.id; state_id -> states.id.
- cities: PRIMARY (id). FK: state_id -> states.id.
- companies: PRIMARY (id). FK: none declared.
- countries: countries_country_code_unique (country_code); PRIMARY (id). FK: none declared.
- driver_vehicle: driver_vehicle_driver_id_vehicle_id_unique (driver_id, vehicle_id); PRIMARY (id). FK: driver_id -> drivers.id; vehicle_id -> vehicles.id.
- drivers: drivers_email_unique (email); PRIMARY (id). FK: branch_id -> branches.id; company_id -> companies.id; vehicle_id -> vehicles.id.
- failed_jobs: failed_jobs_uuid_unique (uuid); PRIMARY (id). FK: none declared.
- images: PRIMARY (id). FK: none declared.
- migrations: PRIMARY (id). FK: none declared.
- model_has_permissions: PRIMARY (permission_id, model_id, model_type). FK: permission_id -> permissions.id.
- model_has_roles: PRIMARY (role_id, model_id, model_type). FK: role_id -> roles.id.
- onboarding_slides: onboarding_slides_onboarding_id_sort_order_unique (onboarding_id, sort_order); PRIMARY (id). FK: onboarding_id -> onboardings.id.
- onboardings: onboardings_version_unique (version); PRIMARY (id). FK: none declared.
- password_reset_tokens: PRIMARY (email). FK: none declared.
- permissions: permissions_name_guard_name_unique (name, guard_name); PRIMARY (id). FK: none declared.
- personal_access_tokens: personal_access_tokens_token_unique (token); PRIMARY (id). FK: none declared.
- request_idempotency_keys: PRIMARY (id); request_idempotency_keys_app_user_id_key_unique (app_user_id, key). FK: app_user_id -> app_users.id; service_request_id -> service_requests.id.
- request_reasons: PRIMARY (id); request_reasons_code_unique (code). FK: none declared.
- request_service: PRIMARY (id); request_service_service_request_id_service_id_unique (service_request_id, service_id). FK: service_id -> services.id; service_request_id -> service_requests.id.
- role_has_permissions: PRIMARY (permission_id, role_id). FK: permission_id -> permissions.id; role_id -> roles.id.
- roles: PRIMARY (id); roles_name_guard_name_unique (name, guard_name). FK: none declared.
- service_request_status_histories: PRIMARY (id). FK: service_request_id -> service_requests.id.
- service_request_status_history_reasons: PRIMARY (id); srs_history_reason_unique (status_history_id, reason_id). FK: status_history_id -> service_request_status_histories.id; reason_id -> request_reasons.id.
- service_requests: PRIMARY (id). FK: app_user_id -> app_users.id; branch_id -> branches.id; company_id -> companies.id; driver_id -> drivers.id; vehicle_id -> vehicles.id.
- services: PRIMARY (id). FK: none declared.
- states: PRIMARY (id). FK: country_id -> countries.id.
- user_cars: PRIMARY (id). FK: app_user_id -> app_users.id.
- user_notifications: PRIMARY (id). FK: app_user_id -> app_users.id.
- user_otps: PRIMARY (id); user_otps_phone_email_unique (phone, email). FK: none declared.
- users: PRIMARY (id); users_email_unique (email); users_mobile_unique (mobile). FK: city_id -> cities.id; country_id -> countries.id; role_id -> roles.id.
- vehicle_service: PRIMARY (id); vehicle_service_vehicle_id_service_id_unique (vehicle_id, service_id). FK: service_id -> services.id; vehicle_id -> vehicles.id.
- vehicles: PRIMARY (id). FK: branch_id -> branches.id; company_id -> companies.id; current_driver_id -> drivers.id.
- website_carousels: PRIMARY (id). FK: company_id -> companies.id; website_id -> websites.id.
- website_features: PRIMARY (id). FK: company_id -> companies.id; website_id -> websites.id.
- website_service: PRIMARY (id); website_service_website_id_service_id_unique (website_id, service_id). FK: service_id -> services.id; website_id -> websites.id.
- website_sliders: PRIMARY (id). FK: company_id -> companies.id; website_id -> websites.id.
- website_themes: PRIMARY (id); website_themes_website_id_unique (website_id). FK: company_id -> companies.id; website_id -> websites.id.
- websites: PRIMARY (id); websites_domain_url_unique (domain_url). FK: company_id -> companies.id.

## 13. DATA-02 — Implemented permanent dataset (2026-12-13)

**IMPLEMENTED / DATABASE VERIFICATION PASSED; runtime acceptance NOT RUN.** Owner accepted DATA-01 and explicitly authorized the integration-only existing widening migration, restricted backup and additive dataset preparation. Actual evidence, full before/after counts, mappings and limitations: [DATA-02_IMPLEMENTATION_REPORT.md](../reports/DATA-02_IMPLEMENTATION_REPORT.md). DATA-01 inventory JSON remains an unchanged historical snapshot.

- Backup: all42 tables/138 baseline rows covered; mysqldump exit0, clean diagnostics, verified SHA256/decrypt roundtrip. Encrypted local-only backup, private credentials, repeatable CLI controls, mappings and recovery instructions reside under restricted DATA-02_LOCAL/, outside both application repositories. Restore rehearsal Not Run; same-host DPAPI/storage dependency documented.
- Only `2026_12_12_000001_widen_user_cars_make_and_model_columns` applied through its existing up() and an isolated identity-verified Schema builder; ledger recorded once. make/model now nullable VARCHAR(255), year unchanged. DDL is separate from the later data transaction. No source/disposable schema changes.
- Added72 records:3 customers,2 companies,3 branches,3 services,3 drivers,3 provider vehicles,3 driver_vehicle,5 vehicle_service,5 branch_service,3 cars,8 requests,8 request_service,16 histories,2 history-reason links,2 ads,3 inbox notices. Total target rows138 ->211 including one migration ledger entry; requests24 ->32. No source records copied and no existing display names corrected. Three assignment updates touched only drivers inserted in the same transaction.
- Permanent accounts: Ahmad Khaled(id6), Omar Hassan(id7), Mohammed Ali(id8, empty). Synthetic .invalid emails, NULL phones/device tokens, notifications disabled; fresh private test passwords checked offline against hashes. No login or token issuance. Vehicles3/4/5 have meaningful names, current drivers and distinct service combinations. Favorites remain local AsyncStorage data.
- Existing24 requests and every original target row/relationship preserved by per-row fingerprints. All50 declared FK checks and the undeclared branch_service.service_id check passed; key/index metadata unchanged. Source/disposable full row+schema fingerprints unchanged. Controlled repeat apply invocation made zero inserts/updates.
- Execution-time exact database/server/listener checks used the existing approved XAMPP identity. Source/disposable connections were READ ONLY. Target had no triggers/events/routines, event_scheduler OFF, no external-storage plugins; standalone PDO/isolated schema execution loaded no application delivery/auth clients or providers. No external delivery initiated by this process; no host-wide delivery monitoring or future runtime safety acceptance claimed.

Limitations: eight original terminal history entries lack reason links and remain unchanged; all new histories passed current policy. Ads use inline neutral PNG placeholders; real campaign imagery/rendering unverified. Phone-based testing unavailable with NULL phones. No application runtime/HTTP/Android tests, PHPUnit/build/lint/typecheck, environment redesign/enrollment, new DB or Git mutation. Existing B6 and other deferred acceptance limitations preserved.

Current state: DATA-02 complete as database preparation, with the explicit limitations above. Next: separately authorized DATA-03 verification. No automatic runtime tests, tokens, Android or Git closure. Notion https://app.notion.com/p/435504cf860e81ee81f2cee54ff03b14 remains ChatGPT-managed; no update performed. STOP after report.

## 14. DATA-03 — Final read-only dataset acceptance (2026-12-13)

**COMPLETED — PERMANENT INTEGRATION DATASET ACCEPTED WITH DOCUMENTED LIMITATIONS.** Current local-only reusable inventory/scenarios: [YAMAK_TEST_DATA_REFERENCE.md](YAMAK_TEST_DATA_REFERENCE.md). Scope, matrix, provenance and actual verification: [DATA-03_VERIFICATION_REPORT.md](../reports/DATA-03_VERIFICATION_REPORT.md).

Only yamak_integration_test was connected, after exact database/approved server/listener verification. Read-only session/transaction confirmed; scoped SELECTs matched all 72 prepared fingerprints plus the original 24 requests, 25 request-service links, 25 histories and one history-reason link. Meaningful prepared names, duplicate prevention, car ownership, provider/company/branch/service links, six statuses, new terminal reasons, synthetic contacts and owner-scoped inbox destinations passed. Ahmad6 has2 cars/6 requests/2 inbox notices; Omar7 has1/2/1; Mohammed8 has0/0/0.

Accepted DATA-02 migration, backup coverage/decrypt evidence,50-FK/full preservation checks, zero-write replay and unchanged source/disposable evidence were reused, not rerun. Current encrypted backup checksum matches. Restore rehearsal remains Not Run; verified recoverability is NOT claimed from checksum/decryption. No backup creation, migration, preparation, environment acceptance, full schema/FK audit, source/disposable connection or application runtime/HTTP/login/token/Android operation occurred.

Data readiness: READY for Services, Map, All Vehicles, Service Requests, My Cars, Favorites prerequisites, Notifications inbox and account isolation. PARTIALLY READY for Home imagery, advertisement artwork, Vehicle Details contact/media, legacy Request Details histories and broader empty states. Exact feature matrix is in the reference/report. All 16 new history entries meet current policies; eight legacy terminal histories without reasons remain unchanged. Ads have inline placeholder images; phone/device-token fields stay NULL and push disabled. Original technical fixture labels remain preserved. Favorites membership is local AsyncStorage, not backend data. Runtime rendering, authorization and local storage acceptance remain separate.

Updated existing environment/context/rebuild references, preserving B6/unrelated changes. Added only local documentation and a private scoped verification script/evidence to the existing restricted package. Credentials/backup/manifests remain private outside Git. No Git staging/commit/push. Notion https://app.notion.com/p/435504cf860e81069c3ee6ebe283d8d6 remains ChatGPT-managed; no update performed.

Current state: DATA-01–DATA-03 dataset initiative accepted with documented limitations. Next action is reuse of the permanent accounts/IDs for a separately authorized testing task; do not recreate the environment or rerun preparation. No automatic runtime tests or Git closure. STOP.
