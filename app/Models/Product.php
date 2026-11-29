<?php

namespace App\Models;

use App\Models\Concerns\FlushesCatalog;
use App\Models\Concerns\HasSlug;
use App\Support\ImageOptimizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use FlushesCatalog, HasSlug;

    public const CONDITIONS = [
        'new' => 'New',
        'open_box' => 'Open box',
        'used' => 'Used',
    ];

    public const USES = [
        'gaming' => 'Gaming',
        'work' => 'Office & business',
        'study' => 'Students',
        'creative' => 'Creators',
    ];

    public const ARTS = [
        'laptop' => 'Laptop', 'macbook' => 'MacBook', 'ssd' => 'SSD / storage', 'ram' => 'RAM', 'battery' => 'Battery',
        'charger' => 'Charger', 'screen' => 'Laptop screen', 'keyboard' => 'Keyboard', 'fan' => 'Cooling fan',
    ];

    protected $fillable = [
        'category_id', 'brand_id', 'name', 'slug', 'sku', 'short_description', 'description', 'specs',
        'price', 'compare_price', 'stock', 'condition', 'warranty', 'images', 'remove_bg', 'art', 'use_tags',
        'is_active', 'is_featured', 'is_hero', 'sold_count', 'meta_title', 'meta_description',
    ];

    protected $casts = [
        'specs' => 'array',
        'images' => 'array',
        'remove_bg' => 'bool',
        'use_tags' => 'array',
        'is_active' => 'bool',
        'is_featured' => 'bool',
        'is_hero' => 'bool',
        'price' => 'int',
        'compare_price' => 'int',
        'stock' => 'int',
    ];

    protected static function booted(): void
    {
        static::saving(function (Product $p) {
            if ($p->isDirty('images')) {
                $old = collect($p->getOriginal('images') ?: []);
                $new = collect($p->images ?: [])->map(fn ($img) => ImageOptimizer::process($img, (bool) ($p->remove_bg ?? true)))->values();
                $old->diff($new)->each(fn ($img) => ImageOptimizer::delete($img));
                $p->images = $new->all();
            }
            if ($p->compare_price !== null && $p->compare_price <= $p->price) {
                $p->compare_price = null;
            }
        });

        static::deleted(fn (Product $p) => collect($p->images ?: [])->each(fn ($img) => ImageOptimizer::delete($img)));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOnSale(Builder $q): Builder
    {
        return $q->whereNotNull('compare_price')->whereColumn('compare_price', '>', 'price');
    }

    public function discount(): int
    {
        return $this->compare_price ? (int) round((1 - $this->price / $this->compare_price) * 100) : 0;
    }

    public function inStock(): bool
    {
        return $this->stock > 0;
    }

    public function isNew(): bool
    {
        return $this->created_at && $this->created_at->gt(now()->subDays(21));
    }

    public function conditionLabel(): string
    {
        return self::CONDITIONS[$this->condition] ?? 'New';
    }

    public function mainImage(): ?string
    {
        return $this->images[0] ?? null;
    }

    public static function imageUrl(?string $path, bool $small = false): ?string
    {
        if (! $path) {
            return null;
        }

        return url(Storage::disk('public')->url($small ? ImageOptimizer::thumb($path) : $path));
    }

    public function shortName(): string
    {
        return trim(explode(' — ', $this->name)[0]);
    }
}
