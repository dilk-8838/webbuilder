<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

define('LARAVEL_START', microtime(true));

$isVercel = isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL') !== false;

if ($isVercel) {
    $dirs = [
        '/tmp/storage/app/public',
        '/tmp/storage/app/private',
        '/tmp/storage/framework/cache/data',
        '/tmp/storage/framework/sessions',
        '/tmp/storage/framework/views',
        '/tmp/storage/logs',
        '/tmp/database',
    ];

    foreach ($dirs as $dir) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }

    $dbPath = getenv('DB_DATABASE') ?: '/tmp/database/database.sqlite';
    if (str_starts_with($dbPath, '/tmp/') && ! file_exists($dbPath)) {
        @touch($dbPath);
    }
}

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';

if ($isVercel) {
    $app->useStoragePath('/tmp/storage');

    // Run SQLite migrations once per cold start using the HTTP lifecycle (no console bootstrap conflict).
    $app->booted(function (): void {
        $dbPath = getenv('DB_DATABASE') ?: '/tmp/database/database.sqlite';
        if (str_starts_with($dbPath, '/tmp/') && ! file_exists('/tmp/.migrated')) {
            try {
                if (! Schema::hasTable('sites')) {
                    Artisan::call('migrate', ['--force' => true]);
                }
                @touch('/tmp/.migrated');
            } catch (Throwable) {
                // Let request continue so stderr logs capture any underlying DB error clearly.
            }
        }
    });
}

$app->handleRequest(Request::capture());
