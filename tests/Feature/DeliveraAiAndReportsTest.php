<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DeliveraSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeliveraAiAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DeliveraSeeder::class);
    }

    public function test_customer_ai_chatbot_reads_only_own_orders_and_logs_conversation(): void
    {
        $customer1 = User::where('email', 'pelanggan@majujaya.id')->firstOrFail();

        // Asking about own order ORD-0001
        $res = $this->actingAs($customer1)
            ->postJson('/customer/ai-chatbot/ask', [
                'question' => 'Halo, pesanan saya ORD-0001 sudah sampai mana?',
            ]);

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('order_code', 'ORD-0001');
        $this->assertStringContainsString('ORD-0001', $res->json('answer'));
        $this->assertStringContainsString('Andi Wijaya', $res->json('answer'));

        // Asking about another customer's order ORD-0003 -> must NOT leak ORD-0003 details
        $resOther = $this->actingAs($customer1)
            ->postJson('/customer/ai-chatbot/ask', [
                'question' => 'Cek pesanan ORD-0003 dong',
            ]);
        $resOther->assertOk()->assertJsonPath('order_code', null);
        $this->assertStringContainsString('tidak menemukan', strtolower($resOther->json('answer')));

        $this->assertDatabaseHas('ai_conversations', [
            'user_id' => $customer1->id,
            'context_type' => 'chatbot',
        ]);
    }

    public function test_hybrid_ai_uses_gemini_when_configured_and_falls_back_on_failure(): void
    {
        config()->set('services.ai.provider', 'gemini');
        config()->set('services.gemini.key', 'fake-gemini-key');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [
                        ['content' => ['parts' => [['text' => 'Pesanan ORD-0001 sedang dipersiapkan oleh Supir Andi.']]]],
                    ],
                ], 200)
                ->push(['error' => 'quota'], 500),
        ]);

        $customer1 = User::where('email', 'pelanggan@majujaya.id')->firstOrFail();
        $res = $this->actingAs($customer1)->postJson('/customer/ai-chatbot/ask', [
            'question' => 'Status ORD-0001?',
        ]);

        $res->assertOk()
            ->assertJsonPath('provider', 'gemini')
            ->assertJsonPath('answer', 'Pesanan ORD-0001 sedang dipersiapkan oleh Supir Andi.');

        // Second request hits the 500 response in sequence -> graceful local DB fallback
        $fallbackRes = $this->actingAs($customer1)->postJson('/customer/ai-chatbot/ask', [
            'question' => 'Status ORD-0001?',
        ]);
        $fallbackRes->assertOk()->assertJsonPath('provider', 'local');
        $this->assertStringContainsString('ORD-0001', $fallbackRes->json('answer'));
    }

    public function test_admin_order_assistant_and_operational_delivery_assistant_and_reports(): void
    {
        $admin = User::where('email', 'admin@delivera.id')->firstOrFail();
        $operational = User::where('email', 'operasional@delivera.id')->firstOrFail();
        $manager = User::where('email', 'manajer@delivera.id')->firstOrFail();

        // Admin AI Order Assistant
        $this->actingAs($admin)
            ->postJson('/admin/ai-assistant/analyze', [
                'customer_id' => '',
                'delivery_address' => '',
                'notes' => 'Barang 100 sak, kirim besok pagi, hubungi sebelum datang',
                'items' => [],
            ])
            ->assertOk()
            ->assertJsonPath('is_complete', false);

        // Operational AI Delivery Recommendation (including non-AJAX custom question form)
        $this->actingAs($operational)
            ->get('/operational/ai-assistant')
            ->assertOk()
            ->assertSee('ORD-0003')
            ->assertSee('Perkiraan');

        $this->actingAs($operational)
            ->followingRedirects()
            ->post('/operational/ai-assistant/ask', [
                'question' => 'Prioritas pengiriman pagi ke Batu Ampar',
            ])
            ->assertOk()
            ->assertSee('Rekomendasi disusun otomatis');

        // Admin AI Assistant analyzing existing pending order by order_id & rendering formatted HTML
        $pendingOrder = \App\Models\Order::where('status', \App\Models\Order::STATUS_PENDING)->firstOrFail();
        $this->actingAs($admin)
            ->followingRedirects()
            ->post('/admin/ai-assistant/analyze', ['order_id' => $pendingOrder->id])
            ->assertOk()
            ->assertSee('<strong>Ringkasan AI Order Assistant', false);

        // Manager reports & CSV export
        $this->actingAs($manager)
            ->get('/manager/reports')
            ->assertOk()
            ->assertSee('ORD-0001')
            ->assertSee('data-chart="orders"', false);

        $csv = $this->actingAs($manager)->get('/manager/reports/export');
        $csv->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringContainsString('ORD-0001', $content);
    }
}
