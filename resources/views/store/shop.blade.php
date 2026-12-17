@extends('layouts.store')

@section('title', ($category || $brand ? $title.' in Karachi – Prices in Pakistan' : $title).' | '.$settings['store_name'])
@if (request()->getQueryString()) {{-- filtered / searched / paged lists: keep out of Google, canonical points to the clean page --}}
    @section('robots', 'noindex, follow')
@endif
@section('description', $category?->description ?: 'Shop '.strtolower($title).' at '.$settings['store_name'].' — official warranty, cash on delivery all over Pakistan.')

@section('content')
@php
    $active = fn ($key, $val) => in_array($val, (array) ($filters[$key] ?? []), true);
    $without = function ($key, $val = null) {
        $q = request()->query();
        if ($val === null) { unset($q[$key]); }
        else { $q[$key] = array_values(array_diff((array) ($q[$key] ?? []), [$val])); if (! $q[$key]) unset($q[$key]); }
        unset($q['page']);
        return url()->current().($q ? '?'.http_build_query($q) : '');
    };
    $chips = [];
    foreach ((array) ($filters['brand'] ?? []) as $v) { $b = $facets['brands']->firstWhere('slug', $v); if ($b) $chips[] = [$b->name, $without('brand', $v)]; }
    foreach ((array) ($filters['category'] ?? []) as $v) { $c = $facets['categories']->firstWhere('slug', $v); if ($c) $chips[] = [$c->name, $without('category', $v)]; }
    foreach ((array) ($filters['condition'] ?? []) as $v) { $chips[] = [\App\Models\Product::CONDITIONS[$v] ?? $v, $without('condition', $v)]; }
    if (is_numeric($filters['min'] ?? null)) $chips[] = ['From Rs '.number_format((int) $filters['min']), $without('min')];
    if (is_numeric($filters['max'] ?? null)) $chips[] = ['Up to Rs '.number_format((int) $filters['max']), $without('max')];
    if (($filters['stock'] ?? null) === '1') $chips[] = ['In stock only', $without('stock')];
@endphp

<div class="container page-top">
    <nav class="crumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
        @if ($category || $brand || $deals || $q !== '')<a href="{{ route('shop') }}">Shop</a><span aria-hidden="true">/</span>@endif
        <span>{{ $title }}</span>
    </nav>
    <h1 class="page-title">{{ $title }}</h1>
</div>

<div class="container shop">
    <div class="scrim" data-filters-close></div>
    <form class="filters" id="filters" action="{{ url()->current() }}" method="get" aria-label="Filters">
        @if ($q !== '')<input type="hidden" name="q" value="{{ $q }}">@endif
        @if (! empty($filters['sort']))<input type="hidden" name="sort" value="{{ $filters['sort'] }}">@endif

        <div class="filters__head">
            <h2>Filters</h2>
            <button class="icon-btn" type="button" data-filters-close aria-label="Close filters"><svg class="ic"><use href="#i-close"/></svg></button>
        </div>

        @unless ($category)
        <fieldset>
            <legend>Category</legend>
            @foreach ($facets['categories'] as $c)
                <label class="check"><input type="checkbox" name="category[]" value="{{ $c->slug }}" @checked($active('category', $c->slug))> {{ $c->name }}</label>
            @endforeach
        </fieldset>
        @else
        <fieldset>
            <legend>Categories</legend>
            @foreach ($facets['categories'] as $c)
                <a href="{{ route('category', $c) }}" @class(['check', 'on' => $c->id === $category->id])>{{ $c->name }}</a>
            @endforeach
        </fieldset>
        @endunless

        @unless ($brand)
        <fieldset>
            <legend>Brand</legend>
            @foreach ($facets['brands'] as $b)
                <label class="check"><input type="checkbox" name="brand[]" value="{{ $b->slug }}" @checked($active('brand', $b->slug))> {{ $b->name }}</label>
            @endforeach
        </fieldset>
        @endunless

        <fieldset>
            <legend>Condition</legend>
            @foreach (\App\Models\Product::CONDITIONS as $val => $label)
                <label class="check"><input type="checkbox" name="condition[]" value="{{ $val }}" @checked($active('condition', $val))> {{ $label }}</label>
            @endforeach
        </fieldset>

        <fieldset>
            <legend>Price (Rs)</legend>
            <div class="range">
                <label class="sr-only" for="fmin">Minimum price</label>
                <input id="fmin" type="number" inputmode="numeric" name="min" min="0" placeholder="Min" value="{{ $filters['min'] ?? '' }}">
                <label class="sr-only" for="fmax">Maximum price</label>
                <input id="fmax" type="number" inputmode="numeric" name="max" min="0" placeholder="Max" value="{{ $filters['max'] ?? '' }}">
            </div>
        </fieldset>

        <fieldset>
            <legend>Availability</legend>
            <label class="check"><input type="checkbox" name="stock" value="1" @checked(($filters['stock'] ?? null) === '1')> In stock only</label>
        </fieldset>

        <div class="filters__actions">
            <a href="{{ url()->current() }}{{ $q !== '' ? '?q='.urlencode($q) : '' }}" class="btn btn--ghost btn--sm">Clear</a>
            <button class="btn btn--primary btn--sm" type="submit">Show results</button>
        </div>
    </form>

    <div>
        <div class="toolbar">
            <span class="toolbar__count">{{ number_format($products->total()) }} {{ Str::plural('product', $products->total()) }}</span>
            <button class="filter-btn" type="button" data-filters-open aria-controls="filters"><svg class="ic"><use href="#i-filter"/></svg> Filters @if(count($chips))({{ count($chips) }})@endif</button>
            <form method="get" action="{{ url()->current() }}" data-autosubmit>
                @foreach (request()->except(['sort', 'page']) as $k => $v)
                    @foreach ((array) $v as $vv)<input type="hidden" name="{{ is_array($v) ? $k.'[]' : $k }}" value="{{ $vv }}">@endforeach
                @endforeach
                <label class="sr-only" for="sort">Sort by</label>
                <select class="select" id="sort" name="sort">
                    @foreach (['popular' => 'Most popular', 'newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'discount' => 'Biggest discount'] as $val => $label)
                        <option value="{{ $val }}" @selected(($filters['sort'] ?? 'popular') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if ($chips)
        <div class="chips-active">
            @foreach ($chips as [$label, $href])
                <a href="{{ $href }}" aria-label="Remove filter {{ $label }}">{{ $label }} <svg class="ic"><use href="#i-close"/></svg></a>
            @endforeach
        </div>
        @endif

        @if ($products->isEmpty())
            <div class="empty-state">
                {!! \App\Support\Art::svg('laptop') !!}
                <h2>Nothing matches yet</h2>
                <p>Try removing a filter, or ask us — we can usually source it within a few days.</p>
                <a href="https://wa.me/{{ preg_replace('/\D/', '', $settings['whatsapp']) }}?text={{ rawurlencode('Hi, do you have: '.($q ?: $title)) }}" class="btn btn--wa" target="_blank" rel="noopener"><svg class="ic"><use href="#i-chat"/></svg> Ask on WhatsApp</a>
            </div>
        @else
            <div class="grid">
                @foreach ($products as $p) @include('store.partials.card', ['p' => $p]) @endforeach
            </div>

            @if ($products->hasPages())
            <nav class="pager" aria-label="Pages">
                @if ($products->onFirstPage())<span class="off" aria-hidden="true"><svg class="ic"><use href="#i-left"/></svg></span>@else<a href="{{ $products->previousPageUrl() }}" aria-label="Previous page"><svg class="ic"><use href="#i-left"/></svg></a>@endif
                @foreach ($products->getUrlRange(max(1, $products->currentPage() - 2), min($products->lastPage(), $products->currentPage() + 2)) as $n => $url)
                    @if ($n === $products->currentPage())<span class="on" aria-current="page">{{ $n }}</span>@else<a href="{{ $url }}">{{ $n }}</a>@endif
                @endforeach
                @if ($products->hasMorePages())<a href="{{ $products->nextPageUrl() }}" aria-label="Next page"><svg class="ic"><use href="#i-right"/></svg></a>@else<span class="off" aria-hidden="true"><svg class="ic"><use href="#i-right"/></svg></span>@endif
            </nav>
            @endif
        @endif
    </div>
</div>
@endsection
