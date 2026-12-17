@extends('layouts.store')
@section('robots', 'noindex, nofollow')

@section('title', 'Order '.$order->number.' | '.$settings['store_name'])

@push('head')<meta name="robots" content="noindex">@endpush

@section('content')
@php
    $waText = "Hi, I just placed order {$order->number} (Rs ".number_format($order->total).') on your website.'.($order->payment_method === 'bank' ? ' Sending the payment screenshot.' : ' Please confirm.');
    $wa = 'https://wa.me/'.preg_replace('/\D/', '', $settings['whatsapp']).'?text='.rawurlencode($waText);
@endphp
<div class="container narrow">
    <div class="success">
        <div class="success__icon"><svg class="ic"><use href="#i-check"/></svg></div>
        <h1>Thank you, {{ Str::before($order->customer_name, ' ') }}!</h1>
        <p>Your order is placed. We'll call or WhatsApp you on <strong>{{ $order->phone }}</strong> to confirm it shortly.</p>
        <span class="order-no">{{ $order->number }}</span>
    </div>

    @if ($order->payment_method === 'bank')
    <section class="panel">
        <h2><svg class="ic"><use href="#i-bank"/></svg> Bank transfer details</h2>
        <p style="margin:0 0 10px;color:var(--muted)">Please transfer <strong style="color:var(--fg-strong)">Rs {{ number_format($order->total) }}</strong> and send the screenshot on WhatsApp with your order number.</p>
        <div class="bank">
            <div><span>Bank</span><b>{{ $settings['bank_name'] }}</b></div>
            <div><span>Account title</span><b>{{ $settings['bank_account_title'] }}</b></div>
            <div><span>Account number</span><b>{{ $settings['bank_account_number'] }}</b></div>
            @if ($settings['bank_iban'])<div><span>IBAN</span><b>{{ $settings['bank_iban'] }}</b></div>@endif
            <div><span>Reference</span><b>{{ $order->number }}</b></div>
        </div>
    </section>
    @endif

    <section class="panel">
        <h2>Order summary</h2>
        <div class="mini-lines">
            @foreach ($order->items as $item)
                <div class="mini-line" style="grid-template-columns:1fr auto">
                    <span>{{ $item->name }} <span style="color:var(--muted)">× {{ $item->quantity }}</span></span>
                    <b>Rs {{ number_format($item->total) }}</b>
                </div>
            @endforeach
        </div>
        <div class="bank">
            <div><span>Delivery</span><b>{{ $order->delivery_fee ? 'Rs '.number_format($order->delivery_fee) : 'Free' }}</b></div>
            <div><span>Total</span><b>Rs {{ number_format($order->total) }}</b></div>
            <div><span>Payment</span><b>{{ $order->paymentLabel() }}</b></div>
            <div><span>Deliver to</span><b style="text-align:right">{{ $order->address }}, {{ $order->city }}</b></div>
        </div>
    </section>

    <div class="hero__cta" style="margin:20px 0 48px">
        <a href="{{ $wa }}" class="btn btn--wa" target="_blank" rel="noopener"><svg class="ic"><use href="#i-chat"/></svg> {{ $order->payment_method === 'bank' ? 'Send payment screenshot' : 'Confirm on WhatsApp' }}</a>
        <a href="{{ route('track', ['number' => $order->number, 'phone' => $order->phone]) }}" class="btn btn--ghost">Track this order</a>
        <a href="{{ route('shop') }}" class="btn btn--ghost">Continue shopping</a>
    </div>
</div>
@endsection
