<?php

namespace App\Models\Concerns;

use App\Support\Catalog;

trait FlushesCatalog
{
    public static function bootFlushesCatalog(): void
    {
        static::saved(fn () => Catalog::flush());
        static::deleted(fn () => Catalog::flush());
    }
}
