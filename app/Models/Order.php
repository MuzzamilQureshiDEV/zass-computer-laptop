<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    public const PAYMENT_METHODS = [
        'cod' => 'Cash on delivery',
        'bank' => 'Bank transfer',
    ];

    protected $fillable = [
        'number', 'customer_name', 'phone', 'email', 'city', 'address', 'notes',
        'payment_method', 'payment_status', 'status', 'subtotal', 'delivery_fee', 'total',
        'tracking_number', 'admin_notes',
    ];

    protected static function booted(): void
    {
        // Put stock back when an order is cancelled; take it again if un-cancelled.
        static::updating(function (Order $order) {
            if (! $order->isDirty('status')) {
                return;
            }
            $was = $order->getOriginal('status');
            $now = $order->status;
            if ($was !== 'cancelled' && $now === 'cancelled') {
                $order->adjustStock(+1);
            } elseif ($was === 'cancelled' && $now !== 'cancelled') {
                $order->adjustStock(-1);
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function adjustStock(int $direction): void
    {
        foreach ($this->items as $item) {
            if (! $item->product_id) {
                continue;
            }
            $q = Product::whereKey($item->product_id);
            if ($direction > 0) {
                $q->update(['stock' => DB::raw('stock + '.(int) $item->quantity), 'sold_count' => DB::raw('CASE WHEN sold_count >= '.(int) $item->quantity.' THEN sold_count - '.(int) $item->quantity.' ELSE 0 END')]);
            } else {
                $q->update(['stock' => DB::raw('CASE WHEN stock >= '.(int) $item->quantity.' THEN stock - '.(int) $item->quantity.' ELSE 0 END'), 'sold_count' => DB::raw('sold_count + '.(int) $item->quantity)]);
            }
        }
        \App\Support\Catalog::flush();
    }

    public static function nextNumber(): string
    {
        return 'ZS-'.str_pad((string) ((int) static::max('id') + 1001), 6, '0', STR_PAD_LEFT);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method;
    }

    /** Pakistani mobile in international format for wa.me links. */
    public function whatsappNumber(): string
    {
        $d = preg_replace('/\D/', '', $this->phone);
        if (str_starts_with($d, '0')) {
            $d = '92'.substr($d, 1);
        }

        return $d;
    }
}
