<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/** Store-wide settings (phone, WhatsApp, bank details…) cached in one blob. */
class Settings
{
    public const DEFAULTS = [
        'store_name' => 'Zass Computers & Laptops',
        'tagline' => 'Laptops, laptop parts & upgrades',
        'phone' => '+92 21 32270823',
        'whatsapp' => '923490950536',
        'email' => 'info@zasscomputers.pk',
        'address' => 'Shop GE 25–27, Ground Floor, Techno City Mall, Hasrat Mohani Road (off I.I. Chundrigar Road), New Chali, Karachi, 74000',
        'hours' => 'Mon–Sat · 11 AM – 9 PM',
        'opens' => '11:00',          // 24h, used for the live "Open now" badge
        'closes' => '21:00',
        'closed_on' => 'Sunday',     // day the store is shut ('' = open every day)
        'map_url' => null,           // Google Maps link; blank = search the address
        'map_pin' => '24.851054, 67.008026', // "lat, lng" of the shop (Techno City Mall, Karachi) for the live map
        'announcement' => 'Free delivery on orders over Rs 50,000',
        'delivery_fee' => '500',
        'free_delivery_over' => '50000',
        'bank_name' => 'Meezan Bank',
        'bank_account_title' => 'Zass Computers',
        'bank_account_number' => '0000-0000000000',
        'bank_iban' => 'PK00MEZN0000000000000000',
        'deals_end_at' => null,
        'facebook' => null,
        'instagram' => null,
        'tiktok' => null,
        'youtube' => null,
        'google_verification' => null, // Google Search Console "HTML tag" code (content="…" part only)
        'bing_verification' => null,   // Bing Webmaster Tools meta tag code
        'rating_text' => null, // e.g. "4.9/5 from 2,000+ customers" — only fill in with real numbers
    ];

    public static function all(): array
    {
        return Cache::rememberForever('settings', function () {
            try {
                $saved = Setting::query()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                $saved = [];
            }

            return array_merge(self::DEFAULTS, array_filter($saved, fn ($v) => $v !== null));
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings');
    }
}
