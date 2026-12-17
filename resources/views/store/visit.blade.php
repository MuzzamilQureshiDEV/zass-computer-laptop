@extends('layouts.store')

@php
    use Illuminate\Support\Carbon;

    $waNumber = preg_replace('/\D/', '', $settings['whatsapp']);
    $wa = 'https://wa.me/'.$waNumber;
    // 923490950536 → +92 349 0950536
    $waShown = preg_match('/^92(\d{3})(\d+)$/', $waNumber, $m) ? "+92 {$m[1]} {$m[2]}" : '+'.$waNumber;
    $tel = 'tel:'.preg_replace('/[^\d+]/', '', $settings['phone']);
    [$lat, $lng] = array_map('floatval', array_pad(explode(',', (string) ($settings['map_pin'] ?? '')), 2, 0));
    $hasPin = $lat != 0 && $lng != 0;
    $directions = ($settings['map_url'] ?? null)
        ?: ($hasPin ? "https://www.google.com/maps/dir/?api=1&destination={$lat},{$lng}"
                    : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($settings['address']));

    $fmt = fn ($t) => rescue(fn () => Carbon::createFromFormat('H:i', $t)->format('g:i A'), $t, false);
    $opens = ($settings['opens'] ?? null) ?: '11:00';
    $closes = ($settings['closes'] ?? null) ?: '21:00';
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    $topics = [
        'advice' => ['Laptop advice', 'i-bolt'],
        'upgrade' => ['Upgrade / part fit', 'i-tool'],
        'order' => ['Order help', 'i-box'],
        'tradein' => ['Trade-in quote', 'i-swap'],
        'repair' => ['Battery & screen', 'i-shield'],
        'bulk' => ['Office / bulk order', 'i-grid'],
    ];

    // Shown on the page and sent to Google as FAQ data.
    $faq = [
        ['Where is Zass Computers & Laptops in Karachi?',
         'Our laptop shop is in Techno City Mall, Hasrat Mohani Road, off I.I. Chundrigar Road in Saddar, Karachi. Full address: '.$settings['address'].'.'],
        ['What are your shop timings?',
         'We are open '.$settings['hours'].'. WhatsApp messages sent after hours are answered the next morning.'],
        ['Do you sell new and used laptops?',
         'Yes. We sell new laptops with official warranty and tested used laptops — HP, Dell, Lenovo, Apple MacBooks and gaming laptops — plus RAM, SSDs, batteries, chargers and screens.'],
        ['Can I get my laptop upgraded at the shop?',
         'Yes. Bring your laptop to our Saddar shop and we can fit RAM or an SSD, clone your data and swap batteries or screens, usually while you wait.'],
        ['Do you deliver outside Karachi?',
         'Yes. We deliver all over Pakistan with cash on delivery or bank transfer.'],
    ];
@endphp

@push('head')
@include('store.partials.seo-business', ['faq' => $faq])
@endpush

@section('title', 'Laptop Shop in Karachi – Techno City Mall, Saddar | Zass Computers & Laptops')
@section('description', 'Visit Zass Computers & Laptops, a laptop shop in Techno City Mall, Saddar, Karachi. Try new & used laptops before you buy, get RAM and SSD upgrades while you wait, or WhatsApp us.')

@section('content')
<div class="container visit" data-visit
     data-opens="{{ $opens }}" data-closes="{{ $closes }}" data-closed-on="{{ $settings['closed_on'] ?? '' }}">

    {{-- Page head --}}
    <header class="page-top visit__head">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>Laptop shop in Karachi</span></nav>
        <h1 class="page-title">Our laptop shop in Karachi<span class="dot-red">.</span></h1>
        <p class="visit__lead">Find us in Techno City Mall, Saddar — one counter for laptops, parts and quick upgrades. Drop in, call or send a WhatsApp, whatever suits you.</p>
        <ul class="visit__chips" role="list">
            <li><svg class="ic"><use href="#i-shield"/></svg> Official warranty</li>
            <li><svg class="ic"><use href="#i-truck"/></svg> Delivery all over Pakistan</li>
            <li><svg class="ic"><use href="#i-tool"/></svg> Tested before you take it</li>
        </ul>
    </header>

    {{-- Hero + contact channels --}}
    <section class="visit-hero" aria-labelledby="visitHeroTitle">
        <div class="visit-hero__copy">
            <span class="visit-tag visit-tag--dark"><svg class="ic"><use href="#i-chat"/></svg> Real people, real answers</span>
            <h2 id="visitHeroTitle">Try it in hand.<br><span>Or just text us.</span></h2>
            <p>Not sure which laptop fits your budget, or whether that SSD suits your model? Bring it in, or send the model number — our technicians will tell you straight.</p>
            <span class="visit-status" data-visit-status>
                <i class="visit-status__dot"></i> <span data-visit-status-text>{{ $settings['hours'] }}</span>
            </span>
        </div>

        <ul class="visit-channels" role="list">
            <li>
                <a class="channel channel--wa" href="{{ $wa }}" target="_blank" rel="noopener">
                    <span class="channel__ic"><svg class="ic"><use href="#i-chat"/></svg></span>
                    <span><small>WhatsApp · fastest</small><strong>{{ $waShown }}</strong></span>
                    <svg class="ic channel__go"><use href="#i-arrow"/></svg>
                </a>
            </li>
            <li>
                <a class="channel" href="{{ $tel }}">
                    <span class="channel__ic"><svg class="ic"><use href="#i-phone"/></svg></span>
                    <span><small>Call the store</small><strong>{{ $settings['phone'] }}</strong></span>
                    <svg class="ic channel__go"><use href="#i-arrow"/></svg>
                </a>
            </li>
            @if ($settings['email'])
            <li>
                <a class="channel" href="mailto:{{ $settings['email'] }}">
                    <span class="channel__ic"><svg class="ic"><use href="#i-box"/></svg></span>
                    <span><small>Email us</small><strong>{{ $settings['email'] }}</strong></span>
                    <svg class="ic channel__go"><use href="#i-arrow"/></svg>
                </a>
            </li>
            @endif
            <li>
                <a class="channel" href="{{ $directions }}" target="_blank" rel="noopener">
                    <span class="channel__ic"><svg class="ic"><use href="#i-pin"/></svg></span>
                    <span><small>Find us</small><strong>Get directions</strong></span>
                    <svg class="ic channel__go"><use href="#i-arrow"/></svg>
                </a>
            </li>
        </ul>
    </section>

    {{-- The shop --}}
    <section class="visit-sec" aria-labelledby="shopTitle">
        <span class="visit-tag"><svg class="ic"><use href="#i-pin"/></svg> The showroom</span>
        <h2 id="shopTitle" class="visit-sec__title">Come see it running.</h2>
        <p class="visit-sec__sub">Every laptop on the shelf is switched on and ready to try. Bring yours too — we'll check what it can take.</p>

        @if ($hasPin)
        <div class="store-map" data-store-map data-lat="{{ $lat }}" data-lng="{{ $lng }}" data-name="{{ $settings['store_name'] }}">
            <div class="store-map__canvas" data-map-canvas role="region" aria-label="Map showing {{ $settings['store_name'] }}"></div>

            <div class="route" aria-live="polite">
                <span class="visit-tag visit-tag--dark"><svg class="ic"><use href="#i-pin"/></svg> Live directions</span>
                <h3 class="route__title" data-route-title>Find your way to us</h3>
                <dl class="route__stats">
                    <div><dt>Distance</dt><dd data-route-dist>—</dd></div>
                    <div><dt>Drive time</dt><dd data-route-time>—</dd></div>
                </dl>
                <p class="route__msg" data-route-msg>Share your location to see the route and how long it takes to get here.</p>
                <div class="route__cta">
                    <button class="btn btn--primary" type="button" data-locate><svg class="ic"><use href="#i-pin"/></svg> <span>Use my location</span></button>
                    <a class="btn route__nav" href="{{ $directions }}" target="_blank" rel="noopener" data-nav><svg class="ic"><use href="#i-arrow"/></svg> Start navigation</a>
                </div>
            </div>

            <button class="store-map__recenter" type="button" data-recenter aria-label="Show the store on the map"><svg class="ic"><use href="#i-pin"/></svg></button>
        </div>
        @endif

        <div class="shop-card">
            <div class="shop-card__main">
                <span class="shop-card__label">{{ $settings['store_name'] }}</span>
                <p class="shop-card__addr"><svg class="ic"><use href="#i-pin"/></svg> {{ $settings['address'] }}</p>
                <ul class="shop-card__tags" role="list">
                    <li><svg class="ic"><use href="#i-check"/></svg> Try before you buy</li>
                    <li><svg class="ic"><use href="#i-check"/></svg> RAM & SSD fitted while you wait</li>
                    <li><svg class="ic"><use href="#i-check"/></svg> Battery & screen swaps</li>
                    <li><svg class="ic"><use href="#i-check"/></svg> Trade-in valuations</li>
                </ul>
                <div class="shop-card__cta">
                    <a class="btn btn--primary" href="{{ $directions }}" target="_blank" rel="noopener"><svg class="ic"><use href="#i-pin"/></svg> Get directions</a>
                    <a class="btn btn--ghost" href="{{ $wa }}?text={{ rawurlencode('Hi Zass, is this in stock at the shop today? ') }}" target="_blank" rel="noopener"><svg class="ic"><use href="#i-chat"/></svg> Check stock on WhatsApp</a>
                </div>
            </div>
            <div class="shop-card__hours">
                <span class="shop-card__label"><svg class="ic"><use href="#i-clock"/></svg> Opening hours</span>
                <ul class="hours" role="list">
                    @foreach ($days as $d)
                        <li data-day="{{ $d }}">
                            <span>{{ $d }}</span>
                            @if (($settings['closed_on'] ?? '') === $d)
                                <span class="hours__closed">Closed</span>
                            @else
                                <span>{{ $fmt($opens) }} – {{ $fmt($closes) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="hours__note">WhatsApp messages sent after hours are answered first thing next morning.</p>
            </div>
        </div>

        <div class="visit-why">
            <div><span class="visit-why__ic"><svg class="ic"><use href="#i-bolt"/></svg></span><h3>Upgrades on the spot</h3><p>Pick your RAM or SSD and we'll fit it, test it and clone your data while you wait.</p></div>
            <div><span class="visit-why__ic"><svg class="ic"><use href="#i-swap"/></svg></span><h3>Trade in, trade up</h3><p>Bring your old laptop for an on-the-spot price that goes straight off your new one.</p></div>
            <div><span class="visit-why__ic"><svg class="ic"><use href="#i-shield"/></svg></span><h3>Honest prices</h3><p>Send a model name and we'll confirm the price and what's on the shelf today.</p></div>
        </div>
    </section>

    {{-- Finding us + FAQ (local search: "laptop in Saddar", "laptop in Techno City") --}}
    <section class="visit-sec" aria-labelledby="faqTitle">
        <span class="visit-tag"><svg class="ic"><use href="#i-pin"/></svg> Finding us</span>
        <h2 id="faqTitle" class="visit-sec__title">Laptops in Saddar, at Techno City Mall.</h2>
        <p class="visit-sec__sub">We're on the ground floor of Techno City Mall on Hasrat Mohani Road, just off I.I. Chundrigar Road in Saddar, Karachi. Not sure of the way? Tap “Get directions” above or WhatsApp us.</p>
        <div class="prose visit-faq">
            @foreach ($faq as [$q, $a])
                <details @if($loop->first) open @endif>
                    <summary><strong>{{ $q }}</strong></summary>
                    <p>{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>

    {{-- Message us --}}
    <section class="visit-sec" aria-labelledby="msgTitle">
        <span class="visit-tag"><svg class="ic"><use href="#i-chat"/></svg> Send a message</span>
        <h2 id="msgTitle" class="visit-sec__title">Tell us what you need.</h2>
        <p class="visit-sec__sub">Pick a topic, add a few details and hit send — it lands straight in our WhatsApp and we reply to your number.</p>

        <form class="msg" data-visit-form data-wa="{{ $waNumber }}" method="post" action="{{ route('visit.message') }}">
            @csrf
            <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
            <fieldset class="msg__topics">
                <legend class="sr-only">Topic</legend>
                @foreach ($topics as $key => [$label, $icon])
                    <label class="topic">
                        <input type="radio" name="topic" value="{{ $label }}" @checked($loop->first)>
                        <span><svg class="ic"><use href="#{{ $icon }}"/></svg> {{ $label }}</span>
                    </label>
                @endforeach
            </fieldset>

            <div class="msg__grid">
                <aside class="msg__next">
                    <h3>What happens next</h3>
                    <p>No bots, no ticket numbers. A person at the counter reads every message.</p>
                    <ul role="list">
                        <li><svg class="ic"><use href="#i-check"/></svg> Replies within a few hours, in store hours</li>
                        <li><svg class="ic"><use href="#i-check"/></svg> Orders confirmed by a quick call</li>
                        <li><svg class="ic"><use href="#i-check"/></svg> Advice from technicians, not scripts</li>
                        <li><svg class="ic"><use href="#i-check"/></svg> Cash on delivery all over Pakistan</li>
                    </ul>
                </aside>

                <div class="msg__fields">
                    <div class="field">
                        <label for="vName">Your name <span aria-hidden="true">*</span></label>
                        <input class="input" id="vName" name="name" required autocomplete="name" placeholder="e.g. Ali Raza" value="{{ old('name') }}">
                    </div>
                    <div class="field">
                        <label for="vPhone">Your WhatsApp number <span aria-hidden="true">*</span></label>
                        <input class="input" id="vPhone" name="phone" type="tel" inputmode="tel" required autocomplete="tel" placeholder="e.g. 0300 1234567" value="{{ old('phone') }}">
                    </div>
                    <div class="field field--full">
                        <label for="vLaptop">Laptop model <small>(optional)</small></label>
                        <input class="input" id="vLaptop" name="laptop" placeholder="e.g. HP Victus 15, Lenovo T480">
                    </div>
                    <div class="field field--full">
                        <label for="vMsg">How can we help? <span aria-hidden="true">*</span></label>
                        <textarea class="input" id="vMsg" name="message" rows="4" required placeholder="Budget, what you'll use it for, or the part you need…">{{ old('message') }}</textarea>
                    </div>
                    <p class="msg__error field--full" data-msg-error hidden></p>
                    <button class="btn btn--wa field--full" type="submit" data-msg-send><svg class="ic"><use href="#i-chat"/></svg> <span>Send message</span></button>
                    <p class="msg__fine field--full">Goes straight to the shop’s WhatsApp ({{ $waShown }}). We only use your number to reply.</p>
                </div>

                <div class="msg__done" data-msg-done hidden tabindex="-1">
                    <span class="msg__done-ic"><svg class="ic"><use href="#i-check"/></svg></span>
                    <h3>Message sent<span class="dot-red">.</span></h3>
                    <p>Thanks <b data-done-name></b> — your message is with the shop. We’ll reply on WhatsApp at <b data-done-phone></b>, usually within a few hours in store hours.</p>
                    <button class="btn btn--ghost" type="button" data-msg-again>Send another message</button>
                </div>
            </div>
        </form>
    </section>
</div>
@endsection
