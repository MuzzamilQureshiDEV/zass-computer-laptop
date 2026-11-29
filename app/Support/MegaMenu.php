<?php

namespace App\Support;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;

/**
 * Data for the header "Shop" mega menu: Laptops / Laptop parts / Brands.
 * Built once and cached with the rest of the catalogue (Catalog::flush() clears it).
 */
class MegaMenu
{
    public const LAPTOP_SLUG = 'laptops';

    public static function data(): array
    {
        // Columns go in select(), not get(): get([...]) would drop the withCount() sub-query.
        $categories = Category::active()->select(['id', 'name', 'slug', 'art', 'image'])
            ->withCount(['products' => fn ($q) => $q->visible()])
            ->get();

        $laptops = $categories->firstWhere('slug', self::LAPTOP_SLUG);
        $parts = $categories->where('slug', '!=', self::LAPTOP_SLUG)->values();

        $groups = [];

        if ($laptops) {
            $items = [[
                'label' => 'All laptops', 'url' => route('category', $laptops), 'count' => $laptops->products_count, 'icon' => 'all',
            ]];

            $byCondition = Product::visible()->where('category_id', $laptops->id)
                ->selectRaw('`condition`, count(*) as n')->groupBy('condition')->pluck('n', 'condition');
            foreach (Product::CONDITIONS as $key => $label) {
                if ($byCondition[$key] ?? 0) {
                    $items[] = ['label' => $label.' laptops', 'url' => route('category', [$laptops, 'condition[]' => $key]), 'count' => $byCondition[$key], 'icon' => $key];
                }
            }

            $laptopBrands = Brand::active()->select(['id', 'name', 'slug'])
                ->withCount(['products' => fn ($q) => $q->visible()->where('category_id', $laptops->id)])
                ->get()->where('products_count', '>', 0);
            foreach ($laptopBrands as $b) {
                // Show a real photo of that brand's best-selling laptop.
                $photo = Product::visible()->where('category_id', $laptops->id)->where('brand_id', $b->id)
                    ->whereNotNull('images')->orderByDesc('sold_count')->get(['images'])
                    ->map(fn ($p) => $p->mainImage())->filter()->first();
                $items[] = [
                    'label' => $b->name.' laptops', 'url' => route('category', [$laptops, 'brand[]' => $b->slug]), 'count' => $b->products_count,
                    'art' => $b->name === 'Apple' ? 'macbook' : 'laptop',
                    'image' => $photo ? Storage::disk('public')->url(ImageOptimizer::thumb($photo)) : null,
                ];
            }

            $groups[] = ['key' => 'laptops', 'title' => 'Laptops', 'all' => ['label' => 'Shop all laptops', 'url' => route('category', $laptops)], 'items' => $items];
        }

        if ($parts->isNotEmpty()) {
            $groups[] = [
                'key' => 'parts', 'title' => 'Laptop parts & upgrades',
                'all' => ['label' => 'Shop all parts', 'url' => route('shop', ['category' => $parts->pluck('slug')->all()])],
                'items' => $parts->map(fn ($c) => [
                    'label' => $c->name, 'url' => route('category', $c), 'count' => $c->products_count, 'art' => $c->art, 'image' => $c->imageUrl(),
                ])->all(),
            ];
        }

        $brands = Brand::active()->select(['id', 'name', 'slug'])->withCount(['products' => fn ($q) => $q->visible()])->get()->where('products_count', '>', 0);
        if ($brands->isNotEmpty()) {
            $groups[] = [
                'key' => 'brands', 'title' => 'Brands',
                'all' => ['label' => 'Shop all products', 'url' => route('shop')],
                'items' => $brands->map(fn ($b) => ['label' => $b->name, 'url' => route('brand', $b), 'count' => $b->products_count, 'initial' => mb_substr($b->name, 0, 1)])->values()->all(),
            ];
        }

        return $groups;
    }
}
