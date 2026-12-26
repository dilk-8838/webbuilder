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
    $hasRemotePg = (bool) (getenv('DB_URL') ?: getenv('POSTGRES_URL_NON_POOLING') ?: getenv('DATABASE_URL_UNPOOLED') ?: getenv('POSTGRES_URL') ?: getenv('DATABASE_URL'));
    if (! $hasRemotePg && str_starts_with($dbPath, '/tmp/') && ! file_exists($dbPath)) {
        @touch($dbPath);
    }
}

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';

if ($isVercel) {
    $app->useStoragePath('/tmp/storage');

    // Run pending migrations once per cold start (supports persistent Postgres or ephemeral /tmp SQLite fallback).
    $app->booted(function (): void {
        $marker = '/tmp/.migrated-v2';
        if (! file_exists($marker)) {
            try {
                if (! Schema::hasTable('projects')) {
                    Artisan::call('migrate', ['--force' => true]);
                }
                @touch($marker);
            } catch (Throwable $e) {
                error_log('[TenMin migration error] '.$e->getMessage());
            }
        }
    });
}

$app->handleRequest(Request::capture());
