@php $s = \App\Support\Settings::all(); @endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->number }}</title>
    <style>
        body { font-family: system-ui, sans-serif; color: #111; margin: 0; padding: 24px; background: #fff; }
        .inv { max-width: 760px; margin: 0 auto; }
        header { display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; border-bottom: 3px solid #4338CA; padding-bottom: 16px; }
        h1 { margin: 0; font-size: 26px; }
        .muted { color: #555; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin: 24px 0; font-size: 14px; }
        th, td { padding: 10px 8px; border-bottom: 1px solid #ddd; text-align: left; }
        th:last-child, td:last-child, th:nth-child(2), td:nth-child(2), th:nth-child(3), td:nth-child(3) { text-align: right; }
        .tot { margin-left: auto; width: 280px; font-size: 15px; }
        .tot div { display: flex; justify-content: space-between; padding: 6px 0; }
        .tot .g { font-weight: 700; font-size: 18px; border-top: 2px solid #111; margin-top: 6px; padding-top: 10px; }
        .print { margin: 24px 0; padding: 10px 20px; border: 0; border-radius: 8px; background: #4338CA; color: #fff; font-size: 15px; cursor: pointer; }
        @media print { .print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
<div class="inv">
    <header>
        <div>
            <h1>{{ $s['store_name'] }}</h1>
            <div class="muted">{{ $s['address'] }}<br>{{ $s['phone'] }}</div>
        </div>
        <div style="text-align:right">
            <h1>Invoice</h1>
            <div class="muted">{{ $order->number }}<br>{{ $order->created_at->format('d M Y') }}</div>
        </div>
    </header>

    <p style="margin-top:20px"><strong>Bill to:</strong><br>
        {{ $order->customer_name }}<br>{{ $order->phone }}<br>{{ $order->address }}, {{ $order->city }}</p>

    <table>
        <thead><tr><th>Item</th><th>Price</th><th>Qty</th><th>Total</th></tr></thead>
        <tbody>
        @foreach ($order->items as $i)
            <tr><td>{{ $i->name }}</td><td>Rs {{ number_format($i->price) }}</td><td>{{ $i->quantity }}</td><td>Rs {{ number_format($i->total) }}</td></tr>
        @endforeach
        </tbody>
    </table>

    <div class="tot">
        <div><span>Subtotal</span><span>Rs {{ number_format($order->subtotal) }}</span></div>
        <div><span>Delivery</span><span>Rs {{ number_format($order->delivery_fee) }}</span></div>
        <div class="g"><span>Total</span><span>Rs {{ number_format($order->total) }}</span></div>
        <div class="muted"><span>Payment</span><span>{{ $order->paymentLabel() }} · {{ ucfirst($order->payment_status) }}</span></div>
    </div>

    <button class="print" onclick="window.print()">Print</button>
    <p class="muted">Thank you for shopping with {{ $s['store_name'] }}.</p>
</div>
</body>
</html>
