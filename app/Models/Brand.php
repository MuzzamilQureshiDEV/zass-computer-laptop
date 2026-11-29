<?php

namespace App\Models;

use App\Models\Concerns\FlushesCatalog;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use FlushesCatalog, HasSlug;

    protected $fillable = ['name', 'slug', 'logo', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'bool'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }
}
