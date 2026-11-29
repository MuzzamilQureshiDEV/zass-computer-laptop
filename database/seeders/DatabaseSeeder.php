<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // On the live server only the real basics are created (owner, categories, brands, info pages).
        // Sample products and sample reviews are added only locally, or with SEED_DEMO=true.
        $demo = ! app()->isProduction() || env('SEED_DEMO', false);

        // Owner account — credentials come from .env (ADMIN_EMAIL / ADMIN_PASSWORD).
        if (app()->isProduction() && (! env('ADMIN_EMAIL') || strlen((string) env('ADMIN_PASSWORD')) < 10)) {
            throw new \RuntimeException('Set ADMIN_EMAIL and a strong ADMIN_PASSWORD (10+ characters) in .env before seeding.');
        }
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@zass.test')],
            ['name' => 'Store Owner', 'password' => env('ADMIN_PASSWORD', Str::random(20)), 'role' => 'owner'],
        );

        if ($demo) {
            Settings::put(['deals_end_at' => now()->addDays(3)->endOfDay()->toDateTimeString(), 'rating_text' => '4.9/5 from 2,000+ customers (sample)']);
        }

        // Categories, brands and (locally) sample products: laptops and laptop parts only.
        $this->call(CatalogSeeder::class);

        foreach ([
            ['Ahmed R.', 'Lahore', 'Bought a used ThinkPad — looked brand new and they tested everything on video call before shipping. Arrived in 2 days.'],
            ['Sana K.', 'Karachi', "Honest advice on WhatsApp. They talked me out of a new laptop I didn't need and upgraded my old one with more RAM and an SSD instead."],
            ['Bilal M.', 'Islamabad', 'Best price for the MacBook Air I could find, plus real warranty. Packaging was solid and COD was smooth.'],
        ] as $i => $t) {
            if (! $demo) {
                break; // never publish sample reviews on the live site
            }
            Testimonial::updateOrCreate(['name' => $t[0]], ['city' => $t[1], 'text' => $t[2], 'sort_order' => $i]);
        }

        foreach ([
            'Warranty policy' => '<p>All new products carry the official manufacturer or distributor warranty stated on the product page. Used and open-box items include a 7-day checking warranty.</p><p>To claim warranty, bring the product with its box and invoice to our store or contact us on WhatsApp.</p>',
            'Shipping & delivery' => '<p>We deliver all over Pakistan through trusted couriers. Orders confirmed before 5 PM are usually dispatched the same day.</p><p>Delivery normally takes 2–4 working days. Free delivery on orders above the amount shown at checkout.</p>',
            'Returns' => '<p>If a product arrives damaged or not as described, tell us within 48 hours of delivery and we will replace or refund it.</p><p>Opened software, consumables and items damaged after delivery cannot be returned.</p>',
            'FAQs' => '<p><strong>Do you offer cash on delivery?</strong><br>Yes, everywhere in Pakistan.</p><p><strong>Can I visit the store?</strong><br>Yes — see our address and timings at the bottom of every page.</p><p><strong>Do you accept trade-ins?</strong><br>Yes, send photos and specs of your laptop on WhatsApp for a quote.</p>',
        ] as $title => $content) {
            Page::updateOrCreate(['title' => $title], ['content' => $content]);
        }
    }
}
