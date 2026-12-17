@extends('layouts.store')

@section('title', $settings['store_name'].' – Laptop Shop in Karachi | Techno City, Saddar')
@section('description', 'Zass Computers & Laptops: laptop shop in Techno City Mall, Saddar, Karachi. New & used laptops, MacBooks, gaming laptops, RAM, SSDs and chargers with warranty. Cash on delivery all over Pakistan.')

@push('head')
@include('store.partials.seo-business')
@endpush

@section('content')
@php use App\Support\Art; use App\Models\Product; @endphp

{{-- Hero --}}
<section class="hero">
    <div class="container hero__inner">
        <div class="hero__copy reveal">
            <span class="pill"><svg class="ic"><use href="#i-shield"/></svg> Official warranty on everything new</span>
            <h1>Level up your <span class="grad">setup.</span></h1>
            <p class="hero__sub">Gaming laptops, MacBooks and the parts to keep them running — RAM, SSDs, batteries, chargers and screens. Tested at our shop in Techno City, Saddar, Karachi — delivered anywhere in Pakistan.</p>
            <div class="hero__cta">
                <a href="{{ route('shop') }}" class="btn btn--primary">Shop now <svg class="ic"><use href="#i-arrow"/></svg></a>
                <a href="https://wa.me/{{ preg_replace('/\D/', '', $settings['whatsapp']) }}?text={{ rawurlencode('Hi, I want to trade in my laptop.') }}" target="_blank" rel="noopener" class="btn btn--ghost"><svg class="ic"><use href="#i-swap"/></svg> Trade in your laptop</a>
            </div>
        </div>

        @if ($hero->isNotEmpty())
        <div class="hero__stage reveal" id="heroSlider" aria-roledescription="carousel" aria-label="Featured products">
            <div class="hero__slides" id="heroSlides">
                @foreach ($hero as $i => $p)
                <div @class(['hero__slide', 'active' => $i === 0]) aria-hidden="{{ $i ? 'true' : 'false' }}">
                    <a class="hero__art" href="{{ route('product', $p) }}" tabindex="-1">
                        @if ($p->mainImage())
                            <img class="art" src="{{ Product::imageUrl($p->mainImage()) }}" alt="{{ $p->name }}" width="600" height="480" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                        @else
                            {!! Art::svg($p->art) !!}
                        @endif
                    </a>
                    <div class="hero__card">
                        <span class="meta"><i class="dot"></i>{{ $p->brand?->name }} · in stock</span>
                        <h3><a href="{{ route('product', $p) }}" @if($i) tabindex="-1" @endif>{{ $p->name }}</a></h3>
                        <span class="price">Rs {{ number_format($p->price) }}</span>
                        <form action="{{ route('cart.add') }}" method="post" data-add-form>
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $p->id }}">
                            <button class="add-pill" type="submit" @if($i) tabindex="-1" @endif><svg class="ic"><use href="#i-plus"/></svg> Add to cart</button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
            @if ($hero->count() > 1)
            <div class="hero__controls">
                <button class="icon-btn icon-btn--glass" id="heroPrev" type="button" aria-label="Previous product"><svg class="ic"><use href="#i-left"/></svg></button>
                <div class="hero__dots" id="heroDots">
                    @foreach ($hero as $i => $p)<button type="button" @class(['active' => $i === 0]) aria-label="Show product {{ $i + 1 }}"></button>@endforeach
                </div>
                <button class="icon-btn icon-btn--glass" id="heroNext" type="button" aria-label="Next product"><svg class="ic"><use href="#i-right"/></svg></button>
            </div>
            @endif
        </div>
        @endif
    </div>
</section>

{{-- Perks --}}
<section class="perks" aria-label="Why shop with Zass">
    <div class="container perks__inner">
        <div class="perk"><span class="perk__ic"><svg class="ic"><use href="#i-shield"/></svg></span><div><strong>Official warranty</strong><small>On every new product</small></div></div>
        <div class="perk"><span class="perk__ic"><svg class="ic"><use href="#i-truck"/></svg></span><div><strong>Nationwide delivery</strong><small>Cash on delivery</small></div></div>
        <div class="perk"><span class="perk__ic"><svg class="ic"><use href="#i-tool"/></svg></span><div><strong>Tested in store</strong><small>Before every dispatch</small></div></div>
        <div class="perk"><span class="perk__ic"><svg class="ic"><use href="#i-chat"/></svg></span><div><strong>Real humans</strong><small>WhatsApp, 7 days</small></div></div>
    </div>
</section>

{{-- Categories bento --}}
<section class="section" id="categories">
    <div class="container">
        <div class="section__head">
            <div>
                <span class="eyebrow">Shop by category</span>
                <h2>Start with what you need.</h2>
            </div>
            <a href="{{ route('shop') }}" class="link-arrow">All products <svg class="ic"><use href="#i-arrow"/></svg></a>
        </div>
        <div class="bento">
            @foreach ($categories as $i => $c)
            <a href="{{ route('category', $c) }}" class="cat reveal cat--{{ $c->tile_size }} cat--{{ $c->tile_style }}" style="--d:{{ $i * 0.06 }}s">
                <h3>{{ $c->name }}</h3>
                <span class="count">{{ $c->products_count }} in stock</span>
                @if ($c->description && $c->tile_size === 'hero')<p class="desc">{{ $c->description }}</p>@endif
                @if ($c->image)
                    <img class="art" src="{{ $c->imageUrl() }}" alt="" loading="lazy">
                @else
                    {!! Art::svg($c->art) !!}
                @endif
                <span class="go" aria-hidden="true"><svg class="ic"><use href="#i-arrow"/></svg></span>
            </a>
            @endforeach
        </div>
    </div>
</section>

{{-- Flash deals --}}
@if ($deals->isNotEmpty())
<section class="section section--band" id="deals">
    <div class="container">
        <div class="section__head">
            <div>
                <span class="eyebrow eyebrow--hot"><svg class="ic"><use href="#i-bolt"/></svg> Flash deals</span>
                <h2>Price drops, while stock lasts.</h2>
            </div>
            <div class="countdown" data-countdown="{{ $settings['deals_end_at'] ? \Illuminate\Support\Carbon::parse($settings['deals_end_at'])->toIso8601String() : '' }}" aria-label="Deals end in">
                <span class="countdown__label">Ends in</span>
                <span class="countdown__box" data-cd="h">00</span><b>:</b>
                <span class="countdown__box" data-cd="m">00</span><b>:</b>
                <span class="countdown__box" data-cd="s">00</span>
            </div>
        </div>
        <div class="row-wrap">
            <div class="row-scroll" id="dealsRow">
                @foreach ($deals as $p) @include('store.partials.card', ['p' => $p]) @endforeach
            </div>
            <button class="row-btn row-btn--l icon-btn icon-btn--glass" type="button" data-scroll="dealsRow" data-dir="-1" aria-label="Scroll deals left"><svg class="ic"><use href="#i-left"/></svg></button>
            <button class="row-btn row-btn--r icon-btn icon-btn--glass" type="button" data-scroll="dealsRow" data-dir="1" aria-label="Scroll deals right"><svg class="ic"><use href="#i-right"/></svg></button>
        </div>
        <p style="text-align:center;margin-top:16px"><a href="{{ route('deals') }}" class="link-arrow">See every deal <svg class="ic"><use href="#i-arrow"/></svg></a></p>
    </div>
</section>
@endif

{{-- Laptop finder --}}
<section class="section" id="laptops">
    <div class="container">
        <div class="spotlight reveal">
            <div class="spotlight__copy">
                <span class="pill pill--glass">Laptop specialists</span>
                <h2>Find your perfect laptop in 3 taps.</h2>
                <p>Pick what you'll use it for — we'll show the best matches in stock. New, open box and certified used.</p>
                <div class="finder" role="tablist" aria-label="Laptop use">
                    @foreach (Product::USES as $key => $label)
                        <button type="button" @class(['finder__opt', 'active' => $loop->first]) role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-use="{{ $key }}">{{ $label }}</button>
                    @endforeach
                </div>
                @foreach ($finder as $key => $items)
                <div class="finder__result" data-use-panel="{{ $key }}" @unless($loop->first) hidden @endunless>
                    @forelse ($items as $p)
                        <a href="{{ route('product', $p) }}" class="finder__item">
                            @if ($p->mainImage())<img class="art" src="{{ Product::imageUrl($p->mainImage(), true) }}" alt="" loading="lazy" style="width:54px;height:44px;object-fit:contain">@else{!! Art::svg($p->art) !!}@endif
                            <span>{{ $p->shortName() }}</span><b>Rs {{ number_format($p->price) }}</b>
                        </a>
                    @empty
                        <p style="margin:0;opacity:.8">Ask us on WhatsApp — we'll suggest the best option for your budget.</p>
                    @endforelse
                </div>
                @endforeach
            </div>
            <div class="spotlight__art">{!! Art::svg('laptop') !!}</div>
        </div>
    </div>
</section>

{{-- Staff picks --}}
@if ($featured->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <span class="eyebrow">Staff picks</span>
                <h2>Handpicked by our techs.</h2>
            </div>
            <a href="{{ route('shop') }}" class="link-arrow">Explore all <svg class="ic"><use href="#i-arrow"/></svg></a>
        </div>
        <div class="grid">
            @foreach ($featured as $p) @include('store.partials.card', ['p' => $p]) @endforeach
        </div>
    </div>
</section>
@endif

{{-- Brands --}}
@if ($brands->isNotEmpty())
<section class="section section--tight">
    <div class="container">
        <div class="section__head section__head--center">
            <div>
                <span class="eyebrow">{{ $brands->count() }}+ brands</span>
                <h2>Every brand you trust.</h2>
            </div>
        </div>
    </div>
    <div class="marquee">
        <div class="marquee__track">
            @foreach ($brands as $b)<a href="{{ route('brand', $b) }}" class="brand">{{ $b->name }}</a>@endforeach
            <span aria-hidden="true" style="display:contents">@foreach ($brands as $b)<a href="{{ route('brand', $b) }}" class="brand" tabindex="-1" data-no-prefetch>{{ $b->name }}</a>@endforeach</span>
        </div>
    </div>
</section>
@endif

{{-- New arrivals --}}
<section class="section" id="new">
    <div class="container">
        <div class="section__head">
            <div>
                <span class="eyebrow">New in</span>
                <h2>Just landed.</h2>
            </div>
            <a href="{{ route('shop', ['sort' => 'newest']) }}" class="link-arrow">All new arrivals <svg class="ic"><use href="#i-arrow"/></svg></a>
        </div>
        <div class="row-wrap">
            <div class="row-scroll" id="newRow">
                @foreach ($newest as $p) @include('store.partials.card', ['p' => $p, 'isNew' => true]) @endforeach
            </div>
            <button class="row-btn row-btn--l icon-btn icon-btn--glass" type="button" data-scroll="newRow" data-dir="-1" aria-label="Scroll new arrivals left"><svg class="ic"><use href="#i-left"/></svg></button>
            <button class="row-btn row-btn--r icon-btn icon-btn--glass" type="button" data-scroll="newRow" data-dir="1" aria-label="Scroll new arrivals right"><svg class="ic"><use href="#i-right"/></svg></button>
        </div>
    </div>
</section>

{{-- Best sellers --}}
<section class="section section--band" id="best">
    <div class="container">
        <div class="section__head">
            <div>
                <span class="eyebrow">Best sellers</span>
                <h2>What everyone's buying.</h2>
            </div>
        </div>
        <div class="tabs" id="bestTabs" role="tablist" aria-label="Filter best sellers">
            <button class="tab active" type="button" role="tab" aria-selected="true" data-cat="">All<span>{{ $best->count() }}</span></button>
            @foreach ($bestCats as $c)
                <button class="tab" type="button" role="tab" aria-selected="false" data-cat="{{ $c }}">{{ $c }}<span>{{ $best->where('category.name', $c)->count() }}</span></button>
            @endforeach
        </div>
        <div class="grid" id="bestGrid">
            @foreach ($best as $p) @include('store.partials.card', ['p' => $p, 'cat' => $p->category?->name]) @endforeach
        </div>
    </div>
</section>

{{-- Reviews --}}
@if ($reviews->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <span class="eyebrow">Reviews</span>
                <h2>Don't take our word for it.</h2>
            </div>
        </div>
        <div class="reviews">
            @foreach ($reviews as $r)
            <figure class="review reveal" style="margin:0">
                <div class="stars" aria-label="{{ $r->rating }} out of 5 stars">@for ($i = 0; $i < $r->rating; $i++)<svg class="ic"><use href="#i-star"/></svg>@endfor</div>
                <p>“{{ $r->text }}”</p>
                <footer><span class="av" aria-hidden="true">{{ mb_substr($r->name, 0, 1) }}</span><div><strong>{{ $r->name }}</strong><small>{{ $r->city }} · Verified buyer</small></div></footer>
            </figure>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- About / local SEO: what people search for ("Zass", "laptops in Karachi", "laptop shop Saddar") --}}
<section class="section section--tight">
    <div class="container prose local-about">
        <h2>Zass Computers &amp; Laptops — your laptop shop in Karachi</h2>
        <p><strong>Zass Computers &amp; Laptops</strong> (Zass Computer, Zass Laptops) is a laptop shop in <strong>Techno City Mall, Saddar, Karachi</strong>, off I.I. Chundrigar Road. Walk in to try new and used laptops — HP, Dell, Lenovo, Apple MacBooks and gaming laptops — or get RAM, SSD, battery, charger and screen upgrades fitted while you wait.</p>
        <p>Looking for <a href="{{ route('category', 'laptops') }}">laptops in Karachi</a> at honest prices? Every laptop is tested before it leaves the counter, new stock comes with official warranty, and we deliver with cash on delivery all over Pakistan. <a href="{{ route('visit') }}">Find our shop in Saddar</a> or message us on WhatsApp for today's prices.</p>
    </div>
</section>

{{-- CTA --}}
<section class="section section--tight">
    <div class="container">
        <div class="cta reveal">
            <div>
                <h2>Not sure what to buy?</h2>
                <p>Send your budget and what you'll use it for. We'll reply on WhatsApp with 2–3 honest options.</p>
            </div>
            <div class="cta__actions">
                <a href="https://wa.me/{{ preg_replace('/\D/', '', $settings['whatsapp']) }}?text={{ rawurlencode('Hi Zass, I need help choosing. My budget is: ') }}" target="_blank" rel="noopener" class="btn btn--light"><svg class="ic"><use href="#i-chat"/></svg> Chat on WhatsApp</a>
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $settings['phone']) }}" class="btn btn--outline-light"><svg class="ic"><use href="#i-phone"/></svg> Call the store</a>
            </div>
        </div>
    </div>
</section>
@endsection
