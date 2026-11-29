<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Support\Cart;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function show()
    {
        $lines = Cart::lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart');
        }

        return view('store.checkout', ['lines' => $lines, 'totals' => Cart::totals($lines)]);
    }

    public function store(Request $request)
    {
        $request->merge(['phone' => preg_replace('/[\s\-()]/', '', (string) $request->input('phone'))]);

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(\+92|0092|92|0)?3\d{9}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:cod,bank'],
        ], [
            'phone.regex' => 'Enter a valid Pakistani mobile number, e.g. 0300 1234567.',
        ]);

        $lines = Cart::lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart');
        }

        $order = DB::transaction(function () use ($data, $lines) {
            $products = Product::whereIn('id', $lines->pluck('product.id'))->lockForUpdate()->get()->keyBy('id');

            foreach ($lines as $line) {
                $p = $products[$line->product->id] ?? null;
                if (! $p || $p->stock < $line->qty) {
                    throw ValidationException::withMessages([
                        'cart' => 'Sorry, only '.($p?->stock ?? 0).' left of “'.$line->product->shortName().'”. Please update your cart.',
                    ]);
                }
            }

            $totals = Cart::totals($lines);
            $order = Order::create($data + [
                'number' => 'TMP-'.uniqid(),
                'subtotal' => $totals['subtotal'],
                'delivery_fee' => $totals['delivery'],
                'total' => $totals['total'],
            ]);
            $order->update(['number' => 'ZS-'.str_pad((string) ($order->id + 1000), 6, '0', STR_PAD_LEFT)]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'name' => $line->product->name,
                    'price' => $line->product->price,
                    'quantity' => $line->qty,
                    'total' => $line->total,
                ]);
                $products[$line->product->id]->decrement('stock', $line->qty);
                $products[$line->product->id]->increment('sold_count', $line->qty);
            }

            return $order;
        });

        Cart::clear();
        Catalog::flush();
        session(['last_order' => $order->number]);

        return redirect(URL::signedRoute('order.thanks', ['order' => $order->number]));
    }

    public function thanks(string $order)
    {
        $order = Order::with('items')->where('number', $order)->firstOrFail();

        return view('store.thanks', compact('order'));
    }

    public function track(Request $request)
    {
        $order = null;
        $searched = $request->filled(['number', 'phone']);

        if ($searched) {
            $digits = substr(preg_replace('/\D/', '', $request->query('phone')), -10);
            $order = Order::with('items')
                ->where('number', strtoupper(trim($request->query('number'))))
                ->get()
                ->first(fn (Order $o) => substr(preg_replace('/\D/', '', $o->phone), -10) === $digits);
        }

        return view('store.track', compact('order', 'searched'));
    }

    public function invoice(Order $order)
    {
        return view('admin.invoice', ['order' => $order->load('items')]);
    }
}
