<?php

namespace App\Services;

use App\Models\AiConversation;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIService
{
    public function customerChat(User $user, string $question): array
    {
        $customer = Customer::where('user_id', $user->id)->first();
        $orders = $customer
            ? Order::with(['items.product', 'delivery.driver.user', 'delivery.vehicle', 'delivery.histories', 'delivery.latestProof'])
                ->where('customer_id', $customer->id)
                ->orderByDesc('id')
                ->get()
            : collect();

        $matchedOrder = $this->findMatchedOrder($orders, $question);

        $contextData = [
            'customer_company' => $customer?->company_name ?? $user->name,
            'total_orders' => $orders->count(),
            'matched_order' => $matchedOrder ? $this->serializeOrderForAi($matchedOrder) : null,
            'recent_orders' => $orders->take(6)->map(fn (Order $o) => $this->serializeOrderForAi($o))->values()->all(),
        ];

        $systemPrompt = <<<'PROMPT'
Anda adalah Asisten Pelanggan AI resmi dari DELIVERA (AI Order & Delivery Management System).
ATURAN KETAT:
1. Gunakan Bahasa Indonesia yang ramah, profesional, dan ringkas.
2. HANYA gunakan data pesanan & pengiriman dari JSON konteks database di bawah.
3. JANGAN PERNAH mengarang nomor pesanan, status pengiriman, estimasi tanggal, nama supir, atau plat kendaraan.
4. Jika kode pesanan yang ditanyakan tidak ada pada daftar pesanan pelanggan ini, katakan dengan jujur bahwa pesanan tidak ditemukan pada akun pelanggan ini dan sarankan memeriksa nomor pesanan.
PROMPT;

        $fallback = $this->buildCustomerFallbackAnswer($question, $orders, $matchedOrder, $customer);
        [$answer, $provider] = $this->askLlmOrFallback($systemPrompt, $question, $contextData, $fallback);

        $conversation = AiConversation::create([
            'user_id' => $user->id,
            'context_type' => 'chatbot',
            'order_id' => $matchedOrder?->id,
            'question' => $question,
            'answer' => $answer,
            'provider' => $provider,
        ]);

        return [
            'answer' => $answer,
            'provider' => $provider,
            'order_code' => $matchedOrder?->order_code,
            'conversation' => $conversation,
        ];
    }

    public function analyzeOrderDraft(array $draft, User $actor): array
    {
        $customer = ! empty($draft['customer_id']) ? Customer::find($draft['customer_id']) : null;
        $notes = trim((string) ($draft['notes'] ?? ''));
        $address = trim((string) ($draft['delivery_address'] ?? ''));
        $orderDate = trim((string) ($draft['order_date'] ?? ''));
        $items = $draft['items'] ?? [];

        $warnings = [];
        if (! $customer) {
            $warnings[] = 'Pelanggan belum dipilih.';
        }
        if ($address === '' || mb_strlen($address) < 10) {
            $warnings[] = 'Alamat pengiriman belum lengkap atau terlalu singkat.';
        }
        if ($orderDate === '') {
            $warnings[] = 'Tanggal pesanan belum diisi.';
        }
        $validItems = collect($items)->filter(fn ($i) => ! empty($i['product_id']) && (int) ($i['quantity'] ?? 0) > 0);
        if ($validItems->isEmpty()) {
            $warnings[] = 'Minimal satu produk dan jumlah (> 0) harus diisi.';
        }

        // Extract helpful hints from notes
        $requestedWindow = 'Belum disebutkan';
        if (preg_match('/\b(pagi|siang|sore|malam|besok\s+pagi|besok|segera|urgent)\b/i', $notes, $m)) {
            $requestedWindow = ucfirst(strtolower($m[0]));
        }

        $contactHint = preg_match('/hubungi|telp|telepon|wa|whatsapp|konfirmasi/i', $notes)
            ? 'Pelanggan meminta dihubungi sebelum armada tiba.'
            : 'Tidak ada instruksi kontak khusus.';

        $checklistStatus = $warnings === [] ? 'Data Lengkap & Siap Disimpan' : 'Perlu Pemeriksaan Ulang';

        $contextData = [
            'customer' => $customer?->company_name ?? 'Belum dipilih',
            'order_date' => $orderDate ?: 'Kosong',
            'delivery_address' => $address ?: 'Kosong',
            'items_count' => $validItems->count(),
            'total_quantity' => $validItems->sum(fn ($i) => (int) ($i['quantity'] ?? 0)),
            'notes' => $notes ?: '-',
            'warnings' => $warnings,
            'requested_window' => $requestedWindow,
            'contact_hint' => $contactHint,
        ];

        $fallbackLines = [
            "**Ringkasan AI Order Assistant ({$checklistStatus})**",
            '- **Pelanggan:** '.$contextData['customer'],
            '- **Lokasi Kirim:** '.($address !== '' ? $address : 'Belum diisi'),
            '- **Total Jenis / Qty:** '.$contextData['items_count'].' produk ('.$contextData['total_quantity'].' unit)',
            '- **Permintaan Waktu:** '.$requestedWindow,
            '- **Instruksi Catatan:** '.$contactHint,
        ];

        if ($warnings !== []) {
            $fallbackLines[] = "\n**Peringatan Kelengkapan:**";
            foreach ($warnings as $w) {
                $fallbackLines[] = '- '.$w;
            }
        } else {
            $fallbackLines[] = "\nSemua field wajib sudah lengkap. Admin tetap disarankan memverifikasi ulang harga dan alamat sebelum konfirmasi.";
        }

        $fallback = implode("\n", $fallbackLines);
        $systemPrompt = 'Anda adalah AI Order Assistant DELIVERA untuk Admin. Buat ringkasan singkat pemeriksaan kelengkapan pesanan berdasarkan JSON data yang diberikan dalam Bahasa Indonesia. Jangan mengarang fakta di luar JSON.';

        [$answer, $provider] = $this->askLlmOrFallback(
            $systemPrompt,
            'Analisis dan buat ringkasan kelengkapan draft pesanan ini.',
            $contextData,
            $fallback
        );

        AiConversation::create([
            'user_id' => $actor->id,
            'context_type' => 'order_assistant',
            'order_id' => null,
            'question' => 'Analisis draft pesanan: '.($customer?->company_name ?? 'Draft Baru'),
            'answer' => $answer,
            'provider' => $provider,
        ]);

        return [
            'answer' => $answer,
            'provider' => $provider,
            'warnings' => $warnings,
            'is_complete' => $warnings === [],
        ];
    }

    public function recommendDeliveries(User $actor, ?string $question = null): array
    {
        $readyOrders = Order::with(['customer', 'items.product'])
            ->where('status', Order::STATUS_CONFIRMED)
            ->doesntHave('delivery')
            ->orderBy('order_date')
            ->get();

        $activeDeliveries = Delivery::with(['order.customer', 'driver.user', 'vehicle'])
            ->whereIn('status', [Delivery::STATUS_SCHEDULED, Delivery::STATUS_PREPARING, Delivery::STATUS_ON_DELIVERY, Delivery::STATUS_DELAYED])
            ->get();

        $vehicles = Vehicle::where('status', '!=', Vehicle::STATUS_MAINTENANCE)->get();
        $drivers = Driver::with(['user', 'vehicle'])->where('status', '!=', Driver::STATUS_OFF)->get();

        $avgHours = $this->estimateHistoricalDeliveryHours();

        $recommendations = $readyOrders->map(function (Order $order) use ($vehicles, $drivers, $avgHours) {
            $qty = max(1, $order->total_quantity);
            $needsBox = str_contains(strtolower($order->notes.' '.$order->item_summary), 'cat')
                || str_contains(strtolower($order->notes.' '.$order->item_summary), 'keramik')
                || str_contains(strtolower($order->notes.' '.$order->item_summary), 'box');

            $suitableVehicle = $vehicles
                ->filter(fn (Vehicle $v) => $v->max_capacity_units >= $qty)
                ->sortBy(function (Vehicle $v) use ($needsBox) {
                    $boxPenalty = ($needsBox && ! str_contains(strtolower($v->vehicle_type), 'box')) ? 1000 : 0;
                    $statusPenalty = $v->status === Vehicle::STATUS_AVAILABLE ? 0 : 200;

                    return $boxPenalty + $statusPenalty + $v->max_capacity_units;
                })
                ->first() ?? $vehicles->first();

            $preferredDriver = $drivers
                ->sortBy(function (Driver $d) use ($suitableVehicle) {
                    $availScore = $d->status === Driver::STATUS_AVAILABLE ? 0 : 100;
                    $vehicleMatch = ($suitableVehicle && $d->vehicle_id === $suitableVehicle->id) ? 0 : 10;

                    return $availScore + $vehicleMatch;
                })
                ->first();

            $preferMorning = str_contains(strtolower((string) $order->notes), 'pagi');
            $slotLabel = $preferMorning ? 'Pagi (08:30 WIB)' : 'Siang (13:00 WIB)';
            $suggestedDate = now()->addDay()->toDateString();
            $etaHour = $preferMorning ? 8 + $avgHours : 13 + $avgHours;

            return [
                'order_code' => $order->order_code,
                'customer' => $order->customer?->company_name ?? '-',
                'address' => $order->delivery_address,
                'total_qty' => $qty,
                'items' => $order->item_summary,
                'suggested_date' => $suggestedDate,
                'suggested_slot' => $slotLabel,
                'recommended_vehicle' => $suitableVehicle ? "{$suitableVehicle->vehicle_type} ({$suitableVehicle->vehicle_number}, Kapasitas {$suitableVehicle->capacity})" : 'Belum ada armada tersedia',
                'recommended_driver' => $preferredDriver?->user?->name ?? 'Belum ada supir aktif',
                'estimated_duration_hours' => $avgHours,
                'estimated_arrival_label' => "Perkiraan tiba ±{$avgHours} jam setelah berangkat (sekitar pukul ".sprintf('%02d:00', min(21, (int) round($etaHour)))." WIB — estimasi berbasis data historis).",
            ];
        })->values()->all();

        $contextData = [
            'ready_orders_count' => $readyOrders->count(),
            'active_deliveries_count' => $activeDeliveries->count(),
            'available_vehicles' => $vehicles->where('status', Vehicle::STATUS_AVAILABLE)->count(),
            'available_drivers' => $drivers->where('status', Driver::STATUS_AVAILABLE)->count(),
            'avg_historical_hours' => $avgHours,
            'recommendations' => $recommendations,
        ];

        $fallback = $this->buildOperationalFallbackAnswer($question, $contextData, $recommendations, $activeDeliveries);
        $systemPrompt = <<<'PROMPT'
Anda adalah AI Delivery Assistant DELIVERA untuk Staff Operasional & Manajer.
Berikan rekomendasi penjadwalan, pemilihan armada sesuai kapasitas, dan perkiraan waktu kedatangan berdasarkan data JSON berikut.
Selalu beri label "Perkiraan" untuk estimasi kedatangan dan jangan mengarang data di luar JSON.
PROMPT;

        $promptQuestion = $question ?: 'Berikan analisis & rekomendasi penjadwalan pengiriman untuk pesanan siap kirim saat ini.';
        [$answer, $provider] = $this->askLlmOrFallback($systemPrompt, $promptQuestion, $contextData, $fallback);

        AiConversation::create([
            'user_id' => $actor->id,
            'context_type' => 'delivery_recommendation',
            'order_id' => $readyOrders->first()?->id,
            'question' => $promptQuestion,
            'answer' => $answer,
            'provider' => $provider,
        ]);

        return [
            'answer' => $answer,
            'provider' => $provider,
            'recommendations' => $recommendations,
            'avg_historical_hours' => $avgHours,
        ];
    }

    private function findMatchedOrder($orders, string $question): ?Order
    {
        if (preg_match('/\b(ORD-\d+)\b/i', $question, $m)) {
            $code = strtoupper($m[1]);

            return $orders->first(fn (Order $o) => strtoupper($o->order_code) === $code);
        }

        if (preg_match('/\b(DEL-\d+)\b/i', $question, $m)) {
            $delCode = strtoupper($m[1]);

            return $orders->first(fn (Order $o) => strtoupper((string) $o->delivery?->delivery_code) === $delCode);
        }

        return $orders->first();
    }

    private function serializeOrderForAi(Order $order): array
    {
        return [
            'order_code' => $order->order_code,
            'order_date' => $order->order_date?->format('d F Y'),
            'status_code' => $order->status,
            'status_label' => $order->status_label,
            'delivery_address' => $order->delivery_address,
            'items' => $order->item_summary,
            'total_amount' => 'Rp '.number_format((float) $order->total_amount, 0, ',', '.'),
            'delivery' => $order->delivery ? [
                'delivery_code' => $order->delivery->delivery_code,
                'status_label' => $order->delivery->status_label,
                'delivery_date' => $order->delivery->delivery_date?->format('d F Y'),
                'estimated_arrival' => $order->delivery->estimated_arrival?->format('d F Y H:i').' WIB (Perkiraan)',
                'driver_name' => $order->delivery->driver?->user?->name ?? 'Belum ditugaskan',
                'driver_phone' => $order->delivery->driver?->user?->phone ?? '-',
                'vehicle' => $order->delivery->vehicle ? $order->delivery->vehicle->vehicle_type.' '.$order->delivery->vehicle->vehicle_number : 'Belum ditentukan',
                'latest_update' => $order->delivery->histories->first()?->description,
                'received_by' => $order->delivery->latestProof?->recipient_name,
            ] : null,
        ];
    }

    private function buildCustomerFallbackAnswer(string $question, $orders, ?Order $matchedOrder, ?Customer $customer): string
    {
        if (preg_match('/\b(ORD-\d+|DEL-\d+)\b/i', $question, $m) && ! $matchedOrder) {
            return "Maaf, saya tidak menemukan nomor pesanan/pengiriman **".strtoupper($m[1])."** pada akun ".($customer?->company_name ?? 'Anda').". Pastikan nomor pesanan sudah benar atau periksa menu **Pesanan Saya**.";
        }

        if ($orders->isEmpty()) {
            return "Halo! Saat ini belum ada riwayat pesanan tercatat untuk akun Anda di sistem DELIVERA. Anda dapat membuat pesanan baru melalui menu **Buat Pesanan**.";
        }

        $target = $matchedOrder ?? $orders->first();
        $delivery = $target->delivery;

        $lines = [
            "Halo! Saya sudah memeriksa data pesanan **{$target->order_code}** di database DELIVERA:",
            "- **Status Pesanan:** {$target->status_label}",
            "- **Barang:** {$target->item_summary}",
            "- **Alamat Tujuan:** {$target->delivery_address}",
        ];

        if ($delivery) {
            $lines[] = "- **ID & Status Pengiriman:** {$delivery->delivery_code} ({$delivery->status_label})";
            $lines[] = '- **Jadwal Pengiriman:** '.($delivery->delivery_date?->translatedFormat('d F Y') ?? '-');
            if ($delivery->estimated_arrival) {
                $lines[] = '- **Estimasi Kedatangan (Perkiraan):** '.$delivery->estimated_arrival->translatedFormat('d F Y, H:i').' WIB';
            }
            if ($delivery->driver?->user) {
                $lines[] = "- **Supir & Armada:** {$delivery->driver->user->name} (".($delivery->vehicle ? "{$delivery->vehicle->vehicle_type} {$delivery->vehicle->vehicle_number}" : 'Armada terjadwal').')';
            }
            if ($delivery->latestProof) {
                $lines[] = "- **Penerima Barang:** {$delivery->latestProof->recipient_name} pada ".$delivery->latestProof->received_at->translatedFormat('d F Y, H:i').' WIB';
            } elseif ($delivery->histories->isNotEmpty()) {
                $lines[] = '- **Catatan Terakhir:** '.$delivery->histories->first()->description;
            }
        } else {
            $lines[] = '- **Info Pengiriman:** Pesanan belum dijadwalkan pengirimannya oleh Staff Operasional.';
        }

        if ($orders->count() > 1 && ! preg_match('/\b(ORD-\d+|DEL-\d+)\b/i', $question)) {
            $otherCodes = $orders->where('id', '!=', $target->id)->take(3)->pluck('order_code')->implode(', ');
            if ($otherCodes !== '') {
                $lines[] = "\nJika Anda ingin menanyakan pesanan lain ({$otherCodes}), silakan sebutkan nomor pesanannya.";
            }
        }

        return implode("\n", $lines);
    }

    private function buildOperationalFallbackAnswer(?string $question, array $contextData, array $recommendations, $activeDeliveries): string
    {
        $lines = [
            '**Analisis & Rekomendasi Pengiriman AI DELIVERA**',
            "- Pesanan terkonfirmasi menunggu jadwal: **{$contextData['ready_orders_count']} pesanan**",
            "- Pengiriman aktif saat ini: **{$contextData['active_deliveries_count']} pengiriman**",
            "- Armada tersedia: **{$contextData['available_vehicles']} unit** | Supir tersedia: **{$contextData['available_drivers']} orang**",
            "- Rata-rata durasi pengiriman historis: **±{$contextData['avg_historical_hours']} jam** *(perkiraan)*",
        ];

        if ($recommendations === []) {
            $lines[] = "\nSaat ini seluruh pesanan terkonfirmasi sudah dijadwalkan. Pantau {$activeDeliveries->count()} pengiriman aktif melalui halaman **Tracking**.";
        } else {
            $lines[] = "\n**Rekomendasi Penjadwalan:**";
            foreach ($recommendations as $rec) {
                $lines[] = "- **{$rec['order_code']} ({$rec['customer']})** — {$rec['items']} -> Disarankan jadwal **{$rec['suggested_date']} ({$rec['suggested_slot']})** menggunakan **{$rec['recommended_vehicle']}**, supir **{$rec['recommended_driver']}**. {$rec['estimated_arrival_label']}";
            }
        }

        if ($question) {
            $lines[] = "\n*Catatan AI: Rekomendasi disusun otomatis dari kapasitas armada, ketersediaan supir, dan catatan pesanan pada database DELIVERA.*";
        }

        return implode("\n", $lines);
    }

    private function estimateHistoricalDeliveryHours(): int
    {
        $delivered = Delivery::with('histories')
            ->where('status', Delivery::STATUS_DELIVERED)
            ->get();

        $durations = [];
        foreach ($delivered as $d) {
            $started = $d->histories->firstWhere('status', Delivery::STATUS_ON_DELIVERY);
            $finished = $d->histories->firstWhere('status', Delivery::STATUS_DELIVERED);
            if ($started && $finished && $finished->created_at->gt($started->created_at)) {
                $durations[] = max(1, (int) round($started->created_at->diffInMinutes($finished->created_at) / 60));
            }
        }

        if ($durations === []) {
            return 3;
        }

        return max(1, (int) round(array_sum($durations) / count($durations)));
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function askLlmOrFallback(string $systemPrompt, string $question, array $contextData, string $fallback): array
    {
        $preferred = config('services.ai.provider', 'auto');
        $geminiKey = config('services.gemini.key');
        $openaiKey = config('services.openai.key');

        if ($preferred === 'local') {
            return [$fallback, 'local'];
        }

        $contextJson = json_encode($contextData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $fullPrompt = "{$systemPrompt}\n\nDATA DATABASE DELIVERA:\n{$contextJson}\n\nPERTANYAAN/PERMINTAAN PENGGUNA:\n{$question}";

        if (($preferred === 'gemini' || ($preferred === 'auto' && ! empty($geminiKey))) && ! empty($geminiKey)) {
            $response = $this->callGemini($geminiKey, config('services.gemini.model', 'gemini-2.5-flash'), $fullPrompt);
            if ($response !== null) {
                return [$response, 'gemini'];
            }
        }

        if (($preferred === 'openai' || ($preferred === 'auto' && ! empty($openaiKey))) && ! empty($openaiKey)) {
            $response = $this->callOpenAi($openaiKey, config('services.openai.model', 'gpt-4o-mini'), $systemPrompt, $question, $contextJson);
            if ($response !== null) {
                return [$response, 'openai'];
            }
        }

        return [$fallback, 'local'];
    }

    private function callGemini(string $apiKey, string $model, string $prompt): ?string
    {
        try {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
            $res = Http::timeout(12)->post($url, [
                'contents' => [
                    ['parts' => [['text' => $prompt]]],
                ],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'maxOutputTokens' => 600,
                ],
            ]);

            if ($res->successful()) {
                $text = data_get($res->json(), 'candidates.0.content.parts.0.text');
                if (is_string($text) && trim($text) !== '') {
                    return trim($text);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('DELIVERA Gemini fallback triggered: '.$e->getMessage());
        }

        return null;
    }

    private function callOpenAi(string $apiKey, string $model, string $systemPrompt, string $question, string $contextJson): ?string
    {
        try {
            $res = Http::timeout(12)
                ->withToken($apiKey)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.2,
                    'max_tokens' => 600,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt."\n\nDATA DATABASE DELIVERA:\n".$contextJson],
                        ['role' => 'user', 'content' => $question],
                    ],
                ]);

            if ($res->successful()) {
                $text = data_get($res->json(), 'choices.0.message.content');
                if (is_string($text) && trim($text) !== '') {
                    return trim($text);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('DELIVERA OpenAI fallback triggered: '.$e->getMessage());
        }

        return null;
    }
}
