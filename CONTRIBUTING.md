# Contributing to TenMin

Thank you for your interest in contributing. Note that the repository license is currently **pending owner decision**; confirm licensing terms with the maintainer before submitting large changes.

## Development Workflow

1. Fork or branch from `main` using a descriptive branch name (e.g. `feat/stripe-checkout`, `fix/readme-links`).
2. Follow the setup instructions in [docs/INSTALLATION.md](docs/INSTALLATION.md).
3. Keep changes minimal, focused, and consistent with existing Laravel 13, Blade, Alpine.js, and Tailwind CSS v4 conventions.
4. Add or update PHPUnit tests in `tests/Feature/` for new behavior or bug fixes.
5. Never commit `.env`, API keys, SQLite databases, uploaded user files, or `/.agents/`.

## Verification Checklist Before Opening a PR

- `php artisan test` passes cleanly.
- `npm run build` succeeds without errors.
- New routes enforce authentication and ownership checks (`authorizeSite()` / `authorizeProject()`).
- Public claims match implemented behavior (do not advertise Planned features as live).
- Documentation under `docs/` and `README.md` is updated when behavior or env vars change.
