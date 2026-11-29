<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/** Session cart: ['product_id' => qty]. */
class Cart
{
    private const KEY = 'cart';

    public static function raw(): array
    {
        return session(self::KEY, []);
    }

    public static function count(): int
    {
        return array_sum(self::raw());
    }

    public static function add(Product $product, int $qty = 1): int
    {
        $cart = self::raw();
        $cart[$product->id] = min(($cart[$product->id] ?? 0) + max(1, $qty), max(1, $product->stock));
        session([self::KEY => $cart]);

        return $cart[$product->id];
    }

    public static function set(int $productId, int $qty): void
    {
        $cart = self::raw();
        if ($qty <= 0) {
            unset($cart[$productId]);
        } else {
            $stock = (int) Product::whereKey($productId)->value('stock');
            $cart[$productId] = min($qty, max(1, $stock));
        }
        session([self::KEY => $cart]);
    }

    public static function clear(): void
    {
        session()->forget(self::KEY);
    }

    /** Lines with live product data; silently drops hidden/deleted products. */
    public static function lines(): Collection
    {
        $raw = self::raw();
        if (! $raw) {
            return collect();
        }

        $products = Product::visible()->with('brand')->whereIn('id', array_keys($raw))->get()->keyBy('id');

        return collect($raw)
            ->filter(fn ($qty, $id) => $products->has($id))
            ->map(fn ($qty, $id) => (object) [
                'product' => $products[$id],
                'qty' => $qty,
                'total' => $products[$id]->price * $qty,
            ])
            ->values();
    }

    public static function totals(?Collection $lines = null): array
    {
        $lines ??= self::lines();
        $subtotal = (int) $lines->sum('total');
        $fee = (int) Settings::get('delivery_fee', 0);
        $freeOver = (int) Settings::get('free_delivery_over', 0);
        $delivery = ($subtotal === 0 || ($freeOver > 0 && $subtotal >= $freeOver)) ? 0 : $fee;

        return [
            'subtotal' => $subtotal,
            'delivery' => $delivery,
            'total' => $subtotal + $delivery,
            'free_over' => $freeOver,
            'to_free' => $freeOver > 0 ? max(0, $freeOver - $subtotal) : null,
        ];
    }
}
