@extends('layouts.app')

@section('title', 'Driver Dashboard')
@section('page_title', 'Dashboard Supir / Kurir')
@section('page_subtitle', 'Daftar tugas hari ini & pembaruan status pengiriman dari lapangan')

@section('content')
<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Tugas Aktif Saya</div>
            <div class="kpi-value">{{ $activeCount }}</div>
            <div class="kpi-note">Pengiriman yang perlu diselesaikan</div>
        </div>
        <div class="kpi-icon kpi-blue"><x-icon name="truck" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Pengiriman Selesai</div>
            <div class="kpi-value">{{ $completedCount }}</div>
            <div class="kpi-note">Total barang berhasil dikirim</div>
        </div>
        <div class="kpi-icon kpi-success"><x-icon name="check" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Kendaraan Utama</div>
            <div class="kpi-value" style="font-size: 18px; margin-top: 10px;">
                {{ $driver?->vehicle?->vehicle_number ?? 'Belum Ditentukan' }}
            </div>
            <div class="kpi-note">{{ $driver?->vehicle?->vehicle_type ?? 'Cek jadwal operasional' }}</div>
        </div>
        <div class="kpi-icon kpi-purple"><x-icon name="box" /></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Tugas Pengiriman Aktif</h2>
            <p class="card-subtitle">Dioptimalkan untuk tampilan HP di lapangan</p>
        </div>
        <a href="{{ route('driver.deliveries.index') }}" class="btn btn-outline btn-sm">Semua Tugas</a>
    </div>

    @forelse($todayDeliveries as $del)
        <div style="border: 1px solid var(--border); border-radius: 14px; padding: 16px; margin-bottom: 14px; background: #FAFBFD;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; flex-wrap: wrap;">
                <div>
                    <span class="badge {{ $del->status_badge }}">{{ $del->status_label }}</span>
                    <h3 style="margin: 8px 0 4px; color: var(--navy); font-size: 16px;">
                        {{ $del->delivery_code }} • {{ $del->order?->customer?->company_name }}
                    </h3>
                    <div style="font-size: 13px; color: var(--text-muted);">
                        Kode Pesanan: <strong>{{ $del->order?->order_code }}</strong> • Jadwal: {{ $del->delivery_date?->translatedFormat('d M Y') }}
                    </div>
                </div>
                <a href="{{ route('driver.deliveries.show', $del) }}" class="btn btn-primary">Buka Detail &amp; Aksi</a>
            </div>

            <div style="margin-top: 12px; padding-top: 12px; border-top: 1px dashed var(--border); font-size: 13.5px;">
                <div><strong>Alamat:</strong> {{ $del->order?->delivery_address }}</div>
                <div><strong>Muatan:</strong> {{ $del->order?->item_summary }} ({{ $del->order?->total_quantity }} unit)</div>
                <div><strong>Telp Pelanggan:</strong> <a href="tel:{{ $del->order?->customer?->phone }}">{{ $del->order?->customer?->phone }}</a></div>
            </div>

            <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px;">
                @if(in_array($del->status, ['scheduled', 'preparing', 'delayed']))
                    <form method="POST" action="{{ route('driver.deliveries.status', $del) }}">
                        @csrf
                        <input type="hidden" name="status" value="on_delivery">
                        <button type="submit" class="btn btn-navy btn-sm">🚚 Mulai Pengiriman</button>
                    </form>
                @endif
                @if($del->status === 'on_delivery')
                    <a href="{{ route('driver.deliveries.show', $del) }}#upload-proof" class="btn btn-success btn-sm">
                        <x-icon name="camera" :size="15" /> Upload Bukti &amp; Selesaikan
                    </a>
                @endif
            </div>
        </div>
    @empty
        <p style="color: var(--text-muted); text-align: center; padding: 24px 0;">Tidak ada tugas pengiriman aktif hari ini.</p>
    @endforelse
</div>
@endsection
