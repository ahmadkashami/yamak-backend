## Accepted cleanup checkpoint (2026-12-20)

Cleanup/consolidation is owner-accepted with documented limitations. Selective local cleanup/documentation commits are authorized; existing application changes must stay uncommitted. No push/merge/reset, database access, automated testing, new tools/scripts/environments, deployment or EAS build. STOP after the checkpoint for owner review; do not resume B7.6e. See `docs/PROJECT_PLAN.md`.

# Agent Instructions

## Yamak owner instructions (2026-12-20)

Read `docs/PROJECT_CONTEXT.md` and relevant sections of `docs/PROJECT_PLAN.md` before work. Follow the permanent manual testing policy in the canonical plan. Owner manual testing is the default; never generate or execute automated tests without an explicit owner request. Reuse the existing integration environment, synthetic accounts and data; never recreate/repopulate them.

No database access: no connections, queries, SQL, migrations, seeders, restores/resets, configuration/credential changes or commands that indirectly access databases. Preserve database guards, migrations, seeders, configuration and integration startup tools. Do not add replacement testing/safety systems, environments, tools or scripts. Run only database-free lightweight checks. Stop any database-dependent operation and report it.

Provide feature manual checks with prerequisites, existing account, steps and expected results. Record actual owner results and evidence; do not claim runtime verification from source/build checks. Preserve all unrelated dirty files and all B7.6e/B7.6f work. No commit/push/merge/deployment/EAS build. STOP after cleanup verification; do not resume B7.6e until owner acceptance. Notion is ChatGPT-managed.
