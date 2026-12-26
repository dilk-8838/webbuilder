# Configuration Reference

Copy `.env.example` to `.env`. Never commit `.env` or real credentials.

| Variable | Default / Example | Purpose |
| --- | --- | --- |
| `APP_NAME` | `TenMin` | Display name |
| `APP_ENV` | `local` | Runtime environment (`local` / `production`) |
| `APP_DEBUG` | `true` (`false` in prod) | Toggle stack traces |
| `APP_KEY` | Generated via `php artisan key:generate` | Session & encrypted payment key cipher |
| `APP_URL` | `http://127.0.0.1:8000` | Base URL for canonical/OG links & redirects |
| `DB_CONNECTION` | `sqlite` | Database driver |
| `DB_DATABASE` | `database/database.sqlite` | SQLite file path (`/tmp/database/database.sqlite` on Vercel) |
| `AI_PROVIDER` | `nvidia` | `nvidia`, `openai`, or `gemini` |
| `AI_API_KEY` | *(blank)* | Optional. Blank uses deterministic local generation |
| `AI_MODEL` | `nvidia/nemotron-3.5-lightning-30b-a3b` | Model identifier |
| `AI_BASE_URL` | Provider default | Custom OpenAI-compatible base URL |
| `AI_TIMEOUT` | `25` | HTTP timeout (seconds) for AI requests |
| `AI_CA_BUNDLE` | *(blank)* | Optional CA bundle path for Windows PHP TLS (e.g. Git for Windows `ca-bundle.crt`) |
| `QUEUE_CONNECTION` | `sync` | Queue driver (`database` optional for async SDLC workers) |
