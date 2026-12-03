@extends('layouts.app')

@section('title', 'AI Delivery Assistant')
@section('page_title', 'AI Delivery Recommendation')
@section('page_subtitle', 'Rekomendasi jadwal pengiriman, armada sesuai kapasitas & estimasi kedatangan')

@php
    $askRoute = auth()->user()->role === 'manager' ? route('manager.ai.ask') : route('operational.ai.ask');
    $activeAnalysis = session('ai_analysis', $analysis);
@endphp

@section('content')
<div class="ai-banner">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
        <div>
            <h2 style="margin: 0 0 4px; font-size: 20px;">AI Delivery Assistant — DELIVERA</h2>
            <p style="margin: 0; opacity: 0.9; font-size: 13.5px;">
                Menganalisis pesanan terkonfirmasi, kapasitas kendaraan, jadwal supir, dan rata-rata durasi historis (<strong>±{{ $activeAnalysis['avg_historical_hours'] ?? $analysis['avg_historical_hours'] }} jam</strong>).
            </p>
        </div>
        <span id="aiEngineBadge" class="badge" style="background: rgba(255,255,255,0.2); color: #fff;">
            Engine: {{ strtoupper($activeAnalysis['provider']) }}
        </span>
    </div>
</div>

<div class="grid-main-side">
    <div>
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Hasil Analisis &amp; Rekomendasi Otomatis</h2>
                    <p class="card-subtitle">Estimasi kedatangan diberi label perkiraan berdasarkan data historis yang tersedia.</p>
                </div>
            </div>

            <div id="aiRecommendationOutput" style="background: var(--bg); padding: 16px; border-radius: 12px; border: 1px solid var(--border);">
                <x-ai-text :text="$activeAnalysis['answer']" />
            </div>

            <form id="aiOperationalForm" method="POST" action="{{ $askRoute }}" style="margin-top: 16px; display: flex; gap: 10px;">
                @csrf
                <input type="text" name="question" id="operationalQuestion" class="form-control" placeholder="Tanyakan rekomendasi khusus, misal: Prioritas kirim ke Batu Ampar besok pagi...">
                <button type="submit" id="operationalAskBtn" class="btn btn-purple" style="white-space: nowrap;">Analisis Ulang AI</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Daftar Rekomendasi Jadwal Per Pesanan</h2>
            </div>
            @forelse($activeAnalysis['recommendations'] as $rec)
                <div style="padding: 14px; border: 1px solid var(--border); border-radius: 12px; margin-bottom: 12px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                        <div>
                            <strong style="color: var(--navy); font-size: 15px;">{{ $rec['order_code'] }} — {{ $rec['customer'] }}</strong>
                            <div style="font-size: 12.5px; color: var(--text-muted);">{{ $rec['items'] }} • {{ $rec['address'] }}</div>
                        </div>
                        @if(auth()->user()->role === 'operational')
                            @php
                                $orderModel = \App\Models\Order::where('order_code', $rec['order_code'])->first();
                            @endphp
                            @if($orderModel)
                                <a href="{{ route('operational.deliveries.create', $orderModel) }}" class="btn btn-primary btn-sm">
                                    Jadwalkan Sekarang →
                                </a>
                            @endif
                        @endif
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--border); font-size: 12.5px;">
                        <div><strong>Jadwal Disarankan:</strong><br>{{ $rec['suggested_date'] }} ({{ $rec['suggested_slot'] }})</div>
                        <div><strong>Armada Cocok:</strong><br>{{ $rec['recommended_vehicle'] }}</div>
                        <div><strong>Supir Disarankan:</strong><br>{{ $rec['recommended_driver'] }}</div>
                    </div>
                    <div style="margin-top: 8px; font-size: 12px; color: var(--purple); font-weight: 600;">
                        {{ $rec['estimated_arrival_label'] }}
                    </div>
                </div>
            @empty
                <p style="color: var(--text-muted);">Semua pesanan terkonfirmasi sudah memiliki jadwal pengiriman.</p>
            @endforelse
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Riwayat Konsultasi AI</h2>
        </div>
        @forelse($history as $conv)
            <div style="padding: 10px 0; border-bottom: 1px solid #F1F5F9;">
                <div style="font-weight: 600; color: var(--navy); font-size: 13px;">{{ $conv->question }}</div>
                <div style="font-size: 12.5px; color: var(--text-muted); margin-top: 4px;">
                    <x-ai-text :text="\Illuminate\Support\Str::limit($conv->answer, 200)" />
                </div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">{{ $conv->created_at->diffForHumans() }} • {{ strtoupper($conv->provider) }}</div>
            </div>
        @empty
            <p style="color: var(--text-muted);">Belum ada riwayat analisis.</p>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('aiOperationalForm');
    const output = document.getElementById('aiRecommendationOutput');
    const badge = document.getElementById('aiEngineBadge');
    const input = document.getElementById('operationalQuestion');
    const btn = document.getElementById('operationalAskBtn');

    if (!form || !output) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        btn.disabled = true;
        output.textContent = 'AI Delivery Assistant sedang menganalisis ulang jadwal & armada...';

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ question: input ? input.value : '' }),
            });
            const data = await res.json();
            output.innerHTML = window.renderDeliveraMarkdown(data.answer || 'Tidak ada respons.');
            if (badge && data.provider) {
                badge.textContent = 'Engine: ' + String(data.provider).toUpperCase();
            }
        } catch (err) {
            output.textContent = 'Gagal memanggil AI Assistant. Silakan coba lagi.';
        } finally {
            btn.disabled = false;
        }
    });
});
</script>
@endpush
