# DATA-03 — Permanent Integration Dataset Verification

Date: 2026-12-13. Local-only report; no credentials, tokens or original personal data.

**COMPLETED — PERMANENT INTEGRATION DATASET ACCEPTED WITH DOCUMENTED LIMITATIONS.**

## 1. Scope and evidence provenance

Final scoped read-only dataset acceptance completed. Authoritative reusable inventory: [YAMAK_TEST_DATA_REFERENCE.md](../testing/YAMAK_TEST_DATA_REFERENCE.md). DATA-02 accepted evidence was reused:42-table/138-row encrypted baseline backup, sole car-column widening migration,72 new records,24 ->32 requests,50 FK checks, preservation of original records, zero-write repeat execution, source/disposable unchanged. No preparation/migration/environment acceptance/backup creation/full schema or FK audit was repeated.

Current verification connected ONLY to `127.0.0.1:3306/yamak_integration_test`. Existing connection controls corroborated the unique approved XAMPP listener/executable and SELECT DATABASE() plus all six approved server-baseline fields before dataset queries. Session READ ONLY was asserted via @@tx_read_only=1. All checks ran in a read-only transaction, rolled back at the end. Only SELECTs and session/transaction controls were executed; no persistent DML/DDL, locks for writing, application bootstrap, runtime/HTTP/login requests, token issuance, Android or Git operations.

Private scoped checker/evidence: DATA-02_LOCAL/data03-verify.php and data03-evidence.json. It does not call backup.php, migrate.php, prepare.php or the DATA-02 full verification runner. Local PHP syntax check passed; no application tests were run.

## 2. Permanent account inventory

| Display name | Account ID | Cars | Service requests | Inbox notices | Testing scenarios |
|---|---:|---:|---:|---:|---|
| Ahmad Khaled | 6 | 2 | 6 | 2 | Populated account, multiple cars, six statuses, read/unread inbox, Favorites prerequisites |
| Omar Hassan | 7 | 1 | 2 | 1 | Independent populated account, pending/completed requests and ownership isolation |
| Mohammed Ali | 8 | 0 | 0 | 0 | Empty cars/requests/inbox; isolation/empty-state prerequisites |

Active/nondeleted names and counts matched expectations. Credentials were not exported or logged; private test credential package remains outside Git. No credential verification/authentication/token operation was repeated.

## 3. Feature data-readiness matrix

Each classification concerns persisted data prerequisites only. No runtime PASS, UI/visual acceptance or API authorization acceptance is implied. Full scenario IDs and reuse instructions are in the reference.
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
## 4. Current scoped integrity and meaningful-name results

| Check | Result | Evidence |
|---|---|---|
| Prepared records unchanged | Passed | All72 prepared table/ID/row fingerprints match the retained committed manifest; bounded queries only. |
| Meaningful prepared display names | Passed | All22 prepared customer/company/branch/service/driver/vehicle/ad/inbox labels match the synthetic manifest; no opaque fixture identifiers in those labels. |
| Duplicate prevention | Passed | Prepared labels each resolve uniquely; three cars unique per owner/make/model/year; exact account counts, driver/vehicle/service links and coherent histories detect duplicates. DATA-02 zero-insert/update replay evidence reused, not rerun. |
| Customer-car ownership | Passed | Ahmad owns Camry/Patrol, Omar owns Tucson; Mohammed owns none. |
| Company/branch relationships | Passed | Hawally/Salmiya -> Kuwait Roadside Assistance; Farwaniya -> Gulf Auto Services. |
| Driver/vehicle relationships | Passed | Three current-driver and reverse assignments match tenant/branch and unique driver_vehicle links. |
| Vehicle/branch service associations | Passed | Exact recovery+tire, battery, tire+battery sets match active services and branch offerings. |
| Request/status coverage | Passed | Eight prepared requests and32 total active requests; all six approved statuses present. |
| New histories/reasons | Passed | New history chains/chronology/final statuses pass existing lifecycle/reason policies. Request71 not_completed -> materials_unavailable; request72 cancelled -> customer_cancelled. |
| Original requests preserved | Passed | All24 original request row fingerprints rechecked and unchanged. |
| Original related rows preserved | Passed | Existing request_service25, history25 and history-reason1 fingerprints rechecked and unchanged. |
| Legacy reason gap retained | Documented limitation | Exactly8 original terminal history entries still lack reason links. No fabricated reason or repair. |
| Full FK/index/schema audit | Accepted DATA-02 evidence reused | 50 declared FK checks plus branch_service.service_id passed; keys/indexes preserved. No full audit repeated. |
| Source/disposable unchanged | Accepted DATA-02 evidence reused | Complete retained row/schema fingerprint comparison passed in DATA-02; neither database connected in DATA-03. |

Scope caveat: original legacy technical labels remain intact and may appear in public catalogs; meaningful-name verification applies to the approved prepared dataset, not a claim that every historical fixture label was renamed. All original display names were preserved in DATA-02 and DATA-03.

## 5. Privacy and contact-safety review

Passed for the prepared dataset. New customer emails use yamak.example.invalid; company/driver emails also use .invalid. Customer, company, branch and driver phones are NULL. New notification_token/fcm_token values are NULL and notifications_enabled=false. The three inbox examples are scoped to owners6/7 with NULL type, no broadcast/all row. Ads have NULL links and embedded PNG placeholders, so no external media/navigation destination is introduced. Addresses/coordinates are synthetic; no real personal data was copied into this reference/report.

The verifier loaded no application delivery/auth clients or model events and issued no DML, so it initiated no email/SMS/WhatsApp/push or inbox write. DATA-02's no-trigger/event/routine and standalone-preparation evidence is retained. No host-wide egress monitoring or future runtime delivery safety is claimed; legacy untouched destinations remain outside this prepared-contact acceptance. Privacy-safe data alone does not authorize runtime actions.

## 6. Existing backup review

| Backup aspect | Result and limit |
|---|---|
| Coverage | Accepted DATA-02 evidence:42 tables,138 original rows; successful dump and per-table schema/row coverage. |
| Checksum | Current encrypted-file SHA256 matches backup-verified.json; plaintext checksum remains retained privately. |
| Successful decryption | Existing DATA-02 read-back/decrypt/SHA256 roundtrip evidence reviewed; decryption was not repeated. |
| Location/access policy | Existing DPAPI-encrypted file remains in restricted DATA-02_LOCAL outside both application repositories; accepted ACL evidence covers owner/execution-account/SYSTEM only. No backup contents exposed. |
| Recovery documentation | DATA-02_LOCAL/RECOVERY.md reviewed; exact identity checks and separate approval required for any recovery/reconstruction. |
| Restore rehearsal | Not Run. No restore or new database created. |
| Verified recoverability | NOT CLAIMED. Checksums, dump coverage and decryption do not establish a successful restore. Same-host DPAPI key dependency and local-host storage remain limitations. |

## 7. Remaining gaps and acceptance boundary

Five feature areas are partially ready: Home imagery, advertisement artwork, Vehicle Details contact/media, legacy Request Details reasons, and broader empty states. NULL phones intentionally exclude real call/WhatsApp/phone-auth testing; no real destination should be substituted without a separately controlled requirement. Local Favorites membership/races and device visuals/location permissions are runtime concerns, not missing backend Favorites records. Notifications are inbox-data ready; push delivery is outside scope.

The prepared dataset meets the approved persistent account, populated/empty/isolation, multiple-car/provider/service and six-status requirements. Full restored-backup recoverability, production readiness and application runtime success are not accepted here. Existing B6 and unrelated deferred runtime/tooling limitations remain unchanged.

## 8. Documentation and next state

Created YAMAK_TEST_DATA_REFERENCE.md and this DATA-03_VERIFICATION_REPORT.md. Updated YAMAK_TEST_DATA_PLAN.md, YAMAK_ENVIRONMENT_CONFIGURATION_PLAN.md, ../../../YamakExpoNew/docs/PROJECT_CONTEXT.md and YamakExpoNew/docs/rebuild/REBUILD-PLAN.md. Focused whitespace/relative-link checks and Expo git diff --check passed. Current private backup/credentials/manifest/new-evidence ACL checks passed; Backend remains clean, Expo changes are limited to the two canonical docs, and both staged sets remain empty. Existing B6 and unrelated documentation were preserved. Private verification script/evidence were added to the existing restricted local package; DATA-02 backup/manifests/credentials/preparation files were not changed.

Notion: https://app.notion.com/p/435504cf860e81069c3ee6ebe283d8d6 ; ChatGPT manages updates. No Notion edit performed.

Ready to reuse this permanent dataset for future explicitly authorized testing using the reference. No environment recreation, dataset preparation rerun or per-feature synthetic user creation is needed. No automatic application tests, token issuance, writes, Android or Git closure. STOP after report.
