<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'home'])->name('home');
Route::get('/shop', [StoreController::class, 'shop'])->name('shop');
Route::get('/deals', [StoreController::class, 'deals'])->name('deals');
Route::get('/category/{category:slug}', [StoreController::class, 'category'])->name('category');
Route::get('/brand/{brand:slug}', [StoreController::class, 'brand'])->name('brand');
Route::get('/product/{product:slug}', [StoreController::class, 'product'])->name('product');
Route::view('/laptop-shop-karachi', 'store.visit')->name('visit');
Route::permanentRedirect('/visit-us', '/laptop-shop-karachi');
Route::post('/visit-us/message', [\App\Http\Controllers\InquiryController::class, 'store'])->middleware('throttle:5,1')->name('visit.message');
Route::get('/wishlist', [StoreController::class, 'wishlist'])->name('wishlist');
Route::get('/page/{page:slug}', [StoreController::class, 'page'])->name('page');
Route::get('/search/suggest', [StoreController::class, 'suggest'])->middleware('throttle:60,1')->name('suggest');
Route::get('/sitemap.xml', [StoreController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', fn () => response(implode("\n", [
    'User-agent: *',
    'Disallow: /admin',
    'Disallow: /cart',
    'Disallow: /checkout',
    'Disallow: /order/',
    'Disallow: /track',
    'Disallow: /wishlist',
    'Disallow: /search/',
    '',
    'Sitemap: '.route('sitemap'),
    '',
]), 200, ['Content-Type' => 'text/plain']))->name('robots');

Route::get('/cart', [CartController::class, 'show'])->name('cart');
Route::post('/cart', [CartController::class, 'add'])->middleware('throttle:60,1')->name('cart.add');
Route::patch('/cart/{id}', [CartController::class, 'update'])->whereNumber('id')->name('cart.update');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/order/{order}', [CheckoutController::class, 'thanks'])->middleware('signed')->name('order.thanks');
Route::get('/track', [CheckoutController::class, 'track'])->middleware('throttle:30,1')->name('track');

Route::get('/admin/invoice/{order}', [CheckoutController::class, 'invoice'])->middleware('auth')->name('admin.invoice');

// Uploaded photos when the host has no public/storage link (e.g. Vercel). Normal hosting serves these as static files.
Route::get('/storage/{path}', fn (string $path) => \Illuminate\Support\Facades\Storage::disk('public')->exists($path)
    ? \Illuminate\Support\Facades\Storage::disk('public')->response($path, null, ['Cache-Control' => 'public, max-age=31536000, immutable'])
    : abort(404))->where('path', '.*')->name('storage.file');
