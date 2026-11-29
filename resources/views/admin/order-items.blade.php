<div style="overflow-x:auto">
<table style="width:100%;border-collapse:collapse;font-size:.9rem">
    <thead>
        <tr style="text-align:left;opacity:.7">
            <th style="padding:6px 8px 10px 0">Product</th>
            <th style="padding:6px 8px 10px;text-align:center">Qty</th>
            <th style="padding:6px 0 10px 8px;text-align:right;white-space:nowrap">Total</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($order->items as $item)
        <tr style="border-top:1px solid rgba(127,127,127,.2)">
            <td style="padding:10px 8px 10px 0">
                @if ($item->product)
                    <a href="{{ \App\Filament\Resources\ProductResource::getUrl('edit', ['record' => $item->product]) }}" style="text-decoration:underline">{{ $item->name }}</a>
                @else
                    {{ $item->name }}
                @endif
                <div style="opacity:.65;font-size:.8rem">Rs {{ number_format($item->price) }} each</div>
            </td>
            <td style="padding:10px 8px;text-align:center">{{ $item->quantity }}</td>
            <td style="padding:10px 0 10px 8px;text-align:right;white-space:nowrap;font-weight:600">Rs {{ number_format($item->total) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
