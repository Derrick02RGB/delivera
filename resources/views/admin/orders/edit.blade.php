@extends('layouts.app')

@section('title', 'Edit Pesanan '.$order->order_code)
@section('page_title', 'Edit Pesanan '.$order->order_code)
@section('page_subtitle', 'Perbarui data pelanggan, barang, alamat pengiriman, atau catatan')

@section('content')
<div class="card" style="max-width: 920px;">
    <form method="POST" action="{{ route('admin.orders.update', $order) }}">
        @csrf
        @method('PUT')

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Pelanggan</label>
                <select name="customer_id" class="form-select" required>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" @selected(old('customer_id', $order->customer_id) == $c->id)>
                            {{ $c->company_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Tanggal Pesanan</label>
                <input type="date" name="order_date" class="form-control" value="{{ old('order_date', $order->order_date?->toDateString()) }}" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Alamat Pengiriman</label>
            <textarea name="delivery_address" rows="2" class="form-control" required>{{ old('delivery_address', $order->delivery_address) }}</textarea>
        </div>

        <div class="form-group">
            <label class="form-label">Catatan</label>
            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $order->notes) }}</textarea>
        </div>

        <div class="form-group">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <label class="form-label" style="margin-bottom: 0;">Detail Barang</label>
                <button type="button" id="addOrderItemBtn" class="btn btn-outline btn-sm">+ Tambah Baris</button>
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
                        @foreach($order->items as $idx => $item)
                            <tr>
                                <td>
                                    <select name="items[{{ $idx }}][product_id]" class="form-select item-product" required>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}" @selected($item->product_id == $p->id)>
                                                {{ $p->product_name }} ({{ $p->unit }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" name="items[{{ $idx }}][quantity]" class="form-control item-qty" min="1" value="{{ $item->quantity }}" required></td>
                                <td class="item-price">-</td>
                                <td class="item-subtotal" style="font-weight:700;">-</td>
                                <td><button type="button" class="btn btn-outline btn-sm remove-item-btn">Hapus</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="text-align: right; margin-top: 10px; font-weight: 800; color: var(--navy);">
                Total: <span id="grandTotalDisplay">Rp 0</span>
            </div>
        </div>

        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline">Kembali</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
@include('shared.order-items-script')
@endpush
