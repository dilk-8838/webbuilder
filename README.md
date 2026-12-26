<p align="center">
  <img src="docs/assets/banners/github-banner.svg" alt="TenMin — 3D AI Website Builder and 7-Phase SDLC Engine" width="100%" />
</p>

<p align="center">
  <img src="docs/assets/branding/logo-icon.svg" alt="TenMin Logo" width="64" height="64" />
</p>

<h1 align="center">TenMin</h1>

<p align="center">
  <strong>Seven phases. Real files. Zero black boxes.</strong><br />
  An AI-powered 3D website builder and structured 7-phase SDLC engineering engine built with Laravel 13, SQLite, Tailwind CSS v4, Alpine.js, and Three.js.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+" />
  <img src="https://img.shields.io/badge/Laravel-13.49-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13" />
  <img src="https://img.shields.io/badge/Database-SQLite-003B57?style=flat-square&logo=sqlite&logoColor=white" alt="SQLite" />
  <img src="https://img.shields.io/badge/3D-Three.js-000000?style=flat-square&logo=three.js&logoColor=white" alt="Three.js" />
  <img src="https://img.shields.io/badge/Vite-8-646CFF?style=flat-square&logo=vite&logoColor=white" alt="Vite 8" />
  <img src="https://img.shields.io/badge/Tailwind-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4" />
  <img src="https://img.shields.io/badge/License-Pending_Owner_Decision-slate?style=flat-square" alt="License pending owner decision" />
</p>

<p align="center">
  <a href="#features">Features</a> ·
  <a href="#architecture">Architecture</a> ·
  <a href="#installation">Installation</a> ·
  <a href="#usage-guide">Usage Guide</a> ·
  <a href="#documentation">Docs</a> ·
  <a href="#roadmap">Roadmap</a>
</p>

---

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Screenshots](#screenshots)
- [Architecture](#architecture)
- [Technology Stack](#technology-stack)
- [Installation](#installation)
- [Folder Structure](#folder-structure)
- [Usage Guide](#usage-guide)
- [Security & Privacy](#security--privacy)
- [Known Limitations](#known-limitations)
- [Roadmap](#roadmap)
- [Documentation](#documentation)
- [FAQ](#faq)
- [Contributing](#contributing)
- [License](#license)

---

## Overview

**TenMin** gives solo builders, developers, and teams two workflows inside one application:

1. **Fast 3D Website Builder (`/`, `/editor/{site}`):** Describe a website or upload a resume/photo (`PDF`, `DOCX`, `TXT`, `MD`, `CSV`, `JSON`, `HTML`, `JPG`, `PNG`, `WEBP`). TenMin extracts details, builds a responsive multi-section draft, and lets you edit inside a live Three.js glass studio with version history, security scanning, and non-blocking payment setup.
2. **7-Phase SDLC Engineering Engine (`/sdlc`):** Runs projects through seven real, persisted phases — Planning, Requirements (SRS), Architecture & Branding, Implementation, Tier 1 QA Verification, Delivery & ZIP Export, and Maintenance — producing actual directories, source files, SVG branding, requirements traceability matrices, and customized `README.md` documentation inside isolated per-project workspaces.

All features operate cleanly with zero external AI key using deterministic local generators, and upgrade seamlessly when an `AI_API_KEY` (NVIDIA NIM, OpenAI, or Gemini) is configured in `.env`.

---

## Features

| Feature | Status | Details |
| --- | --- | --- |
| 3D WebGL Frontend (`Three.js`) | **Implemented** | Interactive lighting, geometry, and depth across landing, dashboard, editor, auth, and SDLC studio |
| Resume & Photo Upload Extraction | **Implemented** | PDF (`pdftotext`), DOCX (`ZipArchive`), text/code docs, and hero image binding |
| Pluggable AI Adapter (`AiClient`) | **Implemented** | Supports NVIDIA NIM (`nvidia/nemotron-3.5-lightning-30b-a3b` default), OpenAI, and Gemini with deterministic fallback |
| 7-Phase SDLC Orchestration Engine | **Implemented (M1–M5)** | Real persisted state machine, Autonomous/Guided/Manual gates, Pause/Resume/Cancel/Retry, checkpoints, Phase 7 targeted edits |
| Automatic Branding & Custom `README.md` | **Implemented** | Unique geometric SVG logos, favicons, brand guidelines, SEO meta tags, and single-element brand regeneration |
| Auth, Lockout & IDOR Protection | **Implemented** | Session login, 5/min `RateLimiter` lockout, bcrypt hashing, cascading account delete, `403` ownership checks |
| Site Security Scanner & Hardening | **Implemented** | `0–100` score, grade `A–D`, 1-click auto-fix, CSP/HSTS/`X-Robots-Tag`, safe URL & section ID validation |
| Non-Blocking Payment Gateways | **Implemented (Razorpay Live API)** | `pending_keys` mode never stalls builds; encrypted key storage for Razorpay, Stripe, and PayPal (live order API wired for Razorpay) |
| SEO Layer & Supporting Pages | **Implemented** | Dynamic `/sitemap.xml`, `robots.txt`, `X-Robots-Tag: noindex`, Open Graph tags, JSON-LD, `/features`, `/how-it-works`, `/docs`, `/security`, `/privacy`, `/terms`, `/changelog`, `/contact`, 3D error pages |
| Tier 2 Docker Sandbox & Playwright Runner | **Planned (M6)** | Currently reported honestly as `skipped_with_reason` in Tier 1 QA reports |
| Stripe/PayPal Checkout & DNS Automation | **Planned** | Upcoming milestones after M6 |

---

## Screenshots

> _Actual application screenshots have not been added to `docs/assets/screenshots/` yet._ Place real captured screenshots in `docs/assets/screenshots/` before linking them here.

---

## Architecture

### System Architecture

```mermaid
flowchart LR
    U[Browser / User] --> W[Laravel 13 HTTP + SecurityHeaders]
    W --> A[AuthController / Session + RateLimiter]
    W --> B[SiteController / Fast 3D Builder]
    W --> S[SdlcProjectController / 7-Phase Engine]
    B --> G[SiteGenerator + DocumentExtractor]
    S --> O[SDLC Orchestrator]
    O --> BR[BrandGenerator]
    O --> RM[ReadmeGenerator]
    O --> WM[WorkspaceManager - isolated disk]
    O --> CV[CodeVerifier - Tier 1 QA]
    G --> AI[AiClient - NVIDIA / OpenAI / Gemini]
    O --> AI
    B --> DB[(SQLite)]
    S --> DB
```

### 7-Phase SDLC Workflow

```mermaid
flowchart LR
    P1["1. Planning & Foundation"] --> P2["2. Requirements (SRS)"]
    P2 --> P3["3. Architecture & Brand"]
    P3 --> P4["4. Development"]
    P4 --> P5["5. Tier 1 QA & Security"]
    P5 --> P6["6. Delivery & ZIP Export"]
    P6 --> P7["7. Maintenance & Edits"]
    P7 -.->|"Checkpoint + Regression"| P5
```

### Key SDLC Database Entities

```mermaid
erDiagram
    USERS ||--o{ SITES : owns
    USERS ||--o{ PROJECTS : owns
    PROJECTS ||--o{ PROJECT_PHASES : has
    PROJECT_PHASES ||--o{ PROJECT_TASKS : contains
    PROJECTS ||--o{ PROJECT_ARTIFACTS : stores
    PROJECTS ||--o{ PROJECT_REQUIREMENTS : tracks
    PROJECTS ||--o{ PROJECT_FILES : indexes
    PROJECTS ||--o{ PROJECT_CHECKPOINTS : snapshots
    PROJECTS ||--o{ PROJECT_DEFECTS : logs
    PROJECTS ||--o{ PROJECT_EVENTS : streams
```

---

## Technology Stack

| Technology | Category | Version | Purpose |
| --- | --- | --- | --- |
| PHP | Runtime | `8.3+` | Server-side execution |
| Laravel | Backend Framework | `13.49` | Routing, ORM, auth, validation, encryption, queues |
| SQLite | Database | Bundled | Zero-config relational persistence |
| Blade + Alpine.js | Frontend UI | Laravel / `3.x` | Server-rendered views with lightweight reactive state |
| Tailwind CSS | Styling | `v4` | Utility-first glass UI styling |
| Three.js | 3D Graphics | Bundled via Vite | Interactive WebGL scenes on all workspace pages |
| Vite | Build Tool | `8.x` | Asset bundling (`npm run build`) |
| NVIDIA NIM / OpenAI / Gemini | AI Providers | Configurable | Pluggable copy, design, and code generation |

---

## Installation

### Prerequisites

- PHP `8.3+` with extensions: `pdo_sqlite`, `sqlite3`, `zip`, `xml`, `mbstring`, `curl`, `openssl`, `fileinfo`
- Composer `2.x`
- Node.js `20+` and npm
- Optional: `pdftotext` (for PDF resume text extraction; bundled with Git for Windows under `mingw64/bin/`)

### Windows PowerShell

```powershell
git clone https://github.com/dilk-8838/webbuilder.git
cd webbuilder
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Force database\database.sqlite | Out-Null
php artisan migrate
php artisan storage:link
npm run build
php artisan serve
```

### Linux / macOS

```bash
git clone https://github.com/dilk-8838/webbuilder.git
cd webbuilder
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan storage:link
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000` in your browser. See [docs/CONFIGURATION.md](docs/CONFIGURATION.md) to configure `AI_API_KEY` and optional `AI_CA_BUNDLE` (Windows TLS).

### Running Tests

```bash
php artisan test
npm run build
```

---

## Folder Structure

```text
webbuilder/
├── app/
│   ├── Http/
│   │   ├── Controllers/       # Auth, Home, Page, Site, LiveSite, SdlcProject
│   │   └── Middleware/        # SecurityHeaders (CSP, HSTS, X-Robots-Tag)
│   ├── Jobs/                  # RunSdlcTaskJob
│   ├── Models/                # User, Site, Project, Project* SDLC models
│   ├── Sdlc/                  # Orchestrator, BrandGenerator, ReadmeGenerator,
│   │                          # ComplexityClassifier, WorkspaceManager, CodeVerifier,
│   │                          # CostEstimator, SpecialistRegistry, StackBlueprints
│   └── Services/              # AiClient, SiteGenerator, SiteValidator,
│                              # DocumentExtractor, SiteSecurityScanner
├── database/migrations/       # Core, AI, Payments, Ownership & 9 SDLC tables
├── docs/                      # Architecture, setup, API, branding & SDLC guides
│   └── assets/                # Scalable SVG logo suite & repository banner
├── public/                    # Web root, favicon.svg, site.webmanifest, robots.txt, branding/
├── resources/
│   ├── css/ & js/             # Tailwind v4 + Three.js WebGL scenes
│   └── views/                 # home, dashboard, editor, auth, sdlc, pages, errors, partials
├── routes/web.php             # Public, auth, builder, SDLC & live site routes
└── tests/Feature/             # Automated PHPUnit feature tests
```

---

## Usage Guide

1. **Fast 3D Site Build:** Visit `/`, enter a prompt (or drop a resume/photo), register/login, and click **Generate site**. Refine sections visually in `/editor/{site}`, check **Safe** (security scanner) and **Pay** (non-blocking payment keys), then publish to `/sites/{slug}`.
2. **7-Phase SDLC Studio:** Visit `/sdlc`, choose **Autonomous**, **Guided**, or **Manual** mode and preferred stack (`static-html`, `laravel-sqlite`, or `react-vite`), and inspect real generated files, requirements, brand guidelines, defects, and live events.
3. **Single-Element Brand Regeneration:** Open the **Brand** tab in `/sdlc/{project}` and regenerate `name`, `tagline`, `logo`, `palette`, or `typography` without rebuilding the whole project.
4. **Export & Rollback:** Download a secret-stripped ZIP archive anytime from `/api/projects/{project}/export`, or restore checkpoints inside the **Maintain** tab.

---

## Security & Privacy

- All single-site and SDLC project endpoints enforce server-side ownership checks (`403` on cross-user access).
- Login endpoints are rate-limited (`5/min` lockout) with session regeneration and bcrypt hashing.
- Payment keys are stored encrypted at rest via Laravel's `encrypted` cast and hidden from JSON responses.
- SDLC workspaces enforce `realpath` confinement preventing path traversal; ZIP exports strip `.env` files.
- See [SECURITY.md](SECURITY.md) for reporting vulnerabilities and full security controls.

---

## Known Limitations

- **Tier 2 Execution Sandbox:** Automated Playwright visual rendering and isolated `npm`/`composer` container builds are not active yet and are reported honestly as `skipped_with_reason`.
- **PNG Rasterized Icons:** Scalable SVGs are provided for all logos, favicons, and banners; PNG variants (`apple-touch-icon.png`, `og-image.png`) require an external SVG rasterizer or Pillow/CairoSVG.
- **Persistent Cloud Hosting:** Vercel config (`vercel.json`) runs Laravel serverless with ephemeral `/tmp` SQLite; use Railway, Render, or Fly.io for persistent multi-user data.
- **Payment Checkout:** Razorpay live order creation is wired; Stripe and PayPal currently store encrypted keys with checkout pending.

---

## Roadmap

See [ROADMAP.md](ROADMAP.md) for detailed milestones across Completed, In Progress, Planned, and Under Consideration items.

---

## Documentation

- [Architecture Guide](docs/ARCHITECTURE.md)
- [Installation Guide](docs/INSTALLATION.md)
- [Configuration Reference](docs/CONFIGURATION.md)
- [API Reference](docs/API.md)
- [Development Guide](docs/DEVELOPMENT.md)
- [Deployment Guide](docs/DEPLOYMENT.md)
- [Troubleshooting](docs/TROUBLESHOOTING.md)
- [Branding & Design Tokens](docs/BRANDING.md)
- [7-Phase SDLC Guide](docs/SDLC.md)

---

## FAQ

**Does TenMin work without an AI API key?**
Yes. Both the fast builder and the 7-phase SDLC engine produce complete websites, branding SVGs, and `README.md` files using deterministic local generators when `AI_API_KEY` is blank.

**Are generated `.env` files or API keys ever exported in ZIP downloads?**
No. `WorkspaceManager::exportZip()` explicitly excludes `.env` files and Tier 1 QA scans every workspace file for common secret patterns.

---

## Contributing

Contributions are welcome once licensing terms are finalized by the repository owner. See [CONTRIBUTING.md](CONTRIBUTING.md) and [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md).

---

## License

**Pending owner decision.** No `LICENSE` file has been selected or published yet. All rights remain reserved until the repository owner explicitly chooses a license.
