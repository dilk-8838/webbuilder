# Changelog

All notable changes to TenMin are documented here, grounded directly in repository history.

## Unreleased (Brand Identity, SEO & Documentation)

- Added scalable Architectural Keystone SVG brand suite (`docs/assets/branding/*.svg`, `docs/assets/banners/github-banner.svg`, `public/branding/*.svg`).
- Added `public/favicon.svg`, `public/site.webmanifest`, and updated `public/robots.txt`.
- Added shared SEO partial (`resources/views/partials/seo.blade.php`) with canonical URLs, Open Graph, Twitter Card tags, and JSON-LD on `/`.
- Added `X-Robots-Tag: noindex, nofollow` for private routes in `SecurityHeaders`.
- Added dynamic `/sitemap.xml`, 8 honest public pages (`/features`, `/how-it-works`, `/docs`, `/security`, `/privacy`, `/terms`, `/changelog`, `/contact`), and 3D error pages (`404`, `403`, `500`).
- Added `app/Sdlc/BrandGenerator.php` and `app/Sdlc/ReadmeGenerator.php`, wired into all relevant SDLC phases, `CodeVerifier` (SVG/SEO/README link checks), `POST /api/projects/{project}/brand/regenerate`, and the SDLC Studio **Brand** tab.
- Added complete GitHub documentation suite (`README.md`, `CONTRIBUTING.md`, `SECURITY.md`, `CHANGELOG.md`, `ROADMAP.md`, `CODE_OF_CONDUCT.md`, `.github/` templates, and `docs/*.md`).
- Updated `vercel.json` with explicit static routes for `/branding/*`, `/favicon.svg`, and `/site.webmanifest`.

## `6d34c88` — 7-Phase SDLC Website Generation Engine (M1–M5)

- Added 9 SDLC database tables and matching Eloquent models.
- Added `app/Sdlc/` orchestration engine (`Orchestrator`, `ComplexityClassifier`, `CostEstimator`, `SpecialistRegistry`, `StackBlueprints`, `WorkspaceManager`, `CodeVerifier`).
- Added `RunSdlcTaskJob`, `SdlcProjectController` with IDOR checks and explicit deploy authorization gate, and 3D views (`resources/views/sdlc/index.blade.php`, `studio.blade.php`).

## `8def238` — Authentication, Account Security & IDOR Protection

- Added `user_id` ownership foreign key on `sites`.
- Added `AuthController` (`/login` with 5/min lockout, `/register`, `/logout`, `/account`).
- Enforced `authorizeSite()` (`403`) across all single-site endpoints.

## `cd6182e` — Non-Blocking Payments, Security Scanner & Hardening

- Added `payment_integrations` table and `PaymentIntegration` model with encrypted key casts.
- Added Razorpay live order endpoint (`POST /live/{slug}/checkout`) and `pending_keys` non-blocking workflow.
- Added `SiteSecurityScanner` (`0–100` score, grade `A–D`, 1-click auto-fix) and `SecurityHeaders` middleware.
- Fixed inline JS interpolation XSS vector in `render-site.blade.php` and tightened upload/section ID validation.

## `dab531b` — Vercel Serverless PHP Configuration

- Added `vercel.json` (`vercel-php@0.8.0`) and `api/index.php` (`/tmp` SQLite + storage bootstrap).
- Removed `{ "handle": "filesystem" }` to prevent raw `public/index.php` downloads; added `URL::forceScheme('https')` on Vercel.

## `d5b1f94` — Laravel 13 + 3D Studio + NVIDIA AI Backend

- Initial Laravel 13 + SQLite + Blade + Alpine.js + Tailwind CSS v4 + Three.js 3D website builder.
- Added NVIDIA NIM AI integration (`nvidia/nemotron-3.5-lightning-30b-a3b`), `DocumentExtractor` (PDF/DOCX/text/photos), and visual editor.
