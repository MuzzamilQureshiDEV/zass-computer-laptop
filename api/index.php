<?php

/*
 |--------------------------------------------------------------------------
 | Vercel entry point
 |--------------------------------------------------------------------------
 | Vercel runs PHP as a serverless function with a read-only disk, so
 | everything Laravel writes (cache, compiled views, uploads, SQLite) goes
 | to /tmp. Values set in Vercel → Settings → Environment Variables win
 | over the defaults below. Hostinger / normal hosting never uses this file.
 */

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

define('LARAVEL_START', microtime(true));

// Vercel may hand variables to PHP through getenv(), $_ENV or $_SERVER — make them visible everywhere.
foreach ([$_SERVER, $_ENV] as $source) {
    foreach ($source as $k => $v) {
        if (is_string($v) && preg_match('/^[A-Z][A-Z0-9_]*$/', $k) && getenv($k) === false) {
            putenv("$k=$v");
            $_ENV[$k] = $v;
        }
    }
}

$env = function (string $key, string $value): void {
    if (getenv($key) === false || getenv($key) === '') {
        putenv("$key=$value");
        $_ENV[$key] = $_SERVER[$key] = $value;
    }
};

// A Postgres/MySQL database added in Vercel (e.g. Neon from the Marketplace) is used automatically.
if (! getenv('DB_URL') && ($url = getenv('POSTGRES_URL') ?: getenv('DATABASE_URL'))) {
    $env('DB_URL', $url);
    $env('DB_CONNECTION', str_starts_with($url, 'mysql') ? 'mysql' : 'pgsql');
}

$host = getenv('VERCEL_PROJECT_PRODUCTION_URL') ?: getenv('VERCEL_URL') ?: 'localhost';
foreach ([
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'APP_URL' => "https://$host",
    'LOG_CHANNEL' => 'stderr',
    'SESSION_DRIVER' => 'cookie',
    'CACHE_STORE' => 'file',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'log',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => '/tmp/database.sqlite',
    'APP_CONFIG_CACHE' => '/tmp/bootstrap/config.php',
    'APP_EVENTS_CACHE' => '/tmp/bootstrap/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/bootstrap/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/bootstrap/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/bootstrap/services.php',
] as $k => $v) {
    $env($k, $v);
}

// No real database connected: the temporary one starts with the demo catalogue so the store isn't empty.
if (getenv('DB_CONNECTION') === 'sqlite' && str_starts_with((string) getenv('DB_DATABASE'), '/tmp/')) {
    $env('SEED_DEMO', 'true');
}

$fail = function (string $title, string $body): never {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo "<!doctype html><meta name=viewport content='width=device-width'><title>Setup needed</title>"
        ."<body style='font:16px/1.6 system-ui;max-width:640px;margin:10vh auto;padding:0 20px'>"
        ."<h1 style='font-size:22px'>$title</h1><p>$body</p>";
    exit;
};

if (! getenv('APP_KEY')) {
    $fail('APP_KEY is missing', 'Add an <b>APP_KEY</b> environment variable in Vercel → Settings → Environment Variables '
        .'(tick <b>Production</b>), then open Deployments and <b>Redeploy</b> the latest one.'
        // Names only, never values — tells us whether Vercel's variables reach PHP at all.
        .'<br><small style="color:#666">Diagnostics: Vercel system vars '.(getenv('VERCEL') ? 'visible' : 'NOT visible')
        .' · ADMIN_EMAIL '.(getenv('ADMIN_EMAIL') ? 'set' : 'missing')
        .' · ADMIN_PASSWORD '.(getenv('ADMIN_PASSWORD') ? 'set' : 'missing').'</small>');
}

foreach (['bootstrap', 'storage/app/public', 'storage/framework/cache/data', 'storage/framework/views', 'storage/framework/sessions', 'storage/logs'] as $dir) {
    is_dir("/tmp/$dir") || mkdir("/tmp/$dir", 0777, true);
}

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->useStoragePath('/tmp/storage');

// First request on a fresh instance: create / update the database.
if (! file_exists('/tmp/.db-ready')) {
    if (getenv('DB_CONNECTION') === 'sqlite' && ! file_exists(getenv('DB_DATABASE'))) {
        touch(getenv('DB_DATABASE'));
    }

    $console = $app->make(ConsoleKernel::class);
    try {
        $console->call('migrate', ['--force' => true]);
        if (DB::table('users')->count() === 0) {
            $console->call('db:seed', ['--force' => true]);
        }
    } catch (Throwable $e) {
        error_log('Database setup failed: '.$e->getMessage());
        $fail('The store could not set up its database',
            str_contains($e->getMessage(), 'ADMIN_')
                ? 'Add <b>ADMIN_EMAIL</b> and <b>ADMIN_PASSWORD</b> (10+ characters) in Vercel → Settings → Environment Variables, then redeploy.'
                : 'Check the function logs in Vercel for details.');
    }
    touch('/tmp/.db-ready');
}

$app->handleRequest(Request::capture());
