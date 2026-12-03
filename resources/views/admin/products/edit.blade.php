@extends('layouts.app')

@section('title', 'Edit Produk')
@section('page_title', 'Edit Produk: '.$product->product_name)
@section('page_subtitle', 'Perbarui nama, satuan, harga, atau status aktif produk')

@section('content')
<div class="card" style="max-width: 680px;">
    <form method="POST" action="{{ route('admin.products.update', $product) }}">
        @csrf
        @method('PUT')
        <div class="form-group">
            <label class="form-label">Nama Produk / Barang</label>
            <input type="text" name="product_name" value="{{ old('product_name', $product->product_name) }}" class="form-control" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Satuan</label>
                <input type="text" name="unit" value="{{ old('unit', $product->unit) }}" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Harga Satuan (Rp)</label>
                <input type="number" name="price" value="{{ old('price', (float) $product->price) }}" min="0" step="100" class="form-control" required>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Deskripsi (Opsional)</label>
            <textarea name="description" rows="2" class="form-control">{{ old('description', $product->description) }}</textarea>
        </div>
        <div class="form-group">
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))>
                <span>Produk aktif dan tersedia untuk dipesan</span>
            </label>
        </div>
        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
@endsection
