{{-- Header "Shop" mega menu. Desktop: dropdown under the header. Phones: sheet opened from the bottom bar. --}}
@php use App\Support\Art; @endphp
<div class="mega" id="megaMenu" hidden>
    <div class="container mega__inner">
        <div class="mega__head">
            <strong>Shop</strong>
            <button type="button" class="icon-btn" data-mega-close aria-label="Close menu"><svg class="ic"><use href="#i-close"/></svg></button>
        </div>

        <div class="mega__side">
            <div class="mega__tabs" role="tablist" aria-label="Shop sections">
                @foreach ($megaMenu as $i => $g)
                <button type="button" class="mega__tab" role="tab" id="megaTab-{{ $g['key'] }}" aria-controls="megaPane-{{ $g['key'] }}" aria-selected="{{ $i ? 'false' : 'true' }}" data-mega-tab="{{ $g['key'] }}">
                    {{ $g['title'] }} <svg class="ic"><use href="#i-right"/></svg>
                </button>
                @endforeach
            </div>

            <a class="mega__promo" href="{{ $wa }}?text={{ rawurlencode('Hi, I want to trade in my laptop.') }}" target="_blank" rel="noopener">
                <span class="mega__promo-eyebrow">Trade-in</span>
                <span class="mega__promo-title">Upgrade your old laptop</span>
                <span class="mega__promo-badge"><svg class="ic"><use href="#i-swap"/></svg></span>
            </a>
        </div>

        <div class="mega__panes">
            @foreach ($megaMenu as $i => $g)
            <section class="mega__pane" role="tabpanel" id="megaPane-{{ $g['key'] }}" aria-labelledby="megaTab-{{ $g['key'] }}" data-mega-pane="{{ $g['key'] }}" @if($i) data-inactive @endif>
                <div class="mega__pane-head">
                    <h2>{{ $g['title'] }}</h2>
                    <a href="{{ $g['all']['url'] }}" class="link-arrow">{{ $g['all']['label'] }} <svg class="ic"><use href="#i-arrow"/></svg></a>
                </div>
                <ul class="mega__grid">
                    @foreach ($g['items'] as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="mega__item">
                            <span class="mega__thumb" aria-hidden="true">
                                @if (! empty($item['image']))
                                    <img src="{{ $item['image'] }}" alt="" loading="lazy">
                                @elseif (! empty($item['icon']))
                                    <svg class="mega__icon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        @switch($item['icon'])
                                            @case('all'){{-- two laptops stacked --}}
                                                <rect x="13" y="8" width="24" height="16" rx="2" opacity=".45"/>
                                                <rect x="8" y="16" width="26" height="17" rx="2" fill="var(--red)" stroke="var(--fg-strong)"/>
                                                <path d="M4 37h34" stroke="var(--fg-strong)"/>
                                                <path d="M40 24v13" opacity=".45"/>
                                                @break
                                            @case('new'){{-- laptop with sparkle --}}
                                                <rect x="6" y="14" width="28" height="18" rx="2" stroke="var(--fg-strong)"/>
                                                <path d="M2 37h36" stroke="var(--fg-strong)"/>
                                                <path d="M39 5l1.8 4.2L45 11l-4.2 1.8L39 17l-1.8-4.2L33 11l4.2-1.8z" fill="var(--red)" stroke="var(--red)" stroke-width="1.2"/>
                                                @break
                                            @case('open_box'){{-- open box --}}
                                                <path d="M8 20l16-7 16 7v16l-16 7-16-7z" stroke="var(--fg-strong)"/>
                                                <path d="M8 20l16 7 16-7M24 27v16" stroke="var(--fg-strong)"/>
                                                <path d="M8 20l-4-7 16-6 4 6M40 20l4-7-16-6-4 6" stroke="var(--red)"/>
                                                @break
                                            @case('used'){{-- laptop with circular arrows --}}
                                                <rect x="4" y="12" width="26" height="17" rx="2" stroke="var(--fg-strong)"/>
                                                <path d="M1 34h32" stroke="var(--fg-strong)"/>
                                                <path d="M44 22a8 8 0 0 1-14.5 4.6M30 20a8 8 0 0 1 14.5-4.6" stroke="var(--red)"/>
                                                <path d="M45 11v5h-5M29 31v-5h5" stroke="var(--red)"/>
                                                @break
                                            @default
                                                <rect x="8" y="12" width="32" height="20" rx="2" stroke="var(--fg-strong)"/>
                                                <path d="M4 37h40" stroke="var(--fg-strong)"/>
                                        @endswitch
                                    </svg>
                                @elseif (! empty($item['initial']))
                                    <span class="mega__initial">{{ $item['initial'] }}</span>
                                @else
                                    {!! Art::svg($item['art'] ?? 'laptop', 'mega__art') !!}
                                @endif
                            </span>
                            <span class="mega__label">{{ $item['label'] }}<small>{{ $item['count'] }} {{ \Illuminate\Support\Str::plural('item', $item['count']) }}</small></span>
                        </a>
                    </li>
                    @endforeach
                </ul>
            </section>
            @endforeach
        </div>

        <div class="mega__foot">
            <p>Not sure which part fits your laptop? Send us its model number and we'll check. Open {{ $settings['hours'] }}.</p>
            <a href="{{ $wa }}" target="_blank" rel="noopener" class="link-arrow">Ask on WhatsApp <svg class="ic"><use href="#i-arrow"/></svg></a>
        </div>
    </div>
</div>
<div class="mega-scrim" id="megaScrim" hidden data-mega-close></div>
