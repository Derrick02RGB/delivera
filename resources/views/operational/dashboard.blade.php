@extends('layouts.app')

@section('title', 'Operational Dashboard')
@section('page_title', 'Dashboard Staff Operasional')
@section('page_subtitle', 'Atur jadwal pengiriman, tugaskan supir & pantau armada secara real-time')

@section('content')
<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Siap Dijadwalkan</div>
            <div class="kpi-value">{{ $readyToScheduleCount }}</div>
            <div class="kpi-note">Pesanan sudah dikonfirmasi</div>
        </div>
        <div class="kpi-icon kpi-warning"><x-icon name="orders" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Jadwal Hari Ini</div>
            <div class="kpi-value">{{ $todayDeliveriesCount }}</div>
            <div class="kpi-note">Pengiriman terjadwal</div>
        </div>
        <div class="kpi-icon kpi-blue"><x-icon name="truck" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Dalam Perjalanan</div>
            <div class="kpi-value">{{ $onDeliveryCount }}</div>
            <div class="kpi-note">{{ $delayedCount }} tertunda</div>
        </div>
        <div class="kpi-icon kpi-purple"><x-icon name="map" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Supir &amp; Armada Siap</div>
            <div class="kpi-value">{{ $availableDrivers }} / {{ $availableVehicles }}</div>
            <div class="kpi-note">Supir / Kendaraan tersedia</div>
        </div>
        <div class="kpi-icon kpi-success"><x-icon name="users" /></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pesanan Masuk Siap Kirim</h2>
                <p class="card-subtitle">Hanya pesanan yang sudah dikonfirmasi Admin yang dapat dijadwalkan</p>
            </div>
            <a href="{{ route('operational.incoming') }}" class="btn btn-outline btn-sm">Semua</a>
        </div>

        @forelse($incomingOrders as $order)
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 12px; border: 1px solid var(--border); border-radius: 12px; margin-bottom: 10px;">
                <div>
                    <strong style="color: var(--navy);">{{ $order->order_code }} — {{ $order->customer?->company_name }}</strong>
                    <div style="font-size: 12.5px;">{{ $order->item_summary }}</div>
                    <div style="font-size: 12px; color: var(--text-muted);">{{ $order->delivery_address }}</div>
                </div>
                <a href="{{ route('operational.deliveries.create', $order) }}" class="btn btn-primary btn-sm" style="white-space: nowrap;">
                    Jadwalkan
                </a>
            </div>
        @empty
            <p style="color: var(--text-muted);">Belum ada pesanan baru menunggu penjadwalan.</p>
        @endforelse
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pengiriman Aktif</h2>
                <p class="card-subtitle">Pantau armada yang sedang bertugas</p>
            </div>
            <a href="{{ route('operational.tracking') }}" class="btn btn-outline btn-sm">Tracking</a>
        </div>

        @forelse($activeDeliveries as $del)
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 12px; border: 1px solid var(--border); border-radius: 12px; margin-bottom: 10px;">
                <div>
                    <strong style="color: var(--navy);">{{ $del->delivery_code }} ({{ $del->order?->order_code }})</strong>
                    <div style="font-size: 12.5px;">Supir: {{ $del->driver?->user?->name ?? '-' }} • {{ $del->vehicle?->vehicle_number ?? '-' }}</div>
                    <div style="font-size: 12px; color: var(--text-muted);">Jadwal: {{ $del->delivery_date?->format('d/m/Y') }}</div>
                </div>
                <div style="text-align: right;">
                    <span class="badge {{ $del->status_badge }}">{{ $del->status_label }}</span><br>
                    <a href="{{ route('operational.deliveries.edit', $del) }}" style="font-size: 12px;">Ubah Jadwal</a>
                </div>
            </div>
        @empty
            <p style="color: var(--text-muted);">Belum ada pengiriman aktif saat ini.</p>
        @endforelse
    </div>
</div>
@endsection
