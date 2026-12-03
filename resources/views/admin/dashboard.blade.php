@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('page_title', 'Admin Dashboard')
@section('page_subtitle', 'Ringkasan pesanan, grafik harian, notifikasi & aktivitas pengiriman')

@section('content')
<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Total Pesanan</div>
            <div class="kpi-value">{{ $counts['total'] }}</div>
            <div class="kpi-note">Seluruh pesanan tercatat</div>
        </div>
        <div class="kpi-icon kpi-blue"><x-icon name="orders" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Menunggu Proses</div>
            <div class="kpi-value">{{ $counts['waiting_process'] }}</div>
            <div class="kpi-note">{{ $counts['pending'] }} belum dikonfirmasi</div>
        </div>
        <div class="kpi-icon kpi-warning"><x-icon name="clock" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Sedang Dikirim</div>
            <div class="kpi-value">{{ $counts['on_delivery'] }}</div>
            <div class="kpi-note">Dalam perjalanan supir</div>
        </div>
        <div class="kpi-icon kpi-purple"><x-icon name="truck" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Selesai</div>
            <div class="kpi-value">{{ $counts['delivered'] }}</div>
            <div class="kpi-note">Barang sudah diterima</div>
        </div>
        <div class="kpi-icon kpi-success"><x-icon name="check" /></div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Dibatalkan</div>
            <div class="kpi-value">{{ $counts['cancelled'] }}</div>
            <div class="kpi-note">Pesanan tidak diproses</div>
        </div>
        <div class="kpi-icon kpi-danger"><x-icon name="box" /></div>
    </div>
</div>

<div class="grid-main-side">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Grafik Pesanan Harian (7 Hari Terakhir)</h2>
                <p class="card-subtitle">
                    <span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:#3478D4;"></span> Total Pesanan
                    &nbsp;&nbsp;
                    <span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:#8B78E6;"></span> Selesai Diterima
                </p>
            </div>
            <a href="{{ route('admin.orders.create') }}" class="btn btn-primary btn-sm">+ Tambah Pesanan</a>
        </div>
        <canvas data-chart="orders"
                data-labels='@json($chartSeries['labels'])'
                data-totals='@json($chartSeries['totals'])'
                data-delivered='@json($chartSeries['delivered'])'></canvas>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Notifikasi Pesanan Baru</h2>
                <p class="card-subtitle">Aktivitas sistem terbaru</p>
            </div>
            <a href="{{ route('notifications.index') }}" class="btn btn-outline btn-sm">Semua</a>
        </div>

        @forelse($notifications as $notif)
            <div style="padding: 10px 12px; border-radius: 10px; border: 1px solid var(--border); margin-bottom: 10px; background: {{ $notif->is_read ? '#fff' : '#F0F6FF' }};">
                <div style="font-weight: 700; font-size: 13px; color: var(--navy);">{{ $notif->title }}</div>
                <div style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">{{ $notif->message }}</div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">{{ $notif->created_at->diffForHumans() }}</div>
            </div>
        @empty
            <p style="color: var(--text-muted);">Belum ada notifikasi baru.</p>
        @endforelse
    </div>
</div>

<div class="grid-main-side">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Daftar Pesanan Terbaru</h2>
                <p class="card-subtitle">Pantau pesanan masuk agar tidak ada yang terlewat</p>
            </div>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Pelanggan</th>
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
                            <td>{{ $order->customer?->company_name }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($order->item_summary, 34) }}</td>
                            <td>{{ $order->order_date?->format('d/m/Y') }}</td>
                            <td><span class="badge {{ $order->status_badge }}">{{ $order->status_label }}</span></td>
                            <td>
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center;color:var(--text-muted);">Belum ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Ringkasan Aktivitas Pengiriman</h2>
                <p class="card-subtitle">Log pembaruan supir &amp; operasional</p>
            </div>
        </div>
        <div class="timeline">
            @forelse($recentActivities as $act)
                <div class="timeline-item">
                    <div style="font-weight: 700; font-size: 13px; color: var(--navy);">
                        {{ $act->delivery?->order?->order_code ?? $act->delivery?->delivery_code }} • {{ $act->status_label }}
                    </div>
                    <div style="font-size: 12.5px; color: var(--text);">{{ $act->description }}</div>
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">
                        {{ $act->updater?->name }} • {{ $act->created_at?->translatedFormat('d M Y H:i') }}
                    </div>
                </div>
            @empty
                <p style="color: var(--text-muted);">Belum ada aktivitas pengiriman.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
