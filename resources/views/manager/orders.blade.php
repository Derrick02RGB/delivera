@extends('layouts.app')

@section('title', 'Monitoring Pesanan')
@section('page_title', 'Monitoring Seluruh Pesanan')
@section('page_subtitle', 'Tampilan eksekutif daftar pesanan & status pengiriman')

@section('content')
<div class="card">
    <form method="GET" action="{{ route('manager.orders') }}" class="form-row" style="margin-bottom: 16px; align-items: end;">
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Cari Kode / Pelanggan</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="ORD-0001 / PT Maju Jaya">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">Semua</option>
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
                    <th>Pelanggan</th>
                    <th>Barang</th>
                    <th>Tanggal</th>
                    <th>Pengiriman</th>
                    <th>Nilai</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td><strong>{{ $order->order_code }}</strong></td>
                        <td>{{ $order->customer?->company_name }}</td>
                        <td>{{ $order->item_summary }}</td>
                        <td>{{ $order->order_date?->format('d/m/Y') }}</td>
                        <td>{{ $order->delivery ? $order->delivery->delivery_code.' ('.($order->delivery->driver?->user?->name ?? '-').')' : '-' }}</td>
                        <td>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                        <td><span class="badge {{ $order->status_badge }}">{{ $order->status_label }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;color:var(--text-muted);">Tidak ada pesanan ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $orders->links() }}</div>
</div>
@endsection
