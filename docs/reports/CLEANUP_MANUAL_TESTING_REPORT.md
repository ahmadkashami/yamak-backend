# Yamak Cleanup and Manual Testing Report

Date: 2026-12-20. Status: **Completed at source/filesystem level, with retained safety infrastructure and verification limitations. Owner acceptance pending.** All five repositories remain on their original branches; no staging, commit, push, merge, deployment or EAS build.

## Owner acceptance and local checkpoint

2026-12-20: owner accepted cleanup/consolidation with documented limitations and authorized selective local cleanup/documentation commits across all five repositories. Existing application work remains uncommitted; no database access or automated tests/builds were repeated. Staged review exposes historical whitespace in imported Backend/Expo documents; this is retained, while the newly generated cleanup report EOF was normalized. The earlier tracked-worktree whitespace result is historical and does not mean all imported documents are whitespace-clean. STOP after the local checkpoint for owner review; no B7.6e continuation.

## Changes

| Repository | Cleanup |
|---|---|
| Backend | Removed 45 automated test classes, test fixtures/base class, placeholders, result cache, two ad hoc smoke/mutation scripts and the exclusively test-only FakeWhatsAppService. Removed Tests autoload registration and Composer test command. |
| Dashboard | Removed unused axios-mock-adapter direct dependency and its unreachable lock dependency. |
| Drivers | No owned automated suites/dependencies found; application source/configuration unchanged. Documentation/policy only. |
| Legacy Mobile | Removed Jest setup/configuration and direct test dependencies; removed the unused iOS YamakTests source/resources and their Xcode group/file references. Existing app targets, schemes, development/staging flavors and Pod dependencies preserved. |
| Expo Mobile | Removed both notification test modules, PHP test fixture, npm test command and unused check_tests.php/test_db.php diagnostics. Existing notification/auth/Firebase/EAS/application changes preserved. |

The six dirty/untracked Backend test sources were copied into `B7_INTEGRATION_LOCAL/cleanup-20261220/backend-dirty-tests.zip` outside all Git repositories, then verified byte-for-byte before deletion. Existing B7 execution/rerun/populated-migration reports retain historical results. Removed tests are not available as runnable suites; their old references in history do not authorize execution.

## Removed dependencies

- Backend: direct `mockery/mockery`; locked `mockery/mockery` and `hamcrest/hamcrest-php`.
- Dashboard: direct `axios-mock-adapter`; two unreachable lock entries removed.
- Legacy Mobile: direct `@react-native/jest-preset`, `@types/react-test-renderer`, `babel-jest`, `jest`, `react-test-renderer`; 126 unreachable lock entries removed.
- Expo: no test-only direct package dependency required removal; the test command and local fixtures were removed.
- All surviving npm locked package records are unchanged; no package versions upgraded. Existing build/lint dependencies and required transitive Jest utilities remain. PHPUnit remains because the retained safety bootstrap/guard calls PHPUnit configuration classes. Faker remains; seeders/data tooling are protected.

Package-manager resolution was attempted without scripts/network; Node shims had no active version and Composer refused offline repository resolution. Lockfiles were therefore pruned from existing dependency records only, without downloads, install hooks or vendor changes. Composer's own content-hash calculation and manifest/lock validation passed. This is not clean-install verification; installed vendor/node_modules were not reinstalled or pruned.

## Moved documentation

208 existing documents/assets were moved, not duplicated: 162 into Expo documentation, 42 into Backend, three within Legacy Mobile, and one within Dashboard.

| Former location | Current location |
|---|---|
| Each existing root PROJECT_CONTEXT.md | Same repository `docs/PROJECT_CONTEXT.md` |
| Expo `docs/rebuild/REBUILD-PLAN.md` | Expo `docs/PROJECT_PLAN.md` (authoritative plan, original history retained) |
| Expo `docs/rebuild/approve-ui/` and `new-ui/` | Expo `docs/decisions/approve-ui/` and `new-ui/` |
| Other Expo rebuild documentation/assets | Expo `docs/archive/rebuild/` |
| Expo root analysis/implementation/review reports | Expo `docs/reports/` |
| Workspace B2-B5 reports and B6 static report | Expo `docs/reports/` |
| Workspace B6 Favorites plan | Expo `docs/tasks/B6_FAVORITES_PROJECT_PLAN.md` |
| Workspace B7 Notifications feature plan | Backend `docs/tasks/B7_NOTIFICATIONS_PROJECT_PLAN.md` |
| Workspace B7 execution/concurrency/migration reports/runbook | Backend `docs/reports/` |
| Workspace YAMAK environment/data plans/reference and B7 Backend test plan | Backend `docs/testing/` (historical execution instructions explicitly superseded) |
| Workspace DATA implementation/verification and dependency audit reports | Backend `docs/reports/` |
| Backend existing `docs/migration/` | Backend `docs/archive/migration/` |
| Backend API audit/authorization documents | Backend `docs/decisions/` |
| Legacy migration checkpoint and `src/readme.md` | Legacy `docs/archive/` |
| Expo `api-test.txt` | Expo `docs/reports/EXPO_STARTUP_FAILURE.txt` (historical startup log) |

Each repository now has `docs/PROJECT_PLAN.md`, `docs/PROJECT_CONTEXT.md`, `tasks/`, `reports/`, `testing/`, `decisions/` and `archive/`. Root README/AGENTS remain in place, with links/policy updated. Expo CLAUDE remains in place. Empty requested directories have .gitkeep placeholders. Each plan is the sole repository authority; feature plans and archives retain supporting history. Markdown links and explicit moved-document paths were updated. Non-sensitive documentation is Git-visible; private evidence directories, credentials and backups remain outside the repositories.

## Preserved/classified components

- All unrelated pre-existing modified/untracked application files, including B7.6e/B7.6f work, remain byte-for-byte unchanged. The only application-tree deletion is the verified test-only FakeWhatsAppService; Expo test modules/fixtures were also removed as approved.
- All migrations, seeders, database/configuration files, environment files and integration startup tools remain unchanged. No database connection, SQL, migration, seeding, application bootstrap, startup or runtime probe occurred. Database contents were not inspected or reverified.
- `.env.testing` and `.env.testing.example`: retained unchanged as database/environment configuration and a dependency of preserved safety paths. Never publish the private environment file.
- `test_db.php`: removed unused one-off PDO diagnostic; it was not executed. `api-test.txt`: retained as the moved startup failure report.
- `DatabaseSafety`, `SafeDatabaseManager`, `TestExecutionGuard`, `ServerIdentityCandidate`, AppServiceProvider safety hooks, host lock/baseline files and integration checks/startup scripts remain intact.
- Backend `phpunit.xml`, `tests/bootstrap.php`, `scripts/yamak-test-guarded.php`, `scripts/verify-test-guard-offline.php`, `scripts/verify-server-identity-offline.php` and PHPUnit dependency remain as the existing safety chain. Removing them would break preserved guard/identity verification. They were not executed or weakened. No replacement was built.
- Required transitive test-named tooling metadata remains where shared lint/build packages need it. Historical report references and upstream package require-dev metadata intentionally remain; they are not active default test commands.

## Permanent manual workflow

All five canonical plans and root AGENTS instructions now require owner-executed manual testing, permanent environment/account/data reuse and no automated test generation/execution without an explicit owner request. Agents must not access any database or execute commands that indirectly do so. Preserve configuration/data protection; stop database-dependent operations. No new environments, tools, scripts or replacement testing systems.

For future implemented features, record: prerequisites; the existing appropriate account without credentials; numbered steps; expected outcome; actual owner result/evidence and limitations. Mobile account IDs 6/7/8 remain documented historical primary/secondary/empty dataset accounts in the existing data reference, not freshly verified here. Dashboard/Driver/Legacy checks must use their existing appropriate accounts; no account IDs/roles were invented or created. Existing feature manual criteria and owner-reported results were preserved, not rerun.

## Verification

| Check | Result |
|---|---|
| Protected application/configuration/migration/startup hashes | Passed; only approved deletions and the moved Legacy source README differ from the protected baseline |
| Backend PHP syntax | Passed for 14 existing dirty/new application/route/migration files; lint only, no application bootstrap |
| Composer manifest and lock | Passed using standalone Composer validate, with plugins/network disabled and no install/scripts |
| All four JS manifests/lockfiles | Passed JSON parsing and manifest/lock dependency consistency; surviving package records unchanged |
| Legacy Xcode project | Passed parser check after removal of only unused test file/group references |
| Dashboard production build | Passed: Vite 8.3.2, 1263 modules, 23.18 seconds; existing installed dependencies, no DB/runtime access |
| Expo TypeScript | Failed on unchanged `src/components/app-tabs.web.tsx(27,38)` TS2322 (`/explore` route); no new diagnostics observed |
| Expo lint | Blocked: existing local ESLint entrypoint/configuration absent; nothing installed/generated |
| Drivers / Legacy native builds or full typechecks | Not Run / tooling unavailable: no installed local compiler; no tooling/environment installed, native/EAS builds not run |
| Documentation links, obsolete default commands, Git whitespace | Passed: 87 relative Markdown links resolve; Git diff whitespace checks passed in all five repositories; historical references and retained safety-chain references intentionally remain |
| Manual/runtime verification and owner acceptance | Not Run; no claim of preserved runtime behavior beyond source/build evidence |

Existing VS Code embedded Node runtime was used directly for database-free JS checks/build because normal Node shims had no active version. Its crash reporter printed an access-denied warning; the actual build/parser output and TypeScript diagnostics were used to determine results, rather than its wrapper exit code alone.

## Current state and next step

Cleanup/consolidation complete with the explicit safety-chain exception and limitations above. Notion remains ChatGPT-managed and was not changed. STOP for owner review/acceptance; do not resume B7.6e, repair unrelated TypeScript/tooling issues, run runtime tests or access databases automatically.

## Deleted files

65 source/config/cache/placeholder files removed (dependency lock entries are listed separately above):

### yamak-backend

- `tests/Authorization/.gitkeep`
- `tests/Concerns/CreatesRequestFixtures.php`
- `tests/Feature/ApiRouteRegistrationTest.php`
- `tests/Feature/AuthSmokeTest.php`
- `tests/Feature/B7PopulatedMigrationLifecycleTest.php`
- `tests/Feature/DashboardLifecycleActionsTest.php`
- `tests/Feature/DashboardParityTest.php`
- `tests/Feature/DatabaseIntegrityTest.php`
- `tests/Feature/DriverParityTest.php`
- `tests/Feature/GeoLocationTest.php`
- `tests/Feature/LocalizedFieldsTest.php`
- `tests/Feature/MobileMyRequestsReadTest.php`
- `tests/Feature/MobileOtpTest.php`
- `tests/Feature/MobileParityTest.php`
- `tests/Feature/MobilePushInstallationTest.php`
- `tests/Feature/MobileRequestIdempotencyTest.php`
- `tests/Feature/MobileUserCarOwnershipTest.php`
- `tests/Feature/MobileUserCarUpdateTest.php`
- `tests/Feature/MobileUserNotificationInboxTest.php`
- `tests/Feature/MobileV1LegacySecurityTest.php`
- `tests/Feature/MobileV2AuthorizationTest.php`
- `tests/Feature/MobileV2OwnershipTest.php`
- `tests/Feature/MobileV2RequestPrivacyTest.php`
- `tests/Feature/MobileV2WriteFailClosedTest.php`
- `tests/Feature/NamingConventionTest.php`
- `tests/Feature/OnboardingTest.php`
- `tests/Feature/QueueConfigTest.php`
- `tests/Feature/RequestCreationServiceTest.php`
- `tests/Feature/RequestEligibilityValidatorTest.php`
- `tests/Feature/RequestIdempotencyConstraintTest.php`
- `tests/Feature/RequestNotificationServiceTest.php`
- `tests/Feature/RequestStatusHistoryRecorderTest.php`
- `tests/Feature/RequestTrackingModelTest.php`
- `tests/Feature/RequestTrackingSchemaTest.php`
- `tests/Feature/ReverbBroadcastingConfigTest.php`
- `tests/Feature/SchemaGovernanceTest.php`
- `tests/Feature/SeedMongoDumpCommandTest.php`
- `tests/Feature/UserNotificationDeliveryTest.php`
- `tests/PartnerIsolation/.gitkeep`
- `tests/PublicApi/.gitkeep`
- `tests/PublicApi/PublicApiSmokeTest.php`
- `tests/Security/.gitkeep`
- `tests/TestCase.php`
- `tests/Unit/.gitkeep`
- `tests/Unit/CloudinaryUploadServiceTest.php`
- `tests/Unit/DatabaseSafetyGuardTest.php`
- `tests/Unit/ExpoNotificationServiceTest.php`
- `tests/Unit/FirebaseNotificationServiceTest.php`
- `tests/Unit/RequestFingerprintTest.php`
- `tests/Unit/RequestLifecyclePolicyTest.php`
- `tests/Unit/RequestReasonPolicyTest.php`
- `tests/Unit/TestingEnvironmentGuardTest.php`
- `.phpunit.result.cache`
- `test_company.php`
- `whatsapp-smoke-test.php`
- `app/Services/FakeWhatsAppService.php`

### yamak-mobile

- `jest.config.js`
- `jest.setup.js`
- `ios/YamakTests/YamakTests.m`
- `ios/YamakTests/Info.plist`

### YamakExpoNew

- `check_tests.php`
- `test_db.php`
- `src/notifications/push-safety.test.mjs`
- `src/notifications/push-behavior.test.mjs`
- `src/notifications/test-fixtures/push-revocation.php`
