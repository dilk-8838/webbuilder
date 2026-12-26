# Deployment Guide

## Recommended Hosts (Persistent SQLite & Storage)

Because TenMin uses SQLite, uploaded assets, and isolated SDLC project workspaces on disk, persistent volume hosts are strongly recommended:

- **Railway** / **Render** / **Fly.io** — Attach a persistent volume for `database/database.sqlite` and `storage/app/`.
- Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL=https://your-domain`, and optional `AI_API_KEY`.
- Run `php artisan migrate --force`, `php artisan storage:link`, and `npm run build` during deploy.
- Serve over HTTPS so `SecurityHeaders` enables HSTS (`Strict-Transport-Security`) automatically.

## Vercel Serverless Caveat

The repository includes `vercel.json` and `api/index.php` (`vercel-php@0.8.0`):
- SQLite and compiled views are stored under `/tmp`, which is **ephemeral** between cold starts.
- Never add `{ "handle": "filesystem" }` to `vercel.json` when `outputDirectory` is `public`, because `public/index.php` would be served as a raw file download instead of executed via `/api/index.php`.
- Explicit static routes serve `/build/*`, `/branding/*`, `/favicon.ico`, `/favicon.svg`, `/site.webmanifest`, and `/robots.txt`.

## Pre-Launch Checklist

- Replace `contact@example.com` and `security@example.com` placeholders.
- Have legal counsel review `/privacy` and `/terms`.
- Select and add a `LICENSE` file if publishing publicly.
- Confirm `.env` is excluded from Git and backups.
