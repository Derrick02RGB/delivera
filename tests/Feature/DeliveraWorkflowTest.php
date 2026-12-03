<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\DeliveraSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeliveraWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DeliveraSeeder::class);
    }

    public function test_end_to_end_order_to_delivery_proof_and_customer_confirmation_workflow(): void
    {
        Storage::fake('public');

        $customerUser = User::where('email', 'pelanggan@majujaya.id')->firstOrFail();
        $otherCustomerUser = User::where('email', 'pelanggan@suksesabadi.id')->firstOrFail();
        $admin = User::where('email', 'admin@delivera.id')->firstOrFail();
        $operational = User::where('email', 'operasional@delivera.id')->firstOrFail();
        $driver1User = User::where('email', 'andi@delivera.id')->firstOrFail();
        $driver2User = User::where('email', 'budi@delivera.id')->firstOrFail();

        $driver1 = Driver::where('user_id', $driver1User->id)->firstOrFail();
        $vehicle = Vehicle::firstOrFail();
        $product = Product::firstOrFail();

        // 1. Customer places an order
        $this->actingAs($customerUser)
            ->post('/customer/orders', [
                'order_date' => now()->toDateString(),
                'delivery_address' => 'Jl. Engku Putri No. 18, Batam',
                'notes' => 'Kirim pagi ya',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 100],
                ],
            ])
            ->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertEquals(Order::STATUS_PENDING, $order->status);

        // Rule: Other customer cannot view this order
        $this->actingAs($otherCustomerUser)
            ->get("/customer/orders/{$order->id}")
            ->assertForbidden();

        // Rule: Operational CANNOT schedule an unconfirmed (pending) order
        $this->actingAs($operational)
            ->post('/operational/deliveries', [
                'order_id' => $order->id,
                'driver_id' => $driver1->id,
                'vehicle_id' => $vehicle->id,
                'delivery_date' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHas('error');
        $this->assertNull($order->fresh()->delivery);

        // 2. Admin confirms order
        $this->actingAs($admin)
            ->post("/admin/orders/{$order->id}/confirm")
            ->assertSessionHas('success');
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->fresh()->status);

        // 3. Operational schedules delivery & assigns Driver 1
        $this->actingAs($operational)
            ->post('/operational/deliveries', [
                'order_id' => $order->id,
                'driver_id' => $driver1->id,
                'vehicle_id' => $vehicle->id,
                'delivery_date' => now()->addDay()->toDateString(),
                'estimated_arrival' => now()->addDay()->setTime(10, 0)->format('Y-m-d H:i'),
                'notes' => 'Prioritas Batam Centre',
            ])
            ->assertRedirect('/operational/deliveries');

        $delivery = $order->fresh()->delivery;
        $this->assertNotNull($delivery);
        $this->assertEquals(Order::STATUS_PREPARING, $order->fresh()->status);

        // Rule: Driver 2 CANNOT access or update Driver 1's delivery
        $this->actingAs($driver2User)
            ->get("/driver/deliveries/{$delivery->id}")
            ->assertForbidden();
        $this->actingAs($driver2User)
            ->post("/driver/deliveries/{$delivery->id}/status", ['status' => 'on_delivery'])
            ->assertForbidden();

        // Rule: Driver 1 CANNOT mark delivered without proof
        $this->actingAs($driver1User)
            ->post("/driver/deliveries/{$delivery->id}/status", ['status' => 'delivered'])
            ->assertSessionHas('error');
        $this->assertNotEquals(Delivery::STATUS_DELIVERED, $delivery->fresh()->status);

        // 4. Driver 1 starts delivery
        $this->actingAs($driver1User)
            ->post("/driver/deliveries/{$delivery->id}/status", [
                'status' => 'on_delivery',
                'description' => 'Armada berangkat dari gudang.',
            ])
            ->assertSessionHas('success');
        $this->assertEquals(Delivery::STATUS_ON_DELIVERY, $delivery->fresh()->status);
        $this->assertEquals(Order::STATUS_ON_DELIVERY, $order->fresh()->status);

        // 5. Driver 1 uploads receipt proof -> marks delivered
        $fakePhoto = UploadedFile::fake()->image('bukti-terima.jpg', 600, 400);
        $this->actingAs($driver1User)
            ->post("/driver/deliveries/{$delivery->id}/proof", [
                'recipient_name' => 'Pak Hendra',
                'notes' => 'Diterima lengkap',
                'photo' => $fakePhoto,
            ])
            ->assertRedirect("/driver/deliveries/{$delivery->id}");

        $delivery->refresh();
        $this->assertEquals(Delivery::STATUS_DELIVERED, $delivery->status);
        $this->assertEquals(Order::STATUS_DELIVERED, $order->fresh()->status);
        $proof = $delivery->proofs()->firstOrFail();
        Storage::disk('public')->assertExists($proof->photo);

        // Proof image accessible by owning customer & admin, forbidden for other customer
        $this->actingAs($customerUser)->get("/delivery-proofs/{$proof->id}/photo")->assertOk();
        $this->actingAs($admin)->get("/delivery-proofs/{$proof->id}/photo")->assertOk();
        $this->actingAs($otherCustomerUser)->get("/delivery-proofs/{$proof->id}/photo")->assertForbidden();

        // 6. Owning customer confirms receipt
        $this->actingAs($customerUser)
            ->post("/customer/orders/{$order->id}/confirm-receipt")
            ->assertSessionHas('success');
        $this->assertNotNull($order->fresh()->customer_confirmed_at);

        // 7. Verify Admin & Operational notification links never 403
        $adminNotifs = \App\Models\Notification::where('user_id', $admin->id)->whereNotNull('link')->get();
        foreach ($adminNotifs as $n) {
            $this->actingAs($admin)->get($n->link)->assertOk();
        }
        $opNotifs = \App\Models\Notification::where('user_id', $operational->id)->whereNotNull('link')->get();
        foreach ($opNotifs as $n) {
            $this->actingAs($operational)->get($n->link)->assertOk();
        }
    }

    public function test_admin_can_manage_products_edit_users_and_operational_can_reassign_fleet(): void
    {
        $admin = User::where('email', 'admin@delivera.id')->firstOrFail();
        $operational = User::where('email', 'operasional@delivera.id')->firstOrFail();
        $driver1User = User::where('email', 'andi@delivera.id')->firstOrFail();
        $driver2User = User::where('email', 'budi@delivera.id')->firstOrFail();
        $driver1 = Driver::where('user_id', $driver1User->id)->firstOrFail();
        $driver2 = Driver::where('user_id', $driver2User->id)->firstOrFail();
        $vehicles = Vehicle::all();
        $v1 = $vehicles->get(0);
        $v2 = $vehicles->get(1);

        // Product CRUD
        $this->actingAs($admin)->get('/admin/products')->assertOk();
        $this->actingAs($admin)->get('/admin/products/create')->assertOk();
        $this->actingAs($admin)->post('/admin/products', [
            'product_name' => 'Bata Ringan AAC',
            'unit' => 'kubik',
            'price' => 620000,
            'description' => 'Bata ringan ukuran standar.',
            'is_active' => 1,
        ])->assertRedirect('/admin/products');

        $product = Product::where('product_name', 'Bata Ringan AAC')->firstOrFail();
        $this->actingAs($admin)->get("/admin/products/{$product->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/admin/products/{$product->id}", [
            'product_name' => 'Bata Ringan AAC Premium',
            'unit' => 'kubik',
            'price' => 650000,
            'is_active' => 1,
        ])->assertRedirect('/admin/products');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'product_name' => 'Bata Ringan AAC Premium']);
        $this->actingAs($admin)->delete("/admin/products/{$product->id}")->assertRedirect('/admin/products');

        // User edit page & update
        $this->actingAs($admin)->get("/admin/users/{$driver2User->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/admin/users/{$driver2User->id}", [
            'name' => 'Budi Santoso Updated',
            'email' => $driver2User->email,
            'role' => User::ROLE_DRIVER,
            'phone' => '081200009999',
            'license_number' => 'SIM-B2-99999',
            'vehicle_id' => $v2->id,
            'is_active' => 1,
        ])->assertRedirect('/admin/users');
        $this->assertDatabaseHas('drivers', ['id' => $driver2->id, 'license_number' => 'SIM-B2-99999']);

        // Operational fleet management + reassignment releases previous driver/vehicle
        $delivery = Delivery::where('delivery_code', 'DEL-0001')->firstOrFail();
        // Cancel DEL-0002 so Driver 1 only has DEL-0001 active, then reassign DEL-0001 to Driver 2 & Vehicle 2
        $ord2 = Order::where('order_code', 'ORD-0002')->firstOrFail();
        $this->actingAs($admin)->post("/admin/orders/{$ord2->id}/cancel", ['reason' => 'Reschedule']);

        $this->actingAs($operational)->put("/operational/deliveries/{$delivery->id}", [
            'driver_id' => $driver2->id,
            'vehicle_id' => $v2->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'notes' => 'Dialihkan ke Budi',
        ])->assertRedirect('/operational/deliveries');

        $this->assertEquals(Driver::STATUS_AVAILABLE, $driver1->fresh()->status);
        $this->assertEquals(Driver::STATUS_ON_DUTY, $driver2->fresh()->status);
        $this->assertEquals(Vehicle::STATUS_AVAILABLE, $v1->fresh()->status);
        $this->assertEquals(Vehicle::STATUS_IN_USE, $v2->fresh()->status);

        // Operational vehicle & driver update endpoints
        $this->actingAs($operational)->put("/operational/vehicles/{$v1->id}", [
            'status' => Vehicle::STATUS_MAINTENANCE,
        ])->assertSessionHas('success');
        $this->assertEquals(Vehicle::STATUS_MAINTENANCE, $v1->fresh()->status);

        $this->actingAs($operational)->put("/operational/drivers/{$driver1->id}", [
            'vehicle_id' => $v2->id,
            'status' => Driver::STATUS_AVAILABLE,
        ])->assertSessionHas('success');
    }

    public function test_customer_can_cancel_only_pending_orders(): void
    {
        $customerUser = User::where('email', 'pelanggan@majujaya.id')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customerUser)->post('/customer/orders', [
            'order_date' => now()->toDateString(),
            'delivery_address' => 'Jl. Batam Center',
            'items' => [['product_id' => $product->id, 'quantity' => 10]],
        ])->assertRedirect();

        $pendingOrder = Order::latest('id')->firstOrFail();
        $this->actingAs($customerUser)->post("/customer/orders/{$pendingOrder->id}/cancel", [
            'reason' => 'Salah jumlah',
        ])->assertSessionHas('success');
        $this->assertEquals(Order::STATUS_CANCELLED, $pendingOrder->fresh()->status);

        // Cannot cancel confirmed/preparing order ORD-0001
        $activeOrder = Order::where('order_code', 'ORD-0001')->firstOrFail();
        $this->actingAs($customerUser)->post("/customer/orders/{$activeOrder->id}/cancel")
            ->assertSessionHas('error');
        $this->assertNotEquals(Order::STATUS_CANCELLED, $activeOrder->fresh()->status);
    }

    public function test_admin_can_manage_orders_customers_and_users(): void
    {
        $admin = User::where('email', 'admin@delivera.id')->firstOrFail();
        $customer = Customer::firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($admin)->get('/admin/orders')->assertOk();
        $this->actingAs($admin)->get('/admin/customers')->assertOk();
        $this->actingAs($admin)->get('/admin/deliveries')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();

        $this->actingAs($admin)->post('/admin/orders', [
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'delivery_address' => 'Batam Kota',
            'notes' => 'Test admin order',
            'status' => 'pending',
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
        ])->assertRedirect();

        $created = Order::latest('id')->firstOrFail();
        $this->actingAs($admin)->get("/admin/orders/{$created->id}/invoice")->assertOk()->assertSee($created->order_code);
        $this->actingAs($admin)->delete("/admin/orders/{$created->id}")->assertRedirect('/admin/orders');
    }

    public function test_all_role_pages_notifications_and_profile_render_ok(): void
    {
        $admin = User::where('email', 'admin@delivera.id')->firstOrFail();
        $operational = User::where('email', 'operasional@delivera.id')->firstOrFail();
        $driver = User::where('email', 'andi@delivera.id')->firstOrFail();
        $customer = User::where('email', 'pelanggan@majujaya.id')->firstOrFail();
        $manager = User::where('email', 'manajer@delivera.id')->firstOrFail();

        $this->actingAs($admin)->get('/admin/orders/create')->assertOk();
        $this->actingAs($admin)->get('/admin/customers/create')->assertOk();
        $this->actingAs($admin)->get('/admin/ai-assistant')->assertOk();
        $this->actingAs($admin)->get('/admin/reports')->assertOk();
        $this->actingAs($admin)->get('/notifications')->assertOk();
        $this->actingAs($admin)->post('/notifications/read-all')->assertRedirect();
        $this->actingAs($admin)->get('/profile')->assertOk();

        $this->actingAs($operational)->get('/operational/incoming')->assertOk();
        $this->actingAs($operational)->get('/operational/deliveries')->assertOk();
        $this->actingAs($operational)->get('/operational/drivers')->assertOk();
        $this->actingAs($operational)->get('/operational/tracking')->assertOk();
        $this->actingAs($operational)->get('/operational/reports')->assertOk();

        $this->actingAs($driver)->get('/driver/deliveries')->assertOk();
        $this->actingAs($driver)->get('/profile')->assertOk();

        $this->actingAs($customer)->get('/customer/orders')->assertOk();
        $this->actingAs($customer)->get('/customer/orders/create')->assertOk();
        $this->actingAs($customer)->get('/customer/tracking')->assertOk();
        $this->actingAs($customer)->get('/customer/ai-chatbot')->assertOk();
        $this->actingAs($customer)->get('/profile')->assertOk();

        $this->actingAs($manager)->get('/manager/orders')->assertOk();
        $this->actingAs($manager)->get('/manager/tracking')->assertOk();
        $this->actingAs($manager)->get('/manager/ai-assistant')->assertOk();
    }
}
