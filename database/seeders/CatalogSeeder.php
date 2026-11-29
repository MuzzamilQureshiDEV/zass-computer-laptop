<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\Catalog;
use Illuminate\Database\Seeder;

/**
 * The store sells laptops and laptop parts only.
 * Safe to run again: it updates by name and never deletes anything.
 *   php artisan db:seed --class=CatalogSeeder
 */
class CatalogSeeder extends Seeder
{
    /** Categories from the old desktop / gaming-gear catalogue. Hidden (not deleted) so past orders keep their links. */
    private const RETIRED_CATEGORIES = ['Graphics cards', 'Monitors', 'Desktop PCs', 'Keyboards', 'Mice', 'Headphones'];

    private const RETIRED_BRANDS = ['Logitech', 'Razer', 'Gigabyte', 'Corsair', 'Redragon', 'HyperX', 'LG', 'AMD', 'Intel', 'Zass Build'];

    public function run(): void
    {
        $demo = ! app()->isProduction() || env('SEED_DEMO', false);

        // The old "Storage" category becomes "SSDs & storage" (same page address).
        Category::where('name', 'Storage')->first()?->update(['name' => 'SSDs & storage']);

        $cats = collect([
            // name, illustration, tile size, tile style, description
            ['Laptops', 'laptop', 'hero', 'default', 'Gaming, business, student and MacBooks — new, open box and used.'],
            ['SSDs & storage', 'ssd', 'wide', 'default', 'NVMe and SATA SSDs to speed up any laptop.'],
            ['RAM', 'ram', 'normal', 'default', null],
            ['Batteries', 'battery', 'normal', 'hot', null],
            ['Chargers & adapters', 'charger', 'normal', 'default', null],
            ['Laptop screens', 'screen', 'normal', 'default', null],
            ['Laptop keyboards', 'keyboard', 'normal', 'default', null],
            ['Cooling fans', 'fan', 'normal', 'default', null],
        ])->mapWithKeys(fn ($c, $i) => [$c[0] => Category::updateOrCreate(['name' => $c[0]], [
            'art' => $c[1], 'tile_size' => $c[2], 'tile_style' => $c[3], 'description' => $c[4], 'sort_order' => $i, 'is_active' => true,
        ])]);

        $brands = collect(['Lenovo', 'HP', 'Dell', 'Apple', 'ASUS', 'MSI', 'Acer', 'Samsung', 'Kingston', 'Crucial', 'BOE'])
            ->mapWithKeys(fn ($b, $i) => [$b => Brand::updateOrCreate(['name' => $b], ['sort_order' => $i, 'is_active' => true])]);

        // Hide the old desktop / gaming-gear catalogue.
        $retired = Category::whereIn('name', self::RETIRED_CATEGORIES)->pluck('id');
        Product::whereIn('category_id', $retired)->update(['is_active' => false, 'is_hero' => false, 'is_featured' => false]);
        Category::whereIn('id', $retired)->update(['is_active' => false]);
        Brand::whereIn('name', self::RETIRED_BRANDS)->update(['is_active' => false]);

        $specsLaptop = ['Processor' => 'Intel Core i5 12th Gen', 'RAM' => '16GB DDR4', 'Storage' => '512GB NVMe SSD', 'Display' => '15.6" FHD 144Hz', 'Graphics' => 'NVIDIA RTX 3050 4GB', 'OS' => 'Windows 11'];

        $products = [
            // name, cat, brand, price, compare, art, stock, condition, featured, hero, sold, uses, daysAgo, specs
            ['HP Victus 15 — Core i5 12th Gen, RTX 3050, 16GB, 512GB SSD', 'Laptops', 'HP', 214000, 239000, 'laptop', 6, 'new', false, true, 40, ['gaming', 'study'], 40, $specsLaptop],
            ['Dell Latitude 5420 — Core i7 11th Gen, 16GB, 256GB SSD (Used A+)', 'Laptops', 'Dell', 98000, 125000, 'laptop', 9, 'used', false, false, 55, ['work'], 60, $specsLaptop],
            ['MacBook Air M2 13" — 8GB / 256GB, Midnight', 'Laptops', 'Apple', 249000, null, 'macbook', 4, 'new', true, true, 38, ['study', 'creative', 'work'], 50, $specsLaptop],
            ['Lenovo ThinkPad T14 Gen 2 — Ryzen 5 Pro, 16GB, 512GB (Open Box)', 'Laptops', 'Lenovo', 112000, 148000, 'laptop', 5, 'open_box', false, false, 21, ['work', 'study'], 5, $specsLaptop],
            ['ASUS TUF Gaming A15 — Ryzen 7, RTX 4060, 16GB, 1TB SSD', 'Laptops', 'ASUS', 329000, null, 'laptop', 3, 'new', true, false, 12, ['gaming', 'creative'], 3, $specsLaptop],
            ['Lenovo Legion 5 Pro — RTX 4060, 16" 165Hz', 'Laptops', 'Lenovo', 389000, null, 'laptop', 2, 'new', true, true, 9, ['gaming', 'creative'], 30, $specsLaptop],

            ['Samsung 990 EVO 1TB NVMe M.2 SSD — PCIe 4.0', 'SSDs & storage', 'Samsung', 24500, null, 'ssd', 20, 'new', true, false, 36, [], 10, ['Form factor' => 'M.2 2280', 'Interface' => 'PCIe 4.0 NVMe', 'Capacity' => '1TB']],
            ['Kingston NV2 500GB NVMe M.2 SSD', 'SSDs & storage', 'Kingston', 9800, 11500, 'ssd', 30, 'new', false, false, 44, [], 110, ['Form factor' => 'M.2 2280', 'Interface' => 'PCIe 4.0 NVMe', 'Capacity' => '500GB']],
            ['Crucial MX500 1TB 2.5" SATA SSD', 'SSDs & storage', 'Crucial', 19500, 21500, 'ssd', 12, 'new', false, false, 27, [], 25, ['Form factor' => '2.5" SATA', 'Interface' => 'SATA III', 'Capacity' => '1TB']],

            ['Kingston FURY Impact 16GB DDR4 3200MHz SODIMM', 'RAM', 'Kingston', 13500, 15000, 'ram', 22, 'new', true, false, 52, [], 15, ['Type' => 'DDR4 SODIMM (laptop)', 'Speed' => '3200MHz', 'Capacity' => '16GB']],
            ['Crucial 8GB DDR4 3200MHz SODIMM Laptop RAM', 'RAM', 'Crucial', 6200, null, 'ram', 35, 'new', false, false, 64, [], 80, ['Type' => 'DDR4 SODIMM (laptop)', 'Speed' => '3200MHz', 'Capacity' => '8GB']],
            ['Samsung 16GB DDR5 4800MHz SODIMM Laptop RAM', 'RAM', 'Samsung', 17500, null, 'ram', 10, 'new', false, false, 18, [], 6, ['Type' => 'DDR5 SODIMM (laptop)', 'Speed' => '4800MHz', 'Capacity' => '16GB']],

            ['Dell Latitude 5420 / 5520 Battery — 4-cell 63Wh (Original)', 'Batteries', 'Dell', 14500, 16500, 'battery', 8, 'new', false, false, 23, [], 35, ['Compatible with' => 'Dell Latitude 5420, 5520', 'Capacity' => '63Wh, 4-cell']],
            ['HP HT03XL Laptop Battery — 41.9Wh', 'Batteries', 'HP', 7800, null, 'battery', 15, 'new', false, false, 31, [], 55, ['Compatible with' => 'HP 250 G7, 255 G7, Pavilion 15', 'Capacity' => '41.9Wh, 3-cell']],

            ['Lenovo 65W USB-C Laptop Charger (Original)', 'Chargers & adapters', 'Lenovo', 6500, 7500, 'charger', 25, 'new', true, false, 70, [], 20, ['Output' => '65W USB-C PD', 'Compatible with' => 'ThinkPad, IdeaPad and other USB-C laptops']],
            ['Apple 67W USB-C Power Adapter', 'Chargers & adapters', 'Apple', 16500, null, 'charger', 6, 'new', false, false, 14, [], 45, ['Output' => '67W USB-C', 'Compatible with' => 'MacBook Air, MacBook Pro 14"']],
            ['Dell 90W Laptop Charger — 7.4mm Barrel', 'Chargers & adapters', 'Dell', 5200, null, 'charger', 18, 'new', false, false, 39, [], 90, ['Output' => '90W, 19.5V', 'Connector' => '7.4mm barrel']],

            ['BOE 15.6" FHD IPS 144Hz Laptop Screen — 40-pin eDP', 'Laptop screens', 'BOE', 18500, 21000, 'screen', 5, 'new', false, false, 11, [], 12, ['Size' => '15.6"', 'Resolution' => '1920 × 1080', 'Refresh rate' => '144Hz', 'Connector' => '40-pin eDP']],
            ['BOE 14" FHD IPS Laptop Screen — 30-pin eDP', 'Laptop screens', 'BOE', 11500, null, 'screen', 7, 'new', false, false, 16, [], 65, ['Size' => '14"', 'Resolution' => '1920 × 1080', 'Refresh rate' => '60Hz', 'Connector' => '30-pin eDP']],

            ['HP Pavilion 15 Replacement Keyboard — Backlit', 'Laptop keyboards', 'HP', 4500, null, 'keyboard', 12, 'new', false, false, 19, [], 40, ['Compatible with' => 'HP Pavilion 15-cs, 15-eg', 'Layout' => 'US, backlit']],
            ['Lenovo ThinkPad T14 Replacement Keyboard', 'Laptop keyboards', 'Lenovo', 6800, 7800, 'keyboard', 6, 'new', false, false, 9, [], 28, ['Compatible with' => 'ThinkPad T14 Gen 1/2, P14s', 'Layout' => 'US, backlit with TrackPoint']],

            ['ASUS TUF A15 CPU + GPU Cooling Fan Set', 'Cooling fans', 'ASUS', 5800, null, 'fan', 9, 'new', false, false, 13, [], 22, ['Compatible with' => 'ASUS TUF Gaming A15 FA506/FA507', 'Includes' => 'CPU fan + GPU fan']],
            ['Dell Latitude 5420 CPU Cooling Fan', 'Cooling fans', 'Dell', 3200, 3800, 'fan', 14, 'new', false, false, 17, [], 75, ['Compatible with' => 'Dell Latitude 5420, 5520']],
        ];

        foreach ($demo ? $products : [] as $p) {
            $product = Product::updateOrCreate(['name' => $p[0]], [
                'category_id' => $cats[$p[1]]->id,
                'brand_id' => $brands[$p[2]]->id,
                'price' => $p[3],
                'compare_price' => $p[4],
                'art' => $p[5],
                'stock' => $p[6],
                'condition' => $p[7],
                'is_featured' => $p[8],
                'is_hero' => $p[9],
                'is_active' => true,
                'sold_count' => $p[10],
                'use_tags' => $p[11],
                'warranty' => $p[7] === 'new' ? '1 year official warranty' : '7 days checking warranty',
                'short_description' => 'Tested in store before dispatch. '.($p[7] === 'used' ? 'Grade A+ condition, minimal signs of use.' : 'Sealed box with official warranty.'),
                'description' => '<p>'.e($p[0]).' — available now at Zass Computers & Laptops. Every unit is checked by our technicians before it ships, and you can visit the store to see it in person.</p>',
                'specs' => $p[13] + ['Brand' => $p[2], 'Condition' => Product::CONDITIONS[$p[7]]],
            ]);
            $product->timestamps = false;
            $product->forceFill(['created_at' => now()->subDays($p[12])])->saveQuietly();
        }

        Catalog::flush(); // bulk updates above skip model events, so clear the cached pages here
    }
}
