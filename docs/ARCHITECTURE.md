# Architecture Guide

TenMin combines a fast 3D visual site builder and a structured 7-phase SDLC engineering engine inside a single **Laravel 13 + SQLite** application.

## Layers

1. **HTTP & Security (`app/Http/`):**
   - `SecurityHeaders` middleware enforces CSP, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, HSTS (on HTTPS), and `X-Robots-Tag: noindex, nofollow` on private routes.
   - `AuthController` manages session auth with `5/min` rate-limited login lockout.
   - `SiteController` and `SdlcProjectController` enforce strict `user_id` ownership checks (`403` on cross-user access).
   - `PageController` serves public SEO routes (`/sitemap.xml`, `/features`, `/how-it-works`, `/docs`, `/security`, `/privacy`, `/terms`, `/changelog`, `/contact`).
2. **Fast 3D Builder (`app/Services/`):**
   - `DocumentExtractor`: extracts text from PDF (`pdftotext`), DOCX (`ZipArchive`), and text/code files.
   - `SiteGenerator`: produces compact JSON copy patches via `AiClient` or deterministic fallback templates.
   - `SiteValidator`: sanitizes URLs, hex colors, and section IDs (`/^[a-zA-Z0-9_-]{1,64}$/`).
   - `SiteSecurityScanner`: scores sites `0–100` (`A–D`) with 1-click auto-fix.
3. **7-Phase SDLC Engine (`app/Sdlc/`):**
   - `Orchestrator`: state machine controlling all 7 phases, approval gates (`autonomous`, `guided`, `manual`), checkpoints, and Phase 7 targeted edits.
   - `ComplexityClassifier`: maps prompts to project type, complexity (`simple`..`enterprise`), stack (`static-html`, `laravel-sqlite`, `react-vite`), and modules.
   - `BrandGenerator`: creates original geometric SVG logos, favicons, palettes, typography, and `docs/branding/guidelines.md`; supports single-element regeneration.
   - `ReadmeGenerator`: builds customized `README.md` strictly from actual workspace files.
   - `WorkspaceManager`: isolates per-project files on disk with `realpath` confinement and strips `.env` files on ZIP export.
   - `CodeVerifier`: safe Tier 1 verification (secrets, XSS, JSON, `php -l`, SVG XML, SEO meta, README links). Tier 2 Docker/Playwright checks are honestly reported as `skipped_with_reason`.
4. **3D Frontend (`resources/js/scene3d.js`, `resources/views/`):**
   - Shared Three.js WebGL scene powering `/`, `/dashboard`, `/editor/{site}`, auth pages, public docs, and `/sdlc`.
