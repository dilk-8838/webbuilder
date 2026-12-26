# API Reference

All `/api/sites/*` and `/api/projects/*` routes require an authenticated session (`auth` middleware) and enforce strict user ownership (`403` on cross-user access).

## Public & SEO

- `GET /` — 3D Studio landing page
- `GET /sitemap.xml` — XML sitemap of public pages
- `GET /features`, `/how-it-works`, `/docs`, `/security`, `/privacy`, `/terms`, `/changelog`, `/contact`
- `GET /api/ai/status` — AI provider configuration status (never exposes API keys)

## Authentication

- `GET /login`, `POST /login` (5/min lockout)
- `GET /register`, `POST /register`
- `POST /logout`
- `GET /account`, `PATCH /account/profile`, `PATCH /account/password`, `DELETE /account`

## Fast Builder (`/api/sites`)

- `GET /api/sites` — List authenticated user's sites
- `GET /api/sites/{site}` — Fetch site details
- `PATCH /api/sites/{site}/draft` — Save draft JSON
- `POST /api/sites/{site}/publish` — Publish live snapshot
- `POST /api/sites/{site}/ai-edit` / `ai-section` / `rewrite` — AI content edits
- `GET /api/sites/{site}/assets`, `POST /api/sites/{site}/assets` — Upload photos/documents
- `GET /api/sites/{site}/security`, `POST /api/sites/{site}/security/fix` — Security scan & auto-fix
- `GET /api/sites/{site}/payments`, `POST /api/sites/{site}/payments`, `DELETE /api/sites/{site}/payments/{provider}` — Non-blocking payment gateway setup

## Live Published Sites

- `GET /sites/{slug}` — Public rendered website
- `POST /live/{slug}/contact` — Public inquiry form
- `POST /live/{slug}/checkout` — Server-side priced checkout (live Razorpay order when configured)

## 7-Phase SDLC Engine (`/api/projects`)

- `GET /api/projects` — List user's SDLC projects
- `POST /api/projects` — Create project & execute Phase 1 (`name`, `prompt`, `mode`, `stack`)
- `GET /api/projects/{project}` — Full project state (phases, tasks, artifacts, requirements, files, defects, checkpoints)
- `GET /api/projects/{project}/events?since={id}` — Live activity stream
- `POST /api/projects/{project}/pause` / `resume` / `cancel`
- `POST /api/projects/{project}/phases/{phase}/approve` — Approve phase gate
- `POST /api/projects/{project}/tasks/{task}/retry` — Retry failed task
- `GET /api/projects/{project}/files/content?path=...` — Safe confined file read
- `POST /api/projects/{project}/brand/regenerate` — Regenerate `name`, `tagline`, `logo`, `palette`, or `typography`
- `POST /api/projects/{project}/changes` — Phase 7 targeted edit + checkpoint + regression check
- `POST /api/projects/{project}/checkpoints/{checkpoint}/restore` — Restore checkpoint
- `GET /api/projects/{project}/export` — Secret-stripped ZIP download
- `POST /api/projects/{project}/deploy` — Explicit authorization gate (`confirm_publish: true`)
- `DELETE /api/projects/{project}` — Delete project & isolated workspace
