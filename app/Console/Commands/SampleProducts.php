<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\Catalog;
use App\Support\Settings;
use Database\Seeders\CatalogSeeder;
use Illuminate\Console\Command;

/**
 * Adds (or removes) the sample laptops and parts so a fresh store isn't empty.
 * Only products — never sample reviews or ratings. Every sample gets an SKU
 * starting with "SAMPLE-", which is how --remove finds them again.
 *
 *   php artisan zass:sample-products            add them
 *   php artisan zass:sample-products --remove   delete them before launch
 */
class SampleProducts extends Command
{
    protected $signature = 'zass:sample-products {--remove : Delete every SAMPLE- product}';

    protected $description = 'Add or remove the sample products (no reviews)';

    public function handle(): int
    {
        if ($this->option('remove')) {
            $n = 0;
            Product::where('sku', 'like', 'SAMPLE-%')->get()->each(function (Product $p) use (&$n) {
                $p->delete();
                $n++;
            });
            Catalog::flush();
            $this->log("Removed {$n} sample products.");

            return self::SUCCESS;
        }

        $before = Product::pluck('id')->all();

        putenv('SEED_DEMO=1');
        $_ENV['SEED_DEMO'] = $_SERVER['SEED_DEMO'] = '1';
        $this->callSilently('db:seed', ['--class' => CatalogSeeder::class, '--force' => true]);

        $added = Product::whereNotIn('id', $before)->get();
        foreach ($added as $p) {
            if (blank($p->sku)) {
                $p->forceFill(['sku' => 'SAMPLE-'.$p->id])->saveQuietly();
            }
        }

        // Give the flash-deals countdown a real end date.
        if (! Settings::get('deals_end_at')) {
            Settings::put(['deals_end_at' => now()->addDays(7)->endOfDay()->toDateTimeString()]);
        }
        Catalog::flush();

        $this->log('Added '.$added->count().' sample products (SKU SAMPLE-…). Total products: '.Product::count().'.');

        return self::SUCCESS;
    }

    private function log(string $message): void
    {
        $this->info($message);
        @file_put_contents(storage_path('logs/install.log'), now()->toDateTimeString().' '.$message."\n", FILE_APPEND);
    }
}
