<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ShippingService::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'cost' => 18000,
            'eta' => '2-4 hari',
            'is_active' => true,
        ]);
    }

    public function test_customer_can_checkout_order_via_api(): void
    {
        $user = User::create([
            'name' => 'Customer Test',
            'email' => 'customer@test.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
        ]);

        $category = Category::create(['name' => 'Aksesoris', 'slug' => 'aksesoris']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Headphone',
            'slug' => 'headphone',
            'sku' => 'HP-01',
            'price' => 200000,
            'stock' => 10,
            'is_active' => true,
        ]);

        Sanctum::actingAs($user, ['customer']);

        $response = $this->postJson('/api/v1/checkout', [
            'recipient_name' => 'Customer Test',
            'phone' => '081234567890',
            'address' => 'Jl. Test No. 1',
            'shipping_service_id' => 1,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'status' => 'pending',
        ]);
    }

    public function test_checkout_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/checkout', [
            'recipient_name' => 'Guest',
            'phone' => '081234567890',
            'address' => 'Jl. Test No. 1',
            'shipping_service_id' => 1,
            'items' => [
                ['product_id' => 1, 'quantity' => 1],
            ],
        ]);

        $response->assertStatus(401);
    }

    public function test_admin_can_confirm_pending_order(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Customer',
            'email' => 'cust@test.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
        ]);

        $order = Order::create([
            'code' => 'ORD-TEST-001',
            'user_id' => $customer->id,
            'shipping_service_id' => 1,
            'recipient_name' => 'Customer',
            'phone' => '081234567890',
            'address' => 'Alamat',
            'shipping_courier' => 'JNE',
            'shipping_service' => 'REG',
            'shipping_eta' => '2-4 hari',
            'subtotal' => 200000,
            'shipping_cost' => 18000,
            'grand_total' => 218000,
            'status' => 'pending',
            'ordered_at' => now(),
        ]);

        Sanctum::actingAs($admin, ['admin']);

        $response = $this->patchJson("/api/v1/admin/orders/{$order->id}/confirm");

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Pesanan berhasil divalidasi.')
            ->assertJsonPath('data.status', 'confirmed');
    }

    public function test_cannot_confirm_already_confirmed_order(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Customer',
            'email' => 'cust@test.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
        ]);

        $order = Order::create([
            'code' => 'ORD-TEST-002',
            'user_id' => $customer->id,
            'shipping_service_id' => 1,
            'recipient_name' => 'Customer',
            'phone' => '081234567890',
            'address' => 'Alamat',
            'shipping_courier' => 'JNE',
            'shipping_service' => 'REG',
            'shipping_eta' => '2-4 hari',
            'subtotal' => 200000,
            'shipping_cost' => 18000,
            'grand_total' => 218000,
            'status' => 'confirmed',
            'ordered_at' => now(),
        ]);

        Sanctum::actingAs($admin, ['admin']);

        $response = $this->patchJson("/api/v1/admin/orders/{$order->id}/confirm");

        $response->assertStatus(409)
            ->assertJsonPath('message', 'Hanya pesanan pending yang dapat divalidasi.');
    }
}