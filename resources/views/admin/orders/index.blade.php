@extends('layouts.app')

@section('title', 'Data Pesanan')
@section('page_title', 'Manajemen Pesanan')
@section('page_subtitle', 'Pencatatan terpusat agar tidak ada pesanan pelanggan yang terlewat')

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Daftar Seluruh Pesanan</h2>
            <p class="card-subtitle">Cari berdasarkan ID pesanan/pelanggan, atau filter status &amp; tanggal</p>
        </div>
        <a href="{{ route('admin.orders.create') }}" class="btn btn-primary">+ Tambah Pesanan</a>
    </div>

    <form method="GET" action="{{ route('admin.orders.index') }}" class="form-row" style="margin-bottom: 18px; align-items: end;">
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Cari ID / Pelanggan / Alamat</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="ORD-0001 atau PT Maju Jaya">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                @foreach(\App\Models\Order::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Dari Tanggal</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Sampai Tanggal</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="submit" class="btn btn-navy">Filter</button>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline">Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Produk &amp; Jumlah</th>
                    <th>Alamat</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td><strong>{{ $order->order_code }}</strong></td>
                        <td>
                            <strong>{{ $order->customer?->company_name }}</strong><br>
                            <small style="color: var(--text-muted);">{{ $order->customer?->phone }}</small>
                        </td>
                        <td>{{ $order->item_summary }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($order->delivery_address, 34) }}</td>
                        <td>{{ $order->order_date?->format('d/m/Y') }}</td>
                        <td><strong>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong></td>
                        <td>
                            <span class="badge {{ $order->status_badge }}">{{ $order->status_label }}</span>
                            @if($order->status === 'delivered')
                                <div style="font-size: 11px; margin-top: 3px; color: {{ $order->customer_confirmed_at ? 'var(--success)' : 'var(--text-muted)' }};">
                                    {{ $order->customer_confirmed_at ? '✓ Dikonfirmasi Pelanggan' : 'Menunggu Konfirmasi Pelanggan' }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline btn-sm">Detail</a>
                                @if($order->status === 'pending')
                                    <form method="POST" action="{{ route('admin.orders.confirm', $order) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-sm">Konfirmasi</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.orders.invoice', $order) }}" class="btn btn-outline btn-sm">Invoice</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:24px;">Tidak ada pesanan yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">{{ $orders->links() }}</div>
</div>
@endsection
