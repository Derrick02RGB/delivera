@extends('layouts.app')

@section('title', 'Customer Dashboard')
@section('page_title', 'Dashboard Pelanggan')
@section('page_subtitle', 'Selamat datang, '.$customer->company_name.' — Pantau pesanan & pengiriman Anda kapan saja')

@section('content')
<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Total Pesanan Saya</div>
            <div class="kpi-value">{{ $summary['total'] }}</div>
            <div class="kpi-note">Riwayat pemesanan Anda</div>
        </div>
        <div class="kpi-icon kpi-blue"><x-icon name="orders" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Pesanan Aktif</div>
            <div class="kpi-value">{{ $summary['active'] }}</div>
            <div class="kpi-note">Sedang diproses / dikirim</div>
        </div>
        <div class="kpi-icon kpi-warning"><x-icon name="clock" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Dalam Perjalanan</div>
            <div class="kpi-value">{{ $summary['on_delivery'] }}</div>
            <div class="kpi-note">Sedang diantar supir</div>
        </div>
        <div class="kpi-icon kpi-purple"><x-icon name="truck" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Selesai Diterima</div>
            <div class="kpi-value">{{ $summary['delivered'] }}</div>
            <div class="kpi-note">Sudah diterima</div>
        </div>
        <div class="kpi-icon kpi-success"><x-icon name="check" /></div>
    </div>
</div>

@if($activeOrder)
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Status Terkini: {{ $activeOrder->order_code }}</h2>
                <p class="card-subtitle">{{ $activeOrder->item_summary }}</p>
            </div>
            <div style="display: flex; gap: 8px;">
                <span class="badge {{ $activeOrder->status_badge }}">{{ $activeOrder->status_label }}</span>
                <a href="{{ route('customer.tracking', ['order' => $activeOrder->order_code]) }}" class="btn btn-primary btn-sm">Lacak Detail</a>
            </div>
        </div>
        <x-tracking-stepper :order="$activeOrder" />

        @if($activeOrder->delivery)
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; padding: 12px; background: var(--bg); border-radius: 12px; font-size: 13px;">
                <div><strong>Jadwal Kirim:</strong><br>{{ $activeOrder->delivery->delivery_date?->translatedFormat('d F Y') }}</div>
                <div><strong>Estimasi Tiba:</strong><br>{{ $activeOrder->delivery->estimated_arrival?->translatedFormat('d M Y H:i') ?? 'Menunggu pembaruan' }}</div>
                <div><strong>Supir &amp; Armada:</strong><br>{{ $activeOrder->delivery->driver?->user?->name ?? '-' }} ({{ $activeOrder->delivery->vehicle?->vehicle_number ?? '-' }})</div>
            </div>
        @endif
    </div>
@endif

<div class="grid-main-side">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Pesanan Terbaru Saya</h2>
            <a href="{{ route('customer.orders.create') }}" class="btn btn-primary btn-sm">+ Buat Pesanan</a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Barang</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentOrders as $order)
                        <tr>
                            <td><strong>{{ $order->order_code }}</strong></td>
                            <td>{{ $order->item_summary }}</td>
                            <td>{{ $order->order_date?->format('d/m/Y') }}</td>
                            <td><span class="badge {{ $order->status_badge }}">{{ $order->status_label }}</span></td>
                            <td><a href="{{ route('customer.orders.show', $order) }}" class="btn btn-outline btn-sm">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align:center;color:var(--text-muted);">Belum ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="background: linear-gradient(160deg, var(--navy) 0%, #24529D 100%); color: #fff;">
        <h2 style="margin: 0 0 8px; font-size: 18px;">Tanya AI Chatbot DELIVERA</h2>
        <p style="opacity: 0.88; font-size: 13.5px; margin-bottom: 18px;">
            Tidak perlu menunggu balasan admin. Tanyakan status pesanan, jadwal kirim, atau nama supir langsung kepada AI Assistant yang terhubung ke database pesanan Anda.
        </p>
        <a href="{{ route('customer.ai.index') }}" class="btn btn-purple" style="width: 100%;">
            <x-icon name="ai" :size="16" /> Buka AI Chatbot Sekarang
        </a>
    </div>
</div>
@endsection
