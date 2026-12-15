<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * One-time production setup on Hostinger shared hosting, run from a cron job
 * (no SSH needed). Safe to run again: it does nothing once installed.
 *
 *   php artisan zass:hostinger-install <db> <db_user> <db_password> <https://site-url>
 */
class HostingerInstall extends Command
{
    protected $signature = 'zass:hostinger-install
        {database : Full MySQL database name}
        {user : Full MySQL user}
        {password : MySQL password}
        {url : Public site URL, e.g. https://example.com}
        {--admin-email=admin@zasscomputers.pk : Login email for the owner account}';

    protected $description = 'First-time production setup: .env, database tables, owner account, storage link and caches';

    public function handle(): int
    {
        $marker = storage_path('app/.installed');
        if (is_file($marker)) {
            $this->info('Already installed on '.trim(file_get_contents($marker)).' — nothing to do.');

            return self::SUCCESS;
        }

        $adminPassword = Str::password(16, symbols: false);

        // 1. Write .env (new process steps below read it fresh).
        $env = [
            'APP_NAME' => '"Zass Computers"',
            'APP_ENV' => 'production',
            'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'APP_DEBUG' => 'false',
            'APP_URL' => rtrim($this->argument('url'), '/'),
            'APP_TIMEZONE' => 'Asia/Karachi',
            'APP_LOCALE' => 'en',
            'LOG_CHANNEL' => 'daily',
            'LOG_LEVEL' => 'warning',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_DATABASE' => $this->argument('database'),
            'DB_USERNAME' => $this->argument('user'),
            'DB_PASSWORD' => $this->argument('password'),
            'SESSION_DRIVER' => 'file',
            'SESSION_LIFETIME' => '10080',
            'SESSION_SECURE_COOKIE' => str_starts_with($this->argument('url'), 'https://') ? 'true' : 'false',
            'CACHE_STORE' => 'file',
            'QUEUE_CONNECTION' => 'sync',
            'FILESYSTEM_DISK' => 'public',
            'ADMIN_EMAIL' => $this->option('admin-email'),
            'ADMIN_PASSWORD' => $adminPassword,
        ];
        $this->writeEnv($env);
        $this->line('✓ .env written');

        // 2. Run the rest in fresh PHP processes so they load the new .env.
        foreach ([
            ['migrate', '--force'],
            ['db:seed', '--force'],
            ['storage:link'],
            ['optimize'],
            ['filament:optimize'],
        ] as $args) {
            $result = Process::path(base_path())->timeout(300)->run([PHP_BINARY, 'artisan', ...$args, '--no-interaction']);
            $this->line(($result->successful() ? '✓ ' : '✗ ').implode(' ', $args));
            if (! $result->successful()) {
                $this->error(Str::limit($result->errorOutput() ?: $result->output(), 1500));
                if ($args[0] === 'migrate' || $args[0] === 'db:seed') {
                    return self::FAILURE; // keep .env so it can be retried; marker not written
                }
            }
        }

        // 3. Owner password: never left in .env, saved once to a private file for the owner.
        unset($env['ADMIN_PASSWORD']);
        $this->writeEnv($env);
        Process::path(base_path())->run([PHP_BINARY, 'artisan', 'config:cache', '--no-interaction']);
        file_put_contents(storage_path('app/FIRST-LOGIN.txt'),
            "Zass admin login\nURL: {$env['APP_URL']}/admin\nEmail: {$env['ADMIN_EMAIL']}\nPassword: {$adminPassword}\n\nChange it after your first login (top-right menu → Profile), then delete this file.\n");

        file_put_contents($marker, now()->toDateTimeString());
        $this->info('Installed. Owner login saved to storage/app/FIRST-LOGIN.txt');

        return self::SUCCESS;
    }

    private function writeEnv(array $values): void
    {
        $lines = collect($values)->map(function ($v, $k) {
            $v = (string) $v;
            if ($v !== '' && ! str_starts_with($v, '"') && preg_match('/[\s#"\'$]/', $v)) {
                $v = '"'.addcslashes($v, '"\\').'"';
            }

            return "{$k}={$v}";
        });
        file_put_contents(base_path('.env'), $lines->implode("\n")."\n");
        @chmod(base_path('.env'), 0600);
    }
}
