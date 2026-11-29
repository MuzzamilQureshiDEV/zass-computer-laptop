<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Versioned cache for storefront queries. Any catalogue change calls
 * Catalog::flush(), which bumps the version so every cached block is
 * rebuilt on the next request (works on file/database cache drivers).
 */
class Catalog
{
    public static function remember(string $key, Closure $callback, int $ttl = 3600): mixed
    {
        $v = Cache::get('catalog_version', 1);

        return Cache::remember("catalog:{$v}:{$key}", $ttl, $callback);
    }

    public static function flush(): void
    {
        Cache::forever('catalog_version', Cache::get('catalog_version', 1) + 1);
    }
}
