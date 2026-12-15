<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One-time production setup on Hostinger shared hosting, run from a cron job
 * (no SSH needed). Everything runs in this one PHP process because Hostinger
 * disables proc_open/exec and symlink. Safe to run again: it stops once installed.
 *
 *   php artisan zass:hostinger-install <db> <db_password> [--user=] [--url=]
 * Progress is also written to storage/logs/install.log (cron output is not always kept).
 */
class HostingerInstall extends Command
{
    protected $signature = 'zass:hostinger-install
        {database : Full MySQL database name}
        {password : MySQL password}
        {--user= : MySQL user (default: same as the database name)}
        {--url= : Public site URL (default: https://<domain folder this app lives in>)}
        {--admin-email=admin@zasscomputers.pk : Login email for the owner account}';

    protected $description = 'First-time production setup: .env, database tables, owner account and caches';

    public function handle(): int
    {
        $marker = storage_path('app/.installed');
        if (is_file($marker)) {
            $this->say('Already installed on '.trim(file_get_contents($marker)).' - nothing to do.');

            return self::SUCCESS;
        }

        $url = rtrim($this->option('url') ?: 'https://'.basename(dirname(base_path())), '/');
        $user = $this->option('user') ?: $this->argument('database');
        $this->say('Install started '.now()->toDateTimeString().' for '.$url);
        $adminEmail = $this->option('admin-email');
        $adminPassword = Str::password(16, symbols: false);

        $env = [
            'APP_NAME' => '"Zass Computers"',
            'APP_ENV' => 'production',
            'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'APP_DEBUG' => 'false',
            'APP_URL' => $url,
            'APP_TIMEZONE' => 'Asia/Karachi',
            'APP_LOCALE' => 'en',
            'LOG_CHANNEL' => 'daily',
            'LOG_LEVEL' => 'warning',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_DATABASE' => $this->argument('database'),
            'DB_USERNAME' => $user,
            'DB_PASSWORD' => $this->argument('password'),
            'SESSION_DRIVER' => 'file',
            'SESSION_LIFETIME' => '10080',
            'SESSION_SECURE_COOKIE' => str_starts_with($url, 'https://') ? 'true' : 'false',
            'CACHE_STORE' => 'file',
            'QUEUE_CONNECTION' => 'sync',
            'FILESYSTEM_DISK' => 'public',
            'ADMIN_EMAIL' => $adminEmail,
        ];

        // 1. Point this running process at production + MySQL (the .env is written at the end,
        //    so a failed run leaves no half-configured site behind).
        Artisan::call('config:clear');
        $this->app['env'] = 'production';
        config([
            'app.env' => 'production',
            'app.url' => $url,
            'database.default' => 'mysql',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.port' => '3306',
            'database.connections.mysql.database' => $env['DB_DATABASE'],
            'database.connections.mysql.username' => $env['DB_USERNAME'],
            'database.connections.mysql.password' => $env['DB_PASSWORD'],
            'cache.default' => 'file',
        ]);
        DB::purge();
        foreach (['ADMIN_EMAIL' => $adminEmail, 'ADMIN_PASSWORD' => $adminPassword, 'APP_ENV' => 'production'] as $k => $v) {
            putenv("{$k}={$v}");
            $_ENV[$k] = $_SERVER[$k] = $v;
        }

        try {
            DB::connection()->getPdo();
            $this->say('OK  database connection');
        } catch (\Throwable $e) {
            $this->say('Database connection failed: '.$e->getMessage());

            return self::FAILURE;
        }

        // 2. Tables, owner account, base categories/brands/info pages.
        foreach ([['migrate', ['--force' => true]], ['db:seed', ['--force' => true]]] as [$cmd, $args]) {
            try {
                $code = Artisan::call($cmd, $args);
            } catch (\Throwable $e) {
                $this->say("{$cmd} failed: ".$e->getMessage());

                return self::FAILURE;
            }
            $this->say(($code === 0 ? 'OK  ' : 'ERR ').$cmd);
            if ($code !== 0) {
                $this->say(Artisan::output());

                return self::FAILURE;
            }
        }

        // 3. Write .env (the admin password is never stored in it).
        $this->writeEnv($env);
        $this->say('OK  .env written');

        // 4. Caches. config:cache builds from the fresh .env just written.
        foreach (['config:cache', 'route:cache', 'view:cache', 'event:cache', 'filament:optimize'] as $cmd) {
            try {
                $code = Artisan::call($cmd);
                $this->say(($code === 0 ? 'OK  ' : 'WARN ').$cmd);
            } catch (\Throwable $e) {
                $this->say("WARN {$cmd}: ".Str::limit($e->getMessage(), 200));
            }
        }

        file_put_contents(storage_path('app/FIRST-LOGIN.txt'),
            "Zass admin login\nURL: {$url}/admin\nEmail: {$adminEmail}\nPassword: {$adminPassword}\n\n"
            ."Change it after your first login (top-right menu > Profile), then delete this file.\n");
        @chmod(storage_path('app/FIRST-LOGIN.txt'), 0600);

        file_put_contents($marker, now()->toDateTimeString());
        $this->say('Installed. Owner login saved to storage/app/FIRST-LOGIN.txt');

        return self::SUCCESS;
    }

    private function say(string $message): void
    {
        $this->getOutput()->writeln($message);
        @file_put_contents(storage_path('logs/install.log'), $message."
", FILE_APPEND);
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
