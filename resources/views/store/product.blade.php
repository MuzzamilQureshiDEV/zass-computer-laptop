@extends('layouts.store')

@php
    use App\Models\Product;
    use App\Support\Art;
    $off = $product->discount();
    $images = $product->images ?: [];
    $wa = 'https://wa.me/'.preg_replace('/\D/', '', $settings['whatsapp']).'?text='.rawurlencode('Hi, I\'m interested in: '.$product->name.' (Rs '.number_format($product->price).') '.route('product', $product));
@endphp

@section('title', $product->meta_title ?: $product->name.' Price in Pakistan | '.$settings['store_name'])
@section('og_type', 'product')
@section('description', $product->meta_description ?: ($product->short_description ?: $product->name.' — Rs '.number_format($product->price).'. Official warranty, cash on delivery all over Pakistan.'))
@if ($images) @section('og_image', Product::imageUrl($images[0])) @endif

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product->name,
    'image' => array_map(fn ($i) => Product::imageUrl($i), $images),
    'description' => strip_tags($product->short_description ?: $product->description ?: $product->name),
    'sku' => $product->sku ?: (string) $product->id,
    'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'PKR',
        'price' => $product->price,
        'availability' => $product->inStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'itemCondition' => $product->condition === 'new' ? 'https://schema.org/NewCondition' : ($product->condition === 'used' ? 'https://schema.org/UsedCondition' : 'https://schema.org/RefurbishedCondition'),
        'url' => route('product', $product),
        'seller' => ['@type' => 'Organization', 'name' => $settings['store_name'], 'url' => url('/')],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('content')
<div class="container page-top">
    <nav class="crumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
        <a href="{{ route('category', $product->category) }}">{{ $product->category->name }}</a><span aria-hidden="true">/</span>
        <span>{{ Str::limit($product->shortName(), 40) }}</span>
    </nav>
</div>

<div class="container pdp">
    <div class="gallery">
        <div class="gallery__main" id="gallery" tabindex="0" aria-label="Product photos">
            @forelse ($images as $i => $img)
                <div class="gallery__slide"><img src="{{ Product::imageUrl($img) }}" alt="{{ $product->name }} — photo {{ $i + 1 }}" width="1200" height="1080" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async"></div>
            @empty
                <div class="gallery__slide">{!! Art::svg($product->art) !!}</div>
            @endforelse
        </div>
        @if (count($images) > 1)
            <span class="gallery__count" id="galleryCount">1 / {{ count($images) }}</span>
            <div class="gallery__thumbs" id="thumbs">
                @foreach ($images as $i => $img)
                    <button type="button" @class(['on' => $i === 0]) aria-label="Show photo {{ $i + 1 }}"><img src="{{ Product::imageUrl($img, true) }}" alt="" loading="lazy" width="64" height="64"></button>
                @endforeach
            </div>
        @endif
    </div>

    <div>
        @if ($product->brand)<a class="pdp__brand" href="{{ route('brand', $product->brand) }}">{{ $product->brand->name }}</a>@endif
        <h1>{{ $product->name }}</h1>

        <div class="pdp__badges">
            @if ($product->inStock())
                <span class="tagpill tagpill--ok"><i class="dot"></i> {{ $product->stock <= 3 ? 'Only '.$product->stock.' left' : 'In stock' }}</span>
            @else
                <span class="tagpill tagpill--warn">Out of stock</span>
            @endif
            <span class="tagpill">{{ $product->conditionLabel() }}</span>
            @if ($product->warranty)<span class="tagpill"><svg class="ic"><use href="#i-shield"/></svg> {{ $product->warranty }}</span>@endif
        </div>

        <div class="pdp__price">
            <span @class(['now', 'sale' => $off])>Rs {{ number_format($product->price) }}</span>
            @if ($off)
                <span class="was">Rs {{ number_format($product->compare_price) }}</span>
                <span class="save">Save Rs {{ number_format($product->compare_price - $product->price) }}</span>
            @endif
        </div>

        @if ($product->short_description)<p class="pdp__short">{{ $product->short_description }}</p>@endif

        <button type="button" class="save-btn" data-wish="{{ $product->id }}" aria-pressed="false"><svg class="ic"><use href="#i-heart"/></svg> <span data-wish-label>Save for later</span></button>

        @if ($product->inStock())
        <form class="buy" action="{{ route('cart.add') }}" method="post" data-add-form id="buyForm">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <div class="qty" data-qty>
                <button type="button" data-step="-1" aria-label="Decrease quantity"><svg class="ic"><use href="#i-minus"/></svg></button>
                <label class="sr-only" for="qty">Quantity</label>
                <input id="qty" type="number" name="qty" value="1" min="1" max="{{ min(20, $product->stock) }}" inputmode="numeric">
                <button type="button" data-step="1" aria-label="Increase quantity"><svg class="ic"><use href="#i-plus"/></svg></button>
            </div>
            <button class="btn btn--primary" type="submit"><svg class="ic"><use href="#i-cart"/></svg> Add to cart</button>
            <button class="btn btn--ghost buy__wide" type="submit" name="buy_now" value="1" data-no-ajax>Buy now — Cash on delivery</button>
        </form>
        @endif
        <a href="{{ $wa }}" class="btn btn--wa" style="width:100%" target="_blank" rel="noopener"><svg class="ic"><use href="#i-chat"/></svg> {{ $product->inStock() ? 'Ask about this on WhatsApp' : 'Ask when it is back in stock' }}</a>

        <div class="pdp__assure">
            <div><svg class="ic"><use href="#i-truck"/></svg> Delivery all over Pakistan · Cash on delivery</div>
            <div><svg class="ic"><use href="#i-tool"/></svg> Tested by our technicians before dispatch</div>
            <div><svg class="ic"><use href="#i-pin"/></svg> See it in store: {{ $settings['address'] }}</div>
        </div>
    </div>
</div>

<div class="container">
    @if (! empty(array_filter($product->specs ?? [])))
    <section class="pdp-section">
        <h2>Specifications</h2>
        <table class="specs">
            @foreach (array_filter($product->specs) as $k => $v)
                <tr><th scope="row">{{ $k }}</th><td>{{ $v }}</td></tr>
            @endforeach
        </table>
    </section>
    @endif

    @if ($product->description)
    <section class="pdp-section">
        <h2>Details</h2>
        <div class="prose">{!! str($product->description)->sanitizeHtml() !!}</div>
    </section>
    @endif

    @if ($related->isNotEmpty())
    <section class="pdp-section">
        <div class="section__head" style="margin-bottom:16px"><h2 style="font-size:26px">You may also like</h2></div>
        <div class="row-wrap">
            <div class="row-scroll" id="relRow">
                @foreach ($related as $p) @include('store.partials.card', ['p' => $p]) @endforeach
            </div>
        </div>
    </section>
    @endif
</div>

@if ($product->inStock())
<div class="sticky-buy" id="stickyBuy" aria-hidden="true">
    <span @class(['price', 'price--sale' => $off])>Rs {{ number_format($product->price) }}</span>
    <button class="btn btn--primary" type="submit" form="buyForm" tabindex="-1"><svg class="ic"><use href="#i-cart"/></svg> Add to cart</button>
</div>
@endif
@endsection
