@extends('layouts.app')

@section('title', 'Manager Dashboard')
@section('page_title', 'Dashboard Manajer')
@section('page_subtitle', 'Pemantauan kinerja pengiriman, penyelesaian pesanan & performa armada')

@section('content')
<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Total Pesanan</div>
            <div class="kpi-value">{{ $counts['total'] }}</div>
            <div class="kpi-note">Nilai: Rp {{ number_format($counts['total_revenue'], 0, ',', '.') }}</div>
        </div>
        <div class="kpi-icon kpi-blue"><x-icon name="orders" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Tingkat Penyelesaian</div>
            <div class="kpi-value">{{ $completionRate }}%</div>
            <div class="kpi-note">{{ $counts['delivered'] }} pesanan diterima</div>
        </div>
        <div class="kpi-icon kpi-success"><x-icon name="check" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Sedang Berjalan</div>
            <div class="kpi-value">{{ $counts['on_delivery'] + $counts['preparing'] }}</div>
            <div class="kpi-note">{{ $counts['delayed_deliveries'] }} pengiriman tertunda</div>
        </div>
        <div class="kpi-icon kpi-purple"><x-icon name="truck" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Dibatalkan</div>
            <div class="kpi-value">{{ $counts['cancelled'] }}</div>
            <div class="kpi-note">Pesanan dibatalkan</div>
        </div>
        <div class="kpi-icon kpi-danger"><x-icon name="box" /></div>
    </div>
</div>

<div class="grid-main-side">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Tren Pesanan &amp; Penyelesaian (7 Hari)</h2>
                <p class="card-subtitle">Biru: Total Pesanan | Ungu: Barang Diterima</p>
            </div>
            <a href="{{ route('manager.reports.index') }}" class="btn btn-primary btn-sm">Buka Laporan Lengkap</a>
        </div>
        <canvas data-chart="orders"
                data-labels='@json($chartSeries['labels'])'
                data-totals='@json($chartSeries['totals'])'
                data-delivered='@json($chartSeries['delivered'])'></canvas>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Kinerja Supir / Kurir</h2>
        </div>
        @foreach($driverStats as $d)
            <div style="padding: 10px 0; border-bottom: 1px solid #F1F5F9;">
                <div style="display: flex; justify-content: space-between;">
                    <strong>{{ $d->user?->name }}</strong>
                    <span class="badge badge-success">{{ $d->completed_count }} selesai</span>
                </div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 3px;">
                    Aktif: {{ $d->active_count }} • Tertunda: {{ $d->delayed_count }}
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Pesanan Terbaru</h2>
        <a href="{{ route('manager.orders') }}" class="btn btn-outline btn-sm">Semua Pesanan</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Supir</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentOrders as $order)
                    <tr>
                        <td><strong>{{ $order->order_code }}</strong></td>
                        <td>{{ $order->customer?->company_name }}</td>
                        <td>{{ $order->order_date?->format('d/m/Y') }}</td>
                        <td>{{ $order->delivery?->driver?->user?->name ?? '-' }}</td>
                        <td>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                        <td><span class="badge {{ $order->status_badge }}">{{ $order->status_label }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
