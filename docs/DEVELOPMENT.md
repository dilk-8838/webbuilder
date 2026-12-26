# Development Guide

## Where to Add New Components

- **New SDLC specialist prompt:** Add an entry in `app/Sdlc/SpecialistRegistry.php`.
- **New SDLC stack blueprint:** Add a branch in `app/Sdlc/StackBlueprints.php` and update `ComplexityClassifier.php` and `SdlcProjectController::store()` validation.
- **New AI provider:** Extend `app/Services/AiClient.php` and `config/services.php`.
- **New brand logo mark:** Add a geometry variant in `app/Sdlc/BrandGenerator.php::buildLogoSvg()`.
- **New public supporting page:** Add a method in `app/Http/Controllers/PageController.php`, a view in `resources/views/pages/`, a route in `routes/web.php`, and include it in `PageController::sitemap()`.
- **New feature test:** Add a PHPUnit test under `tests/Feature/`. Note `phpunit.xml` clears `AI_API_KEY` so tests run deterministically offline.

## Commands

```bash
php artisan test      # Run PHPUnit suite on :memory: SQLite
npm run build         # Compile Tailwind CSS v4 + Three.js bundle
npm run dev           # Watch assets during frontend edits
php artisan serve     # Local PHP dev server on 127.0.0.1:8000
```
