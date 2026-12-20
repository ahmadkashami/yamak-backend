# yamak-backend Project Plan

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
