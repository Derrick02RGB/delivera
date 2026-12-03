@extends('layouts.app')

@section('title', 'Pesanan Saya')
@section('page_title', 'Riwayat Pesanan Saya')
@section('page_subtitle', 'Daftar seluruh pesanan milik '.$customer->company_name)

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Pesanan Saya</h2>
        </div>
        <a href="{{ route('customer.orders.create') }}" class="btn btn-primary">+ Buat Pesanan Baru</a>
    </div>

    <form method="GET" action="{{ route('customer.orders.index') }}" class="form-row" style="margin-bottom: 16px; align-items: end;">
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Cari Nomor Pesanan</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="ORD-0001">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                @foreach(\App\Models\Order::STATUSES as $k => $lbl)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-navy">Filter</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID Pesanan</th>
                    <th>Tanggal</th>
                    <th>Barang</th>
                    <th>Total</th>
                    <th>Pengiriman</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td><strong>{{ $order->order_code }}</strong></td>
                        <td>{{ $order->order_date?->format('d/m/Y') }}</td>
                        <td>{{ $order->item_summary }}</td>
                        <td>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                        <td>
                            @if($order->delivery)
                                {{ $order->delivery->delivery_date?->format('d/m/Y') }}<br>
                                <small style="color: var(--text-muted);">{{ $order->delivery->driver?->user?->name ?? '-' }}</small>
                            @else
                                <span style="color: var(--text-muted);">Menunggu jadwal</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $order->status_badge }}">{{ $order->status_label }}</span>
                            @if($order->status === 'delivered')
                                <div style="font-size: 11px; margin-top: 3px; color: {{ $order->customer_confirmed_at ? 'var(--success)' : 'var(--warning)' }};">
                                    {{ $order->customer_confirmed_at ? '✓ Sudah Dikonfirmasi' : 'Perlu Konfirmasi Terima' }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <a href="{{ route('customer.orders.show', $order) }}" class="btn btn-outline btn-sm">Detail</a>
                                <a href="{{ route('customer.tracking', ['order' => $order->order_code]) }}" class="btn btn-primary btn-sm">Lacak</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;color:var(--text-muted);">Anda belum memiliki pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $orders->links() }}</div>
</div>
@endsection
