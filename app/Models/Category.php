<?php

namespace App\Models;

use App\Models\Concerns\FlushesCatalog;
use App\Models\Concerns\HasSlug;
use App\Support\ImageOptimizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    use FlushesCatalog, HasSlug;

    protected $fillable = ['name', 'slug', 'description', 'image', 'art', 'tile_size', 'tile_style', 'sort_order', 'is_active', 'show_on_home'];

    protected $casts = ['is_active' => 'bool', 'show_on_home' => 'bool'];

    protected static function booted(): void
    {
        static::saving(function (Category $c) {
            if ($c->isDirty('image')) {
                ImageOptimizer::delete($c->getOriginal('image'));
                $c->image = ImageOptimizer::process($c->image);
            }
        });
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}
