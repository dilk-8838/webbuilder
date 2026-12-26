# Installation Guide

## Prerequisites

- PHP `8.3+` with `pdo_sqlite`, `sqlite3`, `zip`, `xml`, `mbstring`, `curl`, `openssl`, `fileinfo`
- Composer `2.x`
- Node.js `20+` and npm
- Optional: `pdftotext` for PDF resume extraction

## Windows PowerShell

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

## Linux / macOS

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

## Verify Installation

```bash
php artisan test
npm run build
```

Visit `http://127.0.0.1:8000` and register an account at `/register`.
