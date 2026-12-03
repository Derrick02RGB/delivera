@extends('layouts.app')

@section('title', 'Detail '.$order->order_code)
@section('page_title', 'Detail Pesanan '.$order->order_code)
@section('page_subtitle', 'Rincian pesanan, tracking pengiriman & konfirmasi penerimaan barang')

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
    <a href="{{ route('customer.orders.index') }}" class="btn btn-outline">← Pesanan Saya</a>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        @if($order->status === 'pending')
            <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" data-confirm="Batalkan pesanan {{ $order->order_code }}?" data-confirm-reason="1">
                @csrf
                <button type="submit" class="btn btn-danger">Batalkan Pesanan</button>
            </form>
        @endif
        @if(in_array($order->status, ['on_delivery', 'delivered']) && !$order->customer_confirmed_at)
            <form method="POST" action="{{ route('customer.orders.confirm-receipt', $order) }}">
                @csrf
                <button type="submit" class="btn btn-success">✓ Konfirmasi Barang Diterima</button>
            </form>
        @endif
        <a href="{{ route('customer.orders.invoice', $order) }}" class="btn btn-navy">Cetak Bukti Pesanan</a>
    </div>
</div>

@if($order->customer_confirmed_at)
    <div class="alert alert-success">
        <div>Anda telah mengonfirmasi penerimaan barang pada {{ $order->customer_confirmed_at->translatedFormat('d F Y, H:i') }} WIB.</div>
    </div>
@endif

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Status Pesanan</h2>
        <span class="badge {{ $order->status_badge }}">{{ $order->status_label }}</span>
    </div>
    <x-tracking-stepper :order="$order" />
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Rincian Pesanan</h2></div>
        <p><strong>Tanggal:</strong> {{ $order->order_date?->translatedFormat('d F Y') }}</p>
        <p><strong>Alamat Tujuan:</strong> {{ $order->delivery_address }}</p>
        <p><strong>Catatan:</strong> {{ $order->notes ?: '-' }}</p>

        <div class="table-wrap" style="margin-top: 12px;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>{{ $item->product?->product_name }}</td>
                            <td>{{ $item->quantity }} {{ $item->product?->unit }}</td>
                            <td>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2">Total</th>
                        <th>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Info Pengiriman &amp; Bukti Terima</h2></div>
        @if($order->delivery)
            <p><strong>ID Pengiriman:</strong> {{ $order->delivery->delivery_code }}</p>
            <p><strong>Jadwal Kirim:</strong> {{ $order->delivery->delivery_date?->translatedFormat('d F Y') }}</p>
            <p><strong>Estimasi Kedatangan:</strong> {{ $order->delivery->estimated_arrival?->translatedFormat('d F Y, H:i') ?? '-' }} WIB</p>
            <p><strong>Supir:</strong> {{ $order->delivery->driver?->user?->name ?? '-' }} ({{ $order->delivery->driver?->user?->phone ?? '-' }})</p>
            <p><strong>Kendaraan:</strong> {{ $order->delivery->vehicle ? $order->delivery->vehicle->vehicle_type.' '.$order->delivery->vehicle->vehicle_number : '-' }}</p>

            @if($order->delivery->proofs->isNotEmpty())
                @foreach($order->delivery->proofs as $proof)
                    <div style="border: 1px solid var(--border); border-radius: 12px; padding: 12px; margin: 12px 0;">
                        <img src="{{ route('proofs.photo', $proof) }}" alt="Bukti Penerimaan" style="width: 100%; max-height: 210px; object-fit: cover; border-radius: 8px; margin-bottom: 8px;">
                        <div><strong>Penerima:</strong> {{ $proof->recipient_name }}</div>
                        <div style="font-size: 12px; color: var(--text-muted);">{{ $proof->received_at?->translatedFormat('d M Y H:i') }}</div>
                    </div>
                @endforeach
            @endif

            <div class="timeline" style="margin-top: 14px;">
                @foreach($order->delivery->histories as $h)
                    <div class="timeline-item">
                        <strong>{{ $h->status_label }}</strong>
                        <div style="font-size: 13px;">{{ $h->description }}</div>
                        <div style="font-size: 11.5px; color: var(--text-muted);">{{ $h->created_at?->translatedFormat('d M Y H:i') }}</div>
                    </div>
                @endforeach
            </div>
        @else
            <p style="color: var(--text-muted);">Pengiriman belum dijadwalkan oleh tim operasional.</p>
        @endif
    </div>
</div>
@endsection
