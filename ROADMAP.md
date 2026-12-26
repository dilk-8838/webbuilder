# Roadmap

Statuses reflect actual implementation state in the repository.

## Completed

- Laravel 13 + SQLite + Blade + Alpine.js + Tailwind CSS v4 + Three.js 3D frontend
- Document and photo extraction (`PDF`, `DOCX`, `TXT`, `MD`, `CSV`, `JSON`, `HTML`, images)
- Pluggable `AiClient` (NVIDIA NIM default, OpenAI, Gemini) with deterministic fallback
- Non-blocking payment gateway setup (`pending_keys` + encrypted keys + Razorpay live order API)
- Account auth, login lockout, IDOR protection, `SecurityHeaders`, and `SiteSecurityScanner`
- 7-Phase SDLC Website Generation Engine (M1–M5): state machine, gates, workspaces, Tier 1 QA, checkpoints, ZIP export, Phase 7 maintenance
- Brand identity SVG suite, SEO layer, public supporting pages, 3D error pages, SDLC `BrandGenerator` & `ReadmeGenerator`, and GitHub documentation suite

## In Progress

- Final owner review of branding name, license choice, real contact/security emails, and GitHub push authorization

## Planned

- **M6 — Tier 2 Isolated Execution Sandbox:** Containerized Docker runner for full `npm`/`composer` builds and headless Playwright visual regression checks
- Live Stripe and PayPal checkout endpoints alongside Razorpay
- PNG rasterization pipeline for `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, and `og-image.png`
- Real application screenshots in `docs/assets/screenshots/`

## Under Consideration

- Automated custom domain DNS configuration
- Optional scheduled uptime monitoring and dependency update workflows
- Collaborative multi-user team workspaces
