@extends('layouts.store')
@section('robots', 'noindex, nofollow')

@section('title', 'Checkout | '.$settings['store_name'])

@section('content')
@php use App\Models\Product; use App\Support\Art; @endphp
<div class="container page-top">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('cart') }}">Cart</a><span aria-hidden="true">/</span><span>Checkout</span></nav>
    <h1 class="page-title">Checkout</h1>
</div>

<form class="container cart" action="{{ route('checkout.store') }}" method="post" id="checkoutForm" novalidate>
    @csrf
    <div>
        @error('cart')<div class="alert" role="alert">{{ $message }} <a href="{{ route('cart') }}" style="text-decoration:underline">Edit cart</a></div>@enderror

        <section class="panel">
            <h2><span class="num">1</span> Delivery details</h2>
            <div class="form-grid form-grid--2">
                <div @class(['field', 'has-err' => $errors->has('customer_name')])>
                    <label for="customer_name">Full name</label>
                    <input class="input" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" autocomplete="name" required>
                    @error('customer_name')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div @class(['field', 'has-err' => $errors->has('phone')])>
                    <label for="phone">Mobile number</label>
                    <input class="input" id="phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone') }}" autocomplete="tel" placeholder="0300 1234567" required>
                    @error('phone')<div class="err">{{ $message }}</div>@else<div class="hint">We'll call or WhatsApp to confirm your order.</div>@enderror
                </div>
                <div @class(['field', 'has-err' => $errors->has('city')])>
                    <label for="city">City</label>
                    <input class="input" id="city" name="city" value="{{ old('city') }}" autocomplete="address-level2" list="cities" required>
                    <datalist id="cities">@foreach (['Karachi', 'Lahore', 'Islamabad', 'Rawalpindi', 'Faisalabad', 'Multan', 'Peshawar', 'Quetta', 'Hyderabad', 'Sialkot', 'Gujranwala'] as $c)<option value="{{ $c }}">@endforeach</datalist>
                    @error('city')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div @class(['field', 'has-err' => $errors->has('email')])>
                    <label for="email">Email <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
                    <input class="input" id="email" name="email" type="email" inputmode="email" value="{{ old('email') }}" autocomplete="email">
                    @error('email')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div @class(['field', 'full', 'has-err' => $errors->has('address')])>
                    <label for="address">Full address</label>
                    <textarea class="input" id="address" name="address" rows="2" autocomplete="street-address" placeholder="House, street, area" required>{{ old('address') }}</textarea>
                    @error('address')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="field full">
                    <label for="notes">Order note <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
                    <textarea class="input" id="notes" name="notes" rows="2" placeholder="Anything we should know?">{{ old('notes') }}</textarea>
                </div>
            </div>
        </section>

        <section class="panel">
            <h2><span class="num">2</span> Payment</h2>
            <div class="pay" role="radiogroup" aria-label="Payment method">
                <label>
                    <input type="radio" name="payment_method" value="cod" @checked(old('payment_method', 'cod') === 'cod')>
                    <span><strong><svg class="ic" style="vertical-align:-4px"><use href="#i-cash"/></svg> Cash on delivery</strong><small>Pay the rider when your order arrives.</small></span>
                </label>
                <label>
                    <input type="radio" name="payment_method" value="bank" @checked(old('payment_method') === 'bank')>
                    <span><strong><svg class="ic" style="vertical-align:-4px"><use href="#i-bank"/></svg> Bank transfer</strong><small>Transfer to {{ $settings['bank_name'] }}. Account details are shown after you place the order.</small></span>
                </label>
            </div>
            @error('payment_method')<div class="err" style="color:var(--danger);margin-top:8px">{{ $message }}</div>@enderror
        </section>
    </div>

    <aside class="summary">
        <h2>Your order</h2>
        <div class="mini-lines">
            @foreach ($lines as $line)
                <div class="mini-line">
                    <span class="line__img">@if ($line->product->mainImage())<img src="{{ Product::imageUrl($line->product->mainImage(), true) }}" alt="">@else{!! Art::svg($line->product->art) !!}@endif</span>
                    <span>{{ Str::limit($line->product->name, 60) }} <span style="color:var(--muted)">× {{ $line->qty }}</span></span>
                    <b>Rs {{ number_format($line->total) }}</b>
                </div>
            @endforeach
        </div>
        <dl>
            <dt>Subtotal</dt><dd>Rs {{ number_format($totals['subtotal']) }}</dd>
            <dt>Delivery</dt><dd>{{ $totals['delivery'] ? 'Rs '.number_format($totals['delivery']) : 'Free' }}</dd>
            <dt class="grand">Total</dt><dd class="grand">Rs {{ number_format($totals['total']) }}</dd>
        </dl>
        <button class="btn btn--primary" type="submit" data-submit-once>Place order</button>
        <p style="font-size:12.5px;color:var(--muted);text-align:center;margin:12px 0 0">By placing your order you agree to our warranty and returns policies.</p>
    </aside>
</form>
@endsection
