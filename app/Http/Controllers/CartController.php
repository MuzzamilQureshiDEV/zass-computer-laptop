<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show()
    {
        $lines = Cart::lines();

        return view('store.cart', ['lines' => $lines, 'totals' => Cart::totals($lines)]);
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $product = Product::visible()->findOrFail($data['product_id']);

        if (! $product->inStock()) {
            return $this->respond($request, false, 'Sorry, this item is out of stock.');
        }

        Cart::add($product, $data['qty'] ?? 1);

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout');
        }

        return $this->respond($request, true, 'Added: '.$product->shortName());
    }

    public function update(Request $request, int $id)
    {
        Cart::set($id, (int) $request->input('qty', 0));

        if ($request->expectsJson()) {
            $lines = Cart::lines();

            return response()->json([
                'count' => Cart::count(),
                'html' => view('store.partials.cart-body', ['lines' => $lines, 'totals' => Cart::totals($lines)])->render(),
            ]);
        }

        return redirect()->route('cart');
    }

    private function respond(Request $request, bool $ok, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message, 'count' => Cart::count()], $ok ? 200 : 422);
        }

        return back()->with('toast', $message);
    }
}
