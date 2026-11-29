@php
    /** @var \App\Models\Product $p */
    $off = $p->discount();
    $img = $p->mainImage();
@endphp
<article class="card reveal" @isset($cat) data-cat="{{ $cat }}" @endisset>
    <a class="card__link" href="{{ route('product', $p) }}" aria-label="{{ $p->name }}"></a>
    <div class="card__media">
        @if (! $p->inStock())
            <span class="card__oos">Sold out</span>
        @elseif ($off)
            <span class="card__tag">-{{ $off }}%</span>
        @elseif (! empty($isNew) || $p->isNew())
            <span class="card__tag card__tag--new">New</span>
        @endif
        <button type="button" class="card__wish" data-wish="{{ $p->id }}" aria-pressed="false" aria-label="Save {{ $p->shortName() }}"><svg class="ic"><use href="#i-heart"/></svg></button>
        @if ($img)
            <img src="{{ \App\Models\Product::imageUrl($img, true) }}" alt="{{ $p->name }}" width="480" height="408" loading="lazy" decoding="async">
        @else
            {!! \App\Support\Art::svg($p->art) !!}
        @endif
    </div>
    <div class="card__body">
        <span class="card__brand">{{ $p->brand?->name ?? '' }}@if($p->condition !== 'new') · {{ $p->conditionLabel() }}@endif</span>
        <h3 class="card__title">{{ $p->name }}</h3>
        @if ($p->inStock())
            <span class="card__stock"><i class="dot"></i> In stock</span>
        @else
            <span class="card__stock card__stock--out">Out of stock</span>
        @endif
        <div class="card__foot">
            <div @class(['price', 'price--sale' => $off])>
                @if ($off)<small><span class="sr-only">Was </span>Rs {{ number_format($p->compare_price) }}</small>@endif
                Rs {{ number_format($p->price) }}
            </div>
            <form action="{{ route('cart.add') }}" method="post" data-add-form>
                @csrf
                <input type="hidden" name="product_id" value="{{ $p->id }}">
                <button class="add" type="submit" aria-label="Add {{ $p->shortName() }} to cart" @disabled(! $p->inStock())><svg class="ic"><use href="#i-plus"/></svg></button>
            </form>
        </div>
    </div>
</article>
