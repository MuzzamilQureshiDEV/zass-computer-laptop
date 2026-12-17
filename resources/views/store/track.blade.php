@extends('layouts.store')
@section('robots', 'noindex, nofollow')

@section('title', 'Track your order | '.$settings['store_name'])

@push('head')<meta name="robots" content="noindex">@endpush

@section('content')
<div class="container narrow" style="padding-bottom:56px">
    <div class="page-top">
        <h1 class="page-title">Track your order</h1>
        <p class="page-sub">Enter your order number and the mobile number you used at checkout.</p>
    </div>

    <form class="panel" action="{{ route('track') }}" method="get">
        <div class="form-grid form-grid--2">
            <div class="field">
                <label for="number">Order number</label>
                <input class="input" id="number" name="number" value="{{ request('number') }}" placeholder="ZS-001001" autocapitalize="characters" required>
            </div>
            <div class="field">
                <label for="tphone">Mobile number</label>
                <input class="input" id="tphone" name="phone" type="tel" inputmode="tel" value="{{ request('phone') }}" placeholder="0300 1234567" required>
            </div>
        </div>
        <button class="btn btn--primary" type="submit" style="margin-top:16px;width:100%">Track order</button>
    </form>

    @if ($searched && ! $order)
        <div class="alert" role="alert" style="margin-top:16px">We couldn't find that order. Check the number, or message us on WhatsApp.</div>
    @endif

    @if ($order)
        @php
            $steps = ['pending' => 'Order placed', 'confirmed' => 'Confirmed', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
            $keys = array_keys($steps);
            $reached = array_search($order->status, $keys, true);
        @endphp
        <section class="panel" style="margin-top:16px">
            <h2>{{ $order->number }} <span class="tagpill" style="margin-left:auto">{{ $order->statusLabel() }}</span></h2>
            @if ($order->status === 'cancelled')
                <p>This order was cancelled. Message us on WhatsApp if this is a mistake.</p>
            @else
                <ol class="timeline">
                    @foreach ($steps as $key => $label)
                        <li @class(['done' => $reached !== false && $loop->index <= $reached])>
                            {{ $label }}
                            @if ($key === 'pending')<br><small style="font-weight:400;color:var(--muted)">{{ $order->created_at->format('d M Y, g:i A') }}</small>@endif
                            @if ($key === 'shipped' && $order->tracking_number)<br><small style="font-weight:400;color:var(--muted)">Courier tracking: {{ $order->tracking_number }}</small>@endif
                        </li>
                    @endforeach
                </ol>
            @endif
            <div class="bank">
                @foreach ($order->items as $item)<div><span>{{ $item->name }} × {{ $item->quantity }}</span><b>Rs {{ number_format($item->total) }}</b></div>@endforeach
                <div><span>Total</span><b>Rs {{ number_format($order->total) }} · {{ $order->paymentLabel() }}</b></div>
            </div>
        </section>
    @endif
</div>
@endsection
