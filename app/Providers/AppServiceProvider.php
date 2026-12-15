<?php

namespace App\Providers;

use App\Models\Page;
use App\Support\Cart;
use App\Support\Catalog;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Catch N+1 queries during development only.
        Model::preventLazyLoading(! $this->app->isProduction());

        // On shared hosting the app is served through the root .htaccess → public/ rewrite.
        // Pin generated links to APP_URL so they never pick up a "/public" prefix.
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'http')) {
            \Illuminate\Support\Facades\URL::forceRootUrl(config('app.url'));
            if (str_starts_with(config('app.url'), 'https://')) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        }

        // Shared storefront data, computed once per request and reused by every view/partial.
        View::composer(['layouts.store', 'store.*', 'errors.*'], function ($view) {
            static $shared = null;
            $shared ??= [
                'settings' => Settings::all(),
                'cartCount' => Cart::count(),
                'footerPages' => Catalog::remember('footer_pages', fn () => Page::where('is_active', true)->where('show_in_footer', true)->orderBy('id')->get(['title', 'slug'])),
                'navCategories' => Catalog::remember('nav_categories', fn () => \App\Models\Category::active()->get(['name', 'slug', 'art'])),
                'megaMenu' => Catalog::remember('mega_menu', fn () => \App\Support\MegaMenu::data()),
            ];
            $view->with($shared);
        });
    }
}
