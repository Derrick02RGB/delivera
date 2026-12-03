@extends('layouts.app')

@section('title', 'Invoice '.$order->order_code)
@section('page_title', 'Bukti Pesanan / Invoice '.$order->order_code)
@section('page_subtitle', 'Dokumen ringkasan resmi pesanan DELIVERA')

@section('content')
<div class="no-print" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
    <a href="{{ url()->previous() }}" class="btn btn-outline">← Kembali</a>
    <button type="button" onclick="window.print()" class="btn btn-navy">
        <x-icon name="printer" :size="16" />
        Cetak Invoice / Simpan PDF
    </button>
</div>

<div class="card" style="max-width: 860px; margin: 0 auto; padding: 32px;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid var(--navy); padding-bottom: 18px; margin-bottom: 20px; flex-wrap: wrap; gap: 16px;">
        <div>
            <div style="font-size: 24px; font-weight: 800; color: var(--navy);">DELIVERA</div>
            <div style="color: var(--text-muted); font-size: 13px;">AI Order &amp; Delivery Management System</div>
        </div>
        <div style="text-align: right;">
            <div style="font-size: 18px; font-weight: 800; color: var(--navy);">{{ $order->order_code }}</div>
            <div style="font-size: 13px; color: var(--text-muted);">Tanggal Pesanan: {{ $order->order_date?->translatedFormat('d F Y') }}</div>
            <div style="margin-top: 6px;"><span class="badge {{ $order->status_badge }}">{{ $order->status_label }}</span></div>
        </div>
    </div>

    <div class="grid-2" style="margin-bottom: 20px;">
        <div>
            <div style="font-size: 12px; text-transform: uppercase; font-weight: 700; color: var(--text-muted);">Kepada Pelanggan</div>
            <div style="font-size: 15px; font-weight: 700; color: var(--navy); margin-top: 4px;">{{ $order->customer?->company_name }}</div>
            <div>Telp: {{ $order->customer?->phone }}</div>
            <div>Alamat Kirim: {{ $order->delivery_address }}</div>
        </div>
        <div>
            <div style="font-size: 12px; text-transform: uppercase; font-weight: 700; color: var(--text-muted);">Informasi Pengiriman</div>
            @if($order->delivery)
                <div style="margin-top: 4px;"><strong>ID Pengiriman:</strong> {{ $order->delivery->delivery_code }}</div>
                <div><strong>Jadwal:</strong> {{ $order->delivery->delivery_date?->translatedFormat('d F Y') }}</div>
                <div><strong>Supir:</strong> {{ $order->delivery->driver?->user?->name ?? '-' }}</div>
                <div><strong>Armada:</strong> {{ $order->delivery->vehicle ? $order->delivery->vehicle->vehicle_type.' ('.$order->delivery->vehicle->vehicle_number.')' : '-' }}</div>
            @else
                <div style="margin-top: 4px; color: var(--text-muted);">Belum dijadwalkan pengirimannya.</div>
            @endif
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama Produk</th>
                    <th>Satuan</th>
                    <th>Jumlah</th>
                    <th>Harga Satuan</th>
                    <th style="text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><strong>{{ $item->product?->product_name }}</strong></td>
                        <td>{{ $item->product?->unit }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                        <td style="text-align: right;"><strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" style="text-align: right; font-weight: 700; font-size: 15px; color: var(--navy);">TOTAL PESANAN</td>
                    <td style="text-align: right; font-weight: 800; font-size: 16px; color: var(--navy);">
                        Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if($order->notes)
        <div style="margin-top: 18px; padding: 12px 14px; background: var(--bg); border-radius: 10px;">
            <strong>Catatan Pesanan:</strong> {{ $order->notes }}
        </div>
    @endif
</div>
@endsection
