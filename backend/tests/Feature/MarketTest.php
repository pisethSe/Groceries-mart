<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MarketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function customer(): User
    {
        $user = User::factory()->create(['role' => 'customer']);
        Customer::create(['user_id' => $user->id]);

        return $user;
    }

    public function test_catalog_has_local_images_and_only_public_products(): void
    {
        Product::first()->update(['status' => 'inactive']);
        $catalog = $this->getJson('/api/catalog')->assertOk()->assertJsonCount(37, 'products');
        foreach ($catalog->json('products') as $product) {
            $this->assertFileExists(public_path($product['image']));
        }
        $this->putJson('/api/cart', ['id' => 1, 'quantity' => 1])->assertNotFound();
    }

    public function test_guest_basket_and_saved_items_merge_only_once(): void
    {
        $this->putJson('/api/cart', ['id' => 1, 'quantity' => 2])->assertOk()->assertJsonPath('totals.total', 9);
        $this->postJson('/api/save/1')->assertOk()->assertJsonPath('saved.0', 1);
        $user = $this->customer();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->assertJsonPath('redirect', '/');
        for ($i = 0; $i < 2; $i++) {
            $this->getJson('/api/session')->assertOk()->assertJsonPath('cart.1', 2)->assertJsonPath('saved.0', 1);
        }
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseCount('wishlists', 1);
    }

    public function test_price_calculation_checkout_and_rider_handoff(): void
    {
        $user = $this->customer();
        $this->actingAs($user)->putJson('/api/cart', ['id' => 1, 'quantity' => 6])->assertOk()->assertJsonPath('totals.delivery', 0);
        $this->postJson('/api/coupon', ['code' => 'MARKET10'])->assertOk()->assertJsonPath('totals.total', 18.9);
        $this->postJson('/api/checkout', ['delivery_address' => 'Phnom Penh', 'payment_method' => 'COD', 'total_amount' => 0])
            ->assertOk()->assertJsonPath('redirect', '/my-orders/1');
        $this->assertDatabaseHas('orders', ['total_amount' => 18.9, 'order_status' => 'pending']);
        $this->assertDatabaseHas('inventories', ['product_id' => 1, 'qty_in_stock' => 34]);
        $this->assertDatabaseCount('cart_items', 0);
        $this->get('/my-orders/1')->assertOk()->assertSee('$18.90')->assertSee('−$2.10');
        $this->actingAs($this->customer())->get('/my-orders/1')->assertNotFound();
        $this->get('/admin/dashboard')->assertForbidden();
        $driver = User::factory()->create(['role' => 'delivery']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patch('/admin/orders/1/assign-delivery', ['delivery_staff_id' => $driver->id])->assertRedirect();
        $this->assertSame($driver->id, Delivery::first()->delivery_staff_id);
        $this->actingAs($driver)->get('/delivery/1')->assertOk();
        $this->patch('/delivery/1/status', ['delivery_status' => 'on_the_way'])->assertRedirect();
        $this->patch('/delivery/1/status', ['delivery_status' => 'delivered', 'received_by' => 'Customer'])->assertRedirect();
        $this->assertDatabaseHas('orders', ['order_status' => 'delivered', 'payment_status' => 'paid']);
        $this->assertDatabaseHas('payments', ['payment_status' => 'paid', 'amount' => 18.9]);
    }

    public function test_stock_change_does_not_create_a_partial_order(): void
    {
        $this->actingAs($this->customer());
        $this->putJson('/api/cart', ['id' => 1, 'quantity' => 41])->assertUnprocessable();
        foreach ([1, 2] as $id) {
            $this->putJson('/api/cart', ['id' => $id, 'quantity' => 5])->assertOk();
        }
        Inventory::where('product_id', 2)->update(['qty_in_stock' => 1]);
        $this->postJson('/api/checkout', ['delivery_address' => 'Phnom Penh', 'payment_method' => 'COD'])->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('cart_items', 2);
        $this->assertDatabaseHas('inventories', ['product_id' => 1, 'qty_in_stock' => 40]);
    }

    public function test_customer_cannot_place_orders_as_a_guest_or_use_another_customers_address(): void
    {
        $this->postJson('/api/checkout', [])->assertUnauthorized();
        $this->actingAs($this->customer());
        $this->putJson('/api/cart', ['id' => 1, 'quantity' => 1]);
        $address = $this->customer()->addresses()->create(['street' => 'Private street']);
        $this->postJson('/api/checkout', ['payment_method' => 'COD', 'saved_address_id' => $address->id])->assertUnprocessable();
        $this->postJson('/api/checkout', ['payment_method' => 'COD'])->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_inventory_import_is_admin_only_and_validates_before_inserting(): void
    {
        $content = "name,category,price,unit,stock\nBasil,Fresh Vegetables,1.90,bunch,18\n";
        $post = fn ($text) => $this->post('/admin/products/import', ['file' => UploadedFile::fake()->createWithContent('products.csv', $text)]);
        $this->actingAs($this->customer());
        $post($content)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $post($content."Unknown,Missing,2.50,pack,10\n")->assertSessionHasErrors();
        $this->assertDatabaseMissing('products', ['product_name' => 'Basil']);
        $post($content)->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('products', ['product_name' => 'Basil']);
    }
}
