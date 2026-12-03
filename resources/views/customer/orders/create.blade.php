@extends('layouts.app')

@section('title', 'Buat Pesanan')
@section('page_title', 'Buat Pesanan Baru')
@section('page_subtitle', 'Pesan barang langsung untuk '.$customer->company_name)

@section('content')
<div class="card" style="max-width: 880px;">
    <form method="POST" action="{{ route('customer.orders.store') }}">
        @csrf

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Perusahaan / Penerima</label>
                <input type="text" class="form-control" value="{{ $customer->company_name }}" disabled>
            </div>
            <div class="form-group">
                <label class="form-label">Tanggal Pesanan</label>
                <input type="date" name="order_date" value="{{ old('order_date', now()->toDateString()) }}" class="form-control" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Alamat Pengiriman</label>
            <textarea name="delivery_address" rows="2" class="form-control" required>{{ old('delivery_address', $customer->address) }}</textarea>
        </div>

        <div class="form-group">
            <label class="form-label">Catatan Pengiriman (Opsional)</label>
            <textarea name="notes" rows="2" class="form-control" placeholder="Contoh: Kirim pagi, hubungi sebelum armada tiba">{{ old('notes') }}</textarea>
        </div>

        <div class="form-group">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <label class="form-label" style="margin-bottom: 0;">Pilih Barang</label>
                <button type="button" id="addOrderItemBtn" class="btn btn-outline btn-sm">+ Tambah Barang</button>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th style="width: 110px;">Jumlah</th>
                            <th>Harga Satuan</th>
                            <th>Subtotal</th>
                            <th style="width: 80px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="orderItemsBody">
                        <tr>
                            <td>
                                <select name="items[0][product_id]" class="form-select item-product" required>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}">{{ $p->product_name }} ({{ $p->unit }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="number" name="items[0][quantity]" class="form-control item-qty" min="1" value="10" required></td>
                            <td class="item-price">-</td>
                            <td class="item-subtotal" style="font-weight:700;">-</td>
                            <td><button type="button" class="btn btn-outline btn-sm remove-item-btn">Hapus</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div style="text-align: right; margin-top: 10px; font-weight: 800; color: var(--navy);">
                Total Estimasi: <span id="grandTotalDisplay">Rp 0</span>
            </div>
        </div>

        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary">Kirim Pesanan</button>
            <a href="{{ route('customer.orders.index') }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
@include('shared.order-items-script')
@endpush
