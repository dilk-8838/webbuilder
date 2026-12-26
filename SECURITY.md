# Security Policy

## Reporting a Vulnerability

If you discover a security vulnerability in TenMin, please **do not** open a public GitHub issue.

Contact the maintainer privately at: **`security@example.com`** *(placeholder — owner should replace with a monitored email before public launch)*.

Include:
- Description of the vulnerability and potential impact
- Exact steps or proof-of-concept to reproduce
- Affected route, controller, or file path

## Implemented Security Controls

- **Authentication & Sessions:** Session login with bcrypt password hashing, `5/min` rate-limited lockout, session regeneration on login, and cascading account deletion.
- **Authorization & IDOR Prevention:** Server-side `user_id` ownership checks (`403`) across all site and SDLC project endpoints.
- **HTTP Hardening:** `SecurityHeaders` middleware applies `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `X-Frame-Options` (`DENY`, `SAMEORIGIN` on `/preview/*`), `Content-Security-Policy`, `Strict-Transport-Security` (on HTTPS), and `X-Robots-Tag: noindex, nofollow` on private routes.
- **Secrets & Exports:** Payment keys use Laravel's `encrypted` cast and `$hidden` serialization. ZIP exports strip `.env` files.
- **Workspace Confinement:** `WorkspaceManager::safeResolve()` enforces `realpath` confinement to prevent path traversal outside isolated project directories.
- **Safe Static Verification:** `CodeVerifier` runs regex secret/XSS checks, JSON/SVG parsing, and `php -l` syntax checks with stripped environment variables; generated code is never executed automatically.

## Out of Scope / Known Limitations

- TenMin does not claim SOC2, ISO 27001, or other third-party security certifications.
- Containerized Tier 2 build/test execution is not yet implemented.
