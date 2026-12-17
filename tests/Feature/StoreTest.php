<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_storefront_pages_load(): void
    {
        $p = Product::first();
        foreach (['/', '/shop', '/deals', '/shop?q=rtx&sort=price_asc', '/category/laptops', '/brand/hp', "/product/{$p->slug}", '/cart', '/track', '/page/faqs', '/sitemap.xml'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/does-not-exist')->assertNotFound();
    }

    public function test_local_seo(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('"@type":"ComputerStore"', false)
            ->assertSee('"alternateName":["Zass","Zass Computer"', false)
            ->assertSee('Laptop Shop in Karachi', false)
            ->assertSee('name="robots" content="index, follow', false);

        $this->get('/laptop-shop-karachi')->assertOk()
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('Techno City Mall, Saddar', false);
        $this->get('/visit-us')->assertRedirect('/laptop-shop-karachi')->assertStatus(301);

        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'), false)->assertSee('Disallow: /admin');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/laptop-shop-karachi')->assertSee('<lastmod>', false);
        $this->get('/cart')->assertSee('content="noindex, nofollow"', false);
        $this->get('/shop?sort=newest')->assertSee('content="noindex, follow"', false);
        $this->get('/category/laptops')->assertSee('in Karachi – Prices in Pakistan', false);
    }

    public function test_hidden_product_is_not_visible(): void
    {
        $p = Product::first();
        $p->update(['is_active' => false]);
        $this->get("/product/{$p->slug}")->assertNotFound();
    }

    public function test_checkout_creates_order_and_reduces_stock(): void
    {
        $p = Product::where('stock', '>=', 2)->first();
        $stock = $p->stock;

        $this->postJson('/cart', ['product_id' => $p->id, 'qty' => 2])->assertOk()->assertJson(['count' => 2]);

        $res = $this->post('/checkout', [
            'customer_name' => 'Test Buyer',
            'phone' => '0300-1234567',
            'city' => 'Lahore',
            'address' => 'House 1, Street 2',
            'payment_method' => 'bank',
        ]);

        $order = Order::with('items')->first();
        $this->assertNotNull($order);
        $res->assertRedirectContains('/order/'.$order->number);
        $this->assertSame($p->price * 2, $order->subtotal);
        $this->assertSame($stock - 2, $p->fresh()->stock);

        // Thank-you page needs the signed link; it shows bank details for bank transfer.
        $this->get($res->headers->get('Location'))->assertOk()->assertSee('Bank transfer details');
        $this->get('/order/'.$order->number)->assertForbidden();

        // Track page finds the order with number + phone.
        $this->get('/track?number='.$order->number.'&phone=03001234567')->assertOk()->assertSee('Order placed');

        // Cancelling restores stock.
        $order->update(['status' => 'cancelled']);
        $this->assertSame($stock, $p->fresh()->stock);
    }

    public function test_checkout_rejects_bad_phone_and_overselling(): void
    {
        $p = Product::where('stock', '>=', 1)->first();
        $this->postJson('/cart', ['product_id' => $p->id])->assertOk();

        $this->post('/checkout', ['customer_name' => 'X', 'phone' => '12345', 'city' => 'Lahore', 'address' => 'A', 'payment_method' => 'cod'])
            ->assertSessionHasErrors('phone');

        $p->update(['stock' => 0]);
        $this->post('/checkout', ['customer_name' => 'X', 'phone' => '03001234567', 'city' => 'Lahore', 'address' => 'A', 'payment_method' => 'cod'])
            ->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
    }

    public function test_admin_requires_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/invoice/1')->assertRedirect('/admin/login');
    }

    public function test_admin_pages_load_for_owner(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $p = Product::first();
        $this->actingAs($owner)->postJson('/cart', ['product_id' => $p->id]);
        $this->post('/checkout', ['customer_name' => 'A B', 'phone' => '03001234567', 'city' => 'Karachi', 'address' => 'X', 'payment_method' => 'cod']);
        $order = Order::first();

        foreach ([
            '/admin', '/admin/products', '/admin/products/create', "/admin/products/{$p->slug}/edit",
            '/admin/orders', "/admin/orders/{$order->id}/edit", "/admin/invoice/{$order->id}",
            '/admin/categories', '/admin/categories/create', '/admin/brands', '/admin/pages', '/admin/testimonials',
            '/admin/users', '/admin/store-settings',
        ] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }

    public function test_staff_cannot_open_settings_or_accounts(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff)->get('/admin/products')->assertOk();
        $this->actingAs($staff)->get('/admin/store-settings')->assertForbidden();
        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
    }
}
