@php use App\Models\Product; use App\Support\Art; @endphp
@if ($lines->isEmpty())
    <div class="empty-state" style="grid-column:1/-1">
        {!! Art::svg('laptop') !!}
        <h2>Your cart is empty</h2>
        <p>Find something you'll love — new arrivals land every week.</p>
        <a href="{{ route('shop') }}" class="btn btn--primary">Start shopping <svg class="ic"><use href="#i-arrow"/></svg></a>
    </div>
@else
    <div>
        @foreach ($lines as $line)
            @php $p = $line->product; @endphp
            <div class="line">
                <a class="line__img" href="{{ route('product', $p) }}">
                    @if ($p->mainImage())<img src="{{ Product::imageUrl($p->mainImage(), true) }}" alt="" loading="lazy">@else{!! Art::svg($p->art) !!}@endif
                </a>
                <div>
                    <a class="line__name" href="{{ route('product', $p) }}">{{ $p->name }}</a>
                    <div class="line__meta">Rs {{ number_format($p->price) }} each · {{ $p->conditionLabel() }}</div>
                    <div class="line__row">
                        <form class="qty" action="{{ route('cart.update', $p->id) }}" method="post" data-cart-qty>
                            @csrf @method('patch')
                            <button type="submit" name="qty" value="{{ $line->qty - 1 }}" aria-label="Decrease quantity"><svg class="ic"><use href="#i-{{ $line->qty > 1 ? 'minus' : 'trash' }}"/></svg></button>
                            <input type="number" value="{{ $line->qty }}" readonly aria-label="Quantity" tabindex="-1">
                            <button type="submit" name="qty" value="{{ $line->qty + 1 }}" aria-label="Increase quantity" @disabled($line->qty >= $p->stock)><svg class="ic"><use href="#i-plus"/></svg></button>
                        </form>
                        <strong class="price">Rs {{ number_format($line->total) }}</strong>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <aside class="summary">
        <h2>Order summary</h2>
        @if ($totals['to_free'] !== null && $totals['to_free'] > 0)
            <div class="freebar">
                Add <strong>Rs {{ number_format($totals['to_free']) }}</strong> more for free delivery
                <div class="freebar__track"><div class="freebar__fill" style="width:{{ min(100, round($totals['subtotal'] / max(1, $totals['free_over']) * 100)) }}%"></div></div>
            </div>
        @endif
        <dl>
            <dt>Subtotal</dt><dd>Rs {{ number_format($totals['subtotal']) }}</dd>
            <dt>Delivery</dt><dd>{{ $totals['delivery'] ? 'Rs '.number_format($totals['delivery']) : 'Free' }}</dd>
            <dt class="grand">Total</dt><dd class="grand">Rs {{ number_format($totals['total']) }}</dd>
        </dl>
        <a href="{{ route('checkout') }}" class="btn btn--primary">Checkout <svg class="ic"><use href="#i-arrow"/></svg></a>
        <p style="font-size:13px;color:var(--muted);text-align:center;margin:12px 0 0">Cash on delivery or bank transfer</p>
    </aside>
@endif
