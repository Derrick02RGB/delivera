@extends('layouts.app')

@section('title', 'Laporan Pesanan & Pengiriman')
@section('page_title', 'Laporan & Rekapitulasi')
@section('page_subtitle', 'Analisis pesanan harian, pengiriman selesai, tertunda, dan ekspor CSV/PDF')

@php
    $rolePrefix = auth()->user()->role;
    $reportRoute = route($rolePrefix.'.reports.index');
    $exportRoute = route($rolePrefix.'.reports.export', request()->query());
@endphp

@section('content')
<div class="card no-print">
    <form method="GET" action="{{ $reportRoute }}" class="form-row" style="align-items: end;">
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $report['start_date'] }}" class="form-control">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $report['end_date'] }}" class="form-control">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Status Pesanan</label>
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                @foreach(\App\Models\Order::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($statusFilter === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="submit" class="btn btn-primary">Terapkan Filter</button>
            <a href="{{ $exportRoute }}" class="btn btn-success">Export Excel (CSV)</a>
            <button type="button" onclick="window.print()" class="btn btn-navy">Cetak / PDF</button>
        </div>
    </form>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Total Pesanan Periode</div>
            <div class="kpi-value">{{ $report['summary']['total_orders'] }}</div>
            <div class="kpi-note">{{ $report['start_date'] }} s/d {{ $report['end_date'] }}</div>
        </div>
        <div class="kpi-icon kpi-blue"><x-icon name="orders" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Pengiriman Selesai</div>
            <div class="kpi-value">{{ $report['summary']['completed_deliveries'] }}</div>
            <div class="kpi-note">Barang diterima pelanggan</div>
        </div>
        <div class="kpi-icon kpi-success"><x-icon name="check" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Pengiriman Tertunda</div>
            <div class="kpi-value">{{ $report['summary']['delayed_deliveries'] }}</div>
            <div class="kpi-note">Status tertunda / kendala</div>
        </div>
        <div class="kpi-icon kpi-warning"><x-icon name="clock" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Pesanan Dibatalkan</div>
            <div class="kpi-value">{{ $report['summary']['cancelled_orders'] }}</div>
            <div class="kpi-note">Tidak dilanjutkan</div>
        </div>
        <div class="kpi-icon kpi-danger"><x-icon name="box" /></div>
    </div>
</div>

@if(!empty($chartSeries['labels']))
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Grafik Tren Pesanan &amp; Pengiriman Selesai</h2>
                <p class="card-subtitle">
                    <span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:#3478D4;"></span> Total Pesanan
                    &nbsp;&nbsp;
                    <span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:#8B78E6;"></span> Selesai Diterima
                </p>
            </div>
        </div>
        <canvas data-chart="orders"
                data-labels='@json($chartSeries['labels'])'
                data-totals='@json($chartSeries['totals'])'
                data-delivered='@json($chartSeries['delivered'])'></canvas>
    </div>
@endif

<div class="grid-main-side">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Rekap Pesanan Periode Terpilih</h2>
                <p class="card-subtitle">Total Nilai Transaksi Aktif: <strong>Rp {{ number_format($report['summary']['total_value'], 0, ',', '.') }}</strong></p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Barang</th>
                        <th>Pengiriman</th>
                        <th>Nilai</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['orders'] as $order)
                        <tr>
                            <td><strong>{{ $order->order_code }}</strong></td>
                            <td>{{ $order->order_date?->format('d/m/Y') }}</td>
                            <td>{{ $order->customer?->company_name }}</td>
                            <td>{{ $order->item_summary }}</td>
                            <td>
                                @if($order->delivery)
                                    {{ $order->delivery->delivery_code }}<br>
                                    <small style="color: var(--text-muted);">{{ $order->delivery->driver?->user?->name ?? '-' }}</small>
                                @else
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </td>
                            <td>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                            <td><span class="badge {{ $order->status_badge }}">{{ $order->status_label }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align: center; color: var(--text-muted);">Tidak ada data pada rentang tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Rekap Harian</h2>
        </div>
        @forelse($report['daily_breakdown'] as $day)
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #F1F5F9;">
                <div>
                    <strong>{{ \Carbon\Carbon::parse($day['date'])->translatedFormat('d M Y') }}</strong>
                    <div style="font-size: 12px; color: var(--text-muted);">
                        {{ $day['count'] }} pesanan • {{ $day['delivered'] }} selesai • {{ $day['cancelled'] }} batal
                    </div>
                </div>
                <strong style="color: var(--navy);">Rp {{ number_format($day['amount'], 0, ',', '.') }}</strong>
            </div>
        @empty
            <p style="color: var(--text-muted);">Belum ada ringkasan harian.</p>
        @endforelse
    </div>
</div>
@endsection
