@extends('layouts.app')

@section('title', 'Tambah Produk')
@section('page_title', 'Tambah Produk Baru')
@section('page_subtitle', 'Tambahkan item barang baru ke katalog pemesanan DELIVERA')

@section('content')
<div class="card" style="max-width: 680px;">
    <form method="POST" action="{{ route('admin.products.store') }}">
        @csrf
        <div class="form-group">
            <label class="form-label">Nama Produk / Barang</label>
            <input type="text" name="product_name" value="{{ old('product_name') }}" class="form-control" placeholder="Contoh: Bata Ringan Hebel" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Satuan</label>
                <input type="text" name="unit" value="{{ old('unit') }}" class="form-control" placeholder="sak / dus / m3 / batang" required>
            </div>
            <div class="form-group">
                <label class="form-label">Harga Satuan (Rp)</label>
                <input type="number" name="price" value="{{ old('price', 0) }}" min="0" step="100" class="form-control" required>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Deskripsi (Opsional)</label>
            <textarea name="description" rows="2" class="form-control">{{ old('description') }}</textarea>
        </div>
        <div class="form-group">
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" name="is_active" value="1" checked>
                <span>Produk aktif dan tersedia untuk dipesan</span>
            </label>
        </div>
        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary">Simpan Produk</button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
@endsection
