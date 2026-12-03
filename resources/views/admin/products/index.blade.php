@extends('layouts.app')

@section('title', 'Data Produk')
@section('page_title', 'Manajemen Produk & Barang')
@section('page_subtitle', 'Kelola daftar produk, satuan, harga, dan ketersediaan untuk pemesanan')

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Daftar Produk DELIVERA</h2>
        </div>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">+ Tambah Produk</a>
    </div>

    <form method="GET" action="{{ route('admin.products.index') }}" style="display: flex; gap: 10px; margin-bottom: 16px; max-width: 440px;">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama produk atau satuan...">
        <button type="submit" class="btn btn-navy">Cari</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama Produk</th>
                    <th>Satuan</th>
                    <th>Harga Satuan</th>
                    <th>Status</th>
                    <th>Dipakai Pesanan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td>
                            <strong>{{ $product->product_name }}</strong>
                            @if($product->description)
                                <div style="font-size: 12px; color: var(--text-muted);">{{ \Illuminate\Support\Str::limit($product->description, 70) }}</div>
                            @endif
                        </td>
                        <td>{{ $product->unit }}</td>
                        <td><strong>Rp {{ number_format((float) $product->price, 0, ',', '.') }}</strong></td>
                        <td>
                            <span class="badge {{ $product->is_active ? 'badge-success' : 'badge-secondary' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>{{ $product->order_items_count }} item</td>
                        <td>
                            <div style="display: flex; gap: 6px;">
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline btn-sm">Edit</a>
                                @if($product->order_items_count === 0)
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Hapus produk {{ $product->product_name }} secara permanen?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline btn-sm" style="color: var(--danger);">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);">Belum ada produk terdaftar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $products->links() }}</div>
</div>
@endsection
