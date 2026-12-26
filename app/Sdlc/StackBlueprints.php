<?php

declare(strict_types=1);

namespace App\Sdlc;

class StackBlueprints
{
    /**
     * Returns initial directories and foundational scaffold files for the selected stack.
     *
     * @return array{dirs: list<string>, files: array<string, string>}
     */
    public static function scaffold(string $stack, string $projectName, string $slug, array $analysis): array
    {
        $commonDirs = [
            '.sdlc',
            'docs/planning',
            'docs/requirements',
            'docs/architecture',
            'docs/api',
            'docs/qa',
            'docs/deployment',
            'tests',
        ];

        $envExample = "APP_NAME=\"{$projectName}\"\nAPP_ENV=local\nAPP_URL=http://localhost:8000\n";
        if ($analysis['needs_database']) {
            $envExample .= "DB_CONNECTION=sqlite\nDB_DATABASE=database/database.sqlite\n";
        }
        if ($analysis['needs_payments']) {
            $envExample .= "PAYMENT_PROVIDER=razorpay\nPAYMENT_PUBLIC_KEY=\nPAYMENT_SECRET_KEY=\n";
        }

        $gitignore = ".env\n.env.*\n!.env.example\nnode_modules/\nvendor/\ndatabase/*.sqlite*\n*.log\n.DS_Store\n";

        $commonFiles = [
            '.env.example' => $envExample,
            '.gitignore' => $gitignore,
            'README.md' => "# {$projectName}\n\nGenerated via TenMin 7-Phase SDLC Engine (`{$stack}`, complexity: `{$analysis['complexity']}`).\n\nSee `docs/` for planning, SRS, architecture, API contracts, QA reports, and deployment instructions.\n",
        ];

        return match ($stack) {
            'laravel-sqlite' => [
                'dirs' => array_merge($commonDirs, [
                    'app/Http/Controllers',
                    'app/Models',
                    'app/Services',
                    'database/migrations',
                    'database/seeders',
                    'resources/views/layouts',
                    'resources/views/pages',
                    'resources/css',
                    'resources/js',
                    'routes',
                ]),
                'files' => array_merge($commonFiles, [
                    'routes/web.php' => "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('/', fn () => view('pages.home'))->name('home');\n",
                    'resources/views/layouts/app.blade.php' => "<!doctype html>\n<html lang=\"en\">\n<head>\n  <meta charset=\"utf-8\">\n  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n  <title>@yield('title', '{$projectName}')</title>\n</head>\n<body>\n  @yield('content')\n</body>\n</html>\n",
                    'resources/views/pages/home.blade.php' => "@extends('layouts.app')\n@section('content')\n<main><h1>{$projectName}</h1><p>Initial scaffold ready for Phase 4 implementation.</p></main>\n@endsection\n",
                    'Dockerfile' => "FROM php:8.3-apache\nWORKDIR /var/www/html\nCOPY . .\nRUN a2enmod rewrite\nEXPOSE 80\n",
                ]),
            ],
            'react-vite' => [
                'dirs' => array_merge($commonDirs, [
                    'public',
                    'src/assets',
                    'src/components',
                    'src/layouts',
                    'src/pages',
                    'src/services',
                    'src/styles',
                ]),
                'files' => array_merge($commonFiles, [
                    'package.json' => json_encode([
                        'name' => $slug,
                        'private' => true,
                        'version' => '0.1.0',
                        'type' => 'module',
                        'scripts' => ['dev' => 'vite', 'build' => 'vite build'],
                        'dependencies' => ['react' => '^19.0.0', 'react-dom' => '^19.0.0'],
                        'devDependencies' => ['vite' => '^6.0.0', '@vitejs/plugin-react' => '^4.3.0', 'tailwindcss' => '^4.0.0'],
                    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n",
                    'index.html' => "<!doctype html>\n<html lang=\"en\">\n<head>\n  <meta charset=\"UTF-8\" />\n  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\" />\n  <title>{$projectName}</title>\n</head>\n<body>\n  <div id=\"root\"></div>\n  <script type=\"module\" src=\"/src/main.jsx\"></script>\n</body>\n</html>\n",
                    'src/main.jsx' => "import React from 'react';\nimport { createRoot } from 'react-dom/client';\nimport App from './App.jsx';\nimport './styles/index.css';\n\ncreateRoot(document.getElementById('root')).render(<App />);\n",
                    'src/styles/index.css' => ":root { color-scheme: light; }\nbody { margin: 0; font-family: system-ui, -apple-system, sans-serif; }\n",
                ]),
            ],
            default => [
                'dirs' => array_merge($commonDirs, ['public/assets', 'src/styles', 'src/js']),
                'files' => array_merge($commonFiles, [
                    'public/index.html' => "<!doctype html>\n<html lang=\"en\">\n<head>\n  <meta charset=\"utf-8\">\n  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n  <title>{$projectName}</title>\n  <link rel=\"stylesheet\" href=\"assets/style.css\">\n</head>\n<body>\n  <main><h1>{$projectName}</h1><p>Initial scaffold ready for Phase 4 implementation.</p></main>\n  <script src=\"assets/app.js\" defer></script>\n</body>\n</html>\n",
                    'public/assets/style.css' => "* { box-sizing: border-box; }\nbody { margin: 0; font-family: system-ui, -apple-system, sans-serif; }\n",
                    'public/assets/app.js' => "// Generated interactive enhancements\n",
                ]),
            ],
        };
    }
}
