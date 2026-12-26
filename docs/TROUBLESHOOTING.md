# Troubleshooting

## Windows PHP `cURL error 60` calling NVIDIA / OpenAI / Gemini

Point `AI_CA_BUNDLE` in `.env` to a valid CA bundle (for example Git for Windows):

```dotenv
AI_CA_BUNDLE="C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt"
```

This preserves TLS certificate verification without disabling SSL.

## AI Request Timeouts (`cURL error 28`)

- Use fast non-thinking chat output (default model `nvidia/nemotron-3.5-lightning-30b-a3b` sets `chat_template_kwargs: { enable_thinking: false }`).
- Adjust `AI_TIMEOUT=25` in `.env`.
- Leave `AI_API_KEY` blank to run offline with deterministic local generators.

## Unstyled CSS/JS on Vercel

- Ensure `npm run build` executes during deployment.
- Verify `AppServiceProvider` forces HTTPS URLs on Vercel (`VERCEL` env var).
- Verify `vercel.json` keeps explicit routes for `^/build/(.*)$` and `^/branding/(.*)$`.

## PDF Resume Extraction Returns Empty Text

Install `pdftotext` (Poppler) or ensure Git for Windows' `mingw64/bin/pdftotext.exe` is available. DOCX, TXT, MD, CSV, JSON, and HTML work natively via PHP extensions (`zip`, `xml`).

## SQLite Database File Missing

Create `database/database.sqlite` and run `php artisan migrate`.
