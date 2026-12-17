<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Testimonial;
use App\Support\Catalog;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    private const CARD_COLUMNS = ['id', 'category_id', 'brand_id', 'name', 'slug', 'price', 'compare_price', 'stock', 'condition', 'images', 'art', 'created_at'];

    public function home()
    {
        $data = Catalog::remember('home', function () {
            $card = fn () => Product::visible()->select(self::CARD_COLUMNS)->with('brand:id,name');

            $best = $card()->with('category:id,name')->orderByDesc('sold_count')->limit(12)->get();

            return [
                'hero' => $card()->where('is_hero', true)->latest('updated_at')->limit(5)->get(),
                'categories' => Category::active()->where('show_on_home', true)->withCount(['products' => fn ($q) => $q->visible()])->get(),
                'deals' => $card()->onSale()->orderByRaw('(compare_price - price) * 1.0 / compare_price DESC')->limit(12)->get(),
                'featured' => $card()->where('is_featured', true)->latest('updated_at')->limit(8)->get(),
                'newest' => $card()->latest()->limit(10)->get(),
                'best' => $best,
                'bestCats' => $best->pluck('category.name')->filter()->unique()->values(),
                // Filtered in PHP, not with a JSON query — older SQLite builds (e.g. on Vercel) have no JSON functions.
                'finder' => (function () use ($card) {
                    $tagged = $card()->addSelect('use_tags')->whereNotNull('use_tags')->orderByDesc('sold_count')->get();

                    return collect(Product::USES)->map(fn ($label, $use) => $tagged
                        ->filter(fn ($p) => in_array($use, $p->use_tags ?? [], true))->take(3)->values());
                })(),
                'brands' => Brand::active()->get(['id', 'name', 'slug']),
                'reviews' => Testimonial::where('is_active', true)->orderBy('sort_order')->limit(6)->get(),
            ];
        });

        return view('store.home', $data);
    }

    public function shop(Request $request, ?Category $category = null, ?Brand $brand = null, bool $deals = false)
    {
        abort_if($category && ! $category->is_active, 404);
        abort_if($brand && ! $brand->is_active, 404);

        $q = trim((string) $request->query('q', ''));
        $filters = $request->only(['brand', 'category', 'condition', 'min', 'max', 'sort', 'stock']);

        $query = Product::visible()->select(self::CARD_COLUMNS)->with('brand:id,name')
            ->when($category, fn ($qq) => $qq->where('category_id', $category->id))
            ->when($brand, fn ($qq) => $qq->where('brand_id', $brand->id))
            ->when($deals, fn ($qq) => $qq->onSale())
            ->when($q !== '', function ($qq) use ($q) {
                foreach (preg_split('/\s+/', $q) as $word) {
                    $qq->where(fn ($w) => $w->where('name', 'like', "%{$word}%")
                        ->orWhere('sku', 'like', "%{$word}%")
                        ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$word}%"))
                        ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$word}%")));
                }
            })
            ->when(! $category && ! empty($filters['category']), fn ($qq) => $qq->whereHas('category', fn ($c) => $c->whereIn('slug', (array) $filters['category'])))
            ->when(! $brand && ! empty($filters['brand']), fn ($qq) => $qq->whereHas('brand', fn ($b) => $b->whereIn('slug', (array) $filters['brand'])))
            ->when(! empty($filters['condition']), fn ($qq) => $qq->whereIn('condition', (array) $filters['condition']))
            ->when(is_numeric($filters['min'] ?? null), fn ($qq) => $qq->where('price', '>=', (int) $filters['min']))
            ->when(is_numeric($filters['max'] ?? null), fn ($qq) => $qq->where('price', '<=', (int) $filters['max']))
            ->when(($filters['stock'] ?? null) === '1', fn ($qq) => $qq->where('stock', '>', 0));

        match ($filters['sort'] ?? 'popular') {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'newest' => $query->latest(),
            'discount' => $query->orderByRaw('CASE WHEN compare_price > price THEN (compare_price - price) * 1.0 / compare_price ELSE 0 END DESC'),
            default => $query->orderByRaw('CASE WHEN stock > 0 THEN 0 ELSE 1 END')->orderByDesc('sold_count'),
        };

        $products = $query->paginate(24)->withQueryString();

        $facets = Catalog::remember('facets', fn () => [
            'categories' => Category::active()->get(['id', 'name', 'slug']),
            'brands' => Brand::active()->whereHas('products', fn ($p) => $p->visible())->get(['id', 'name', 'slug']),
        ]);

        $title = match (true) {
            (bool) $category => $category->name,
            (bool) $brand => $brand->name,
            $deals => 'Deals',
            $q !== '' => "Results for “{$q}”",
            default => 'All products',
        };

        return view('store.shop', compact('products', 'facets', 'filters', 'category', 'brand', 'deals', 'q', 'title'));
    }

    public function category(Request $request, Category $category)
    {
        return $this->shop($request, $category);
    }

    public function brand(Request $request, Brand $brand)
    {
        return $this->shop($request, null, $brand);
    }

    /** Saved items. The list lives in the shopper's browser (localStorage) and arrives as ?ids=3,7,12. */
    public function wishlist(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->unique()->take(60)->values();

        $products = $ids->isEmpty() ? collect() : Product::visible()->select(self::CARD_COLUMNS)->with('brand:id,name')
            ->whereIn('id', $ids)->get()->sortBy(fn ($p) => $ids->search($p->id))->values();

        return response()->view('store.wishlist', compact('products'))->header('X-Robots-Tag', 'noindex');
    }

    public function deals(Request $request)
    {
        return $this->shop($request, null, null, true);
    }

    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);
        $product->load('brand', 'category');

        $related = Catalog::remember("related:{$product->id}", fn () => Product::visible()->select(self::CARD_COLUMNS)->with('brand:id,name')
            ->where('category_id', $product->category_id)->whereKeyNot($product->id)
            ->orderByDesc('sold_count')->limit(8)->get());

        return view('store.product', compact('product', 'related'));
    }

    public function suggest(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $items = Product::visible()->select(['id', 'name', 'slug', 'price', 'images', 'art'])
            ->where('name', 'like', '%'.$q.'%')
            ->orderByDesc('sold_count')->limit(6)->get()
            ->map(fn (Product $p) => [
                'name' => $p->name,
                'url' => route('product', $p),
                'price' => 'Rs '.number_format($p->price),
                'img' => Product::imageUrl($p->mainImage(), true),
            ]);

        return response()->json($items)->header('Cache-Control', 'public, max-age=60');
    }

    public function page(Page $page)
    {
        abort_unless($page->is_active, 404);

        return view('store.page', compact('page'));
    }

    public function sitemap()
    {
        $xml = Catalog::remember('sitemap', function () {
            // [url, last modified] — lastmod helps Google recrawl changed products sooner.
            $urls = collect([[route('home'), null], [route('visit'), null], [route('shop'), null], [route('deals'), null]])
                ->merge(Category::active()->get()->map(fn ($c) => [route('category', $c), $c->updated_at]))
                ->merge(Brand::active()->get()->map(fn ($b) => [route('brand', $b), $b->updated_at]))
                ->merge(Product::visible()->get(['slug', 'updated_at'])->map(fn ($p) => [route('product', $p), $p->updated_at]))
                ->merge(Page::where('is_active', true)->get(['slug', 'updated_at'])->map(fn ($p) => [route('page', $p), $p->updated_at]));

            return '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
                .$urls->map(fn ($u) => '<url><loc>'.e($u[0]).'</loc>'.($u[1] ? '<lastmod>'.$u[1]->toAtomString().'</lastmod>' : '').'</url>')->implode('')
                .'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
