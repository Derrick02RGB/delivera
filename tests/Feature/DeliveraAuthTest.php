<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DeliveraSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveraAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DeliveraSeeder::class);
    }

    public function test_all_five_roles_redirect_to_their_own_dashboard_and_block_cross_role_access(): void
    {
        $roleRoutes = [
            'admin@delivera.id' => '/admin/dashboard',
            'operasional@delivera.id' => '/operational/dashboard',
            'andi@delivera.id' => '/driver/dashboard',
            'pelanggan@majujaya.id' => '/customer/dashboard',
            'manajer@delivera.id' => '/manager/dashboard',
        ];

        foreach ($roleRoutes as $email => $expectedPath) {
            $res = $this->post('/login', [
                'email' => $email,
                'password' => 'password',
            ]);
            $res->assertRedirect($expectedPath);
            $this->get($expectedPath)->assertOk();
            $this->post('/logout');
        }

        $customer = User::where('email', 'pelanggan@majujaya.id')->firstOrFail();
        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/operational/incoming')->assertForbidden();
        $this->actingAs($customer)->get('/driver/deliveries')->assertForbidden();
        $this->actingAs($customer)->get('/manager/dashboard')->assertForbidden();
    }

    public function test_customer_can_register_and_access_customer_dashboard(): void
    {
        $response = $this->post('/register', [
            'name' => 'Rudi Hartono',
            'company_name' => 'PT Sinar Baru',
            'email' => 'rudi@sinarbaru.id',
            'phone' => '081299887766',
            'address' => 'Jl. Sudirman No. 99, Batam',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect('/customer/dashboard');
        $this->assertDatabaseHas('users', [
            'email' => 'rudi@sinarbaru.id',
            'role' => User::ROLE_CUSTOMER,
        ]);
        $this->assertDatabaseHas('customers', [
            'company_name' => 'PT Sinar Baru',
        ]);
    }
}
