# Project Context

## Cleanup acceptance checkpoint

2026-12-20: owner accepted cleanup/consolidation with documented limitations and authorized selective local cleanup/documentation commits only. Existing application work remains uncommitted. See [PROJECT_PLAN.md](PROJECT_PLAN.md) for the current checkpoint scope. STOP after the checkpoint for owner review; no B7.6e continuation, database access or automated testing.


## Project Name

yamak-backend

## Project Purpose and Tech Stack

Laravel 12 / PHP backend for dashboard, mobile and driver APIs. Routes and controllers remain in `routes/` and `app/`; migrations and seeders remain in `database/`. Authentication uses Laravel Sanctum. Database access is forbidden for this task.

## Important Decisions

Use [PROJECT_PLAN.md](PROJECT_PLAN.md) for the permanent owner-executed manual testing policy. Reuse existing integration configuration, accounts and data. Preserve database guards and configuration; do not access any database or run commands that indirectly do so.

## Current state and next step

- Cleanup and documentation consolidation: implemented; verification is recorded in the cleanup report.
- Owner/runtime acceptance: Not Run in this task. Historical feature statuses and limitations are preserved below/in linked records.
- B7.6e/B7.6f work: preserved; no runtime continuation authorized.
- Next step: owner review of cleanup results. STOP until acceptance; no automatic feature work or database operations.

## Latest Changes

- 2026-12-20: approved testing cleanup and documentation consolidation. Validation and limitations are recorded in the canonical plan-linked cleanup report. No runtime acceptance or deployment claimed.
