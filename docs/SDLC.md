# 7-Phase SDLC Workflow Guide

Every project created in `/sdlc` executes seven real, persisted phases managed by `App\Sdlc\Orchestrator`.

## Control Modes

| Mode | Approval Gates |
| --- | --- |
| **Autonomous** | Progresses automatically through Phases 1–5; stops before Phase 6 external deployment. |
| **Guided** *(default)* | Pauses for owner approval after Phases 1, 2, 3, and 6. |
| **Manual** | Pauses for owner approval after every phase (1–7). |

## Phases & Artifacts

1. **Planning, Feasibility & Foundation** — Scope classification, stack selection, cost estimate, brand discovery, physical folder scaffold (`docs/planning/overview.md`, `docs/branding/`, `public/assets/branding/`, initial `README.md`, checkpoint).
2. **Requirements Analysis (SRS)** — Numbered `FR`, `UI`, `SEC`, `NFR`, `BRAND-001`, `SEO-001`, and `DOC-001` requirements (`docs/requirements/srs.md`).
3. **System Architecture & UI/UX Design** — HLD/LLD (`docs/architecture/design.md`), design tokens (`design-system.json`), unique SVG logo, favicon, and brand guidelines (`docs/branding/guidelines.md`).
4. **Development & Implementation** — Real source code integrating logo, favicon, meta/OG tags, original copy, and customized `README.md` generated from actual workspace files.
5. **Testing & Quality Assurance** — Tier 1 checks via `CodeVerifier`: secret scan, XSS scan, JSON syntax, `php -l` (isolated env), SVG XML validity, SEO meta check, and `README.md` local link verification. Tier 2 Docker/Playwright checks are honestly labeled `skipped_with_reason`.
6. **Deployment & Delivery** — Deployment guide, rollback plan, and secret-stripped ZIP download (`.env` excluded). External publish requires `confirm_publish: true`.
7. **Maintenance & Continuous Improvement** — Project memory summary, natural-language targeted edits (auto-checkpoint before editing + regression verification + `README.md` sync), checkpoint restore, and single-element brand regeneration (`POST /api/projects/{project}/brand/regenerate`).

## Workflow Statuses

`pending`, `planning`, `in_progress`, `waiting_for_user_input`, `blocked`, `failed`, `retrying`, `completed`, `verified`, `skipped_with_reason`, `cancelled`.
