@extends('layouts.app')

@section('title', 'Detail Pesanan '.$order->order_code)
@section('page_title', 'Detail Pesanan '.$order->order_code)
@section('page_subtitle', 'Informasi lengkap pesanan, barang, status pengiriman & bukti penerimaan')

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline">← Daftar Pesanan</a>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        @if($order->status === 'pending')
            <form method="POST" action="{{ route('admin.orders.confirm', $order) }}">
                @csrf
                <button type="submit" class="btn btn-success">✓ Konfirmasi Pesanan</button>
            </form>
        @endif
        @if(!in_array($order->status, ['delivered', 'cancelled']))
            <a href="{{ route('admin.orders.edit', $order) }}" class="btn btn-primary">Edit Pesanan</a>
            <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" data-confirm="Batalkan pesanan {{ $order->order_code }}? Pengiriman terkait juga akan dibatalkan." data-confirm-reason="1">
                @csrf
                <button type="submit" class="btn btn-danger">Batalkan</button>
            </form>
        @endif
        @if(in_array($order->status, ['pending', 'cancelled']))
            <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" data-confirm="Hapus permanen pesanan {{ $order->order_code }}? Tindakan ini tidak dapat dibatalkan.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline" style="color: var(--danger); border-color: #FECACA;">Hapus</button>
            </form>
        @endif
        <a href="{{ route('admin.orders.invoice', $order) }}" class="btn btn-navy">
            <x-icon name="printer" :size="16" /> Cetak Invoice
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Status Tracking Pesanan</h2>
            <p class="card-subtitle">Pelanggan: <strong>{{ $order->customer?->company_name }}</strong></p>
        </div>
        <span class="badge {{ $order->status_badge }}">{{ $order->status_label }}</span>
    </div>
    <x-tracking-stepper :order="$order" />
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Informasi Pesanan</h2>
        </div>
        <p><strong>ID Pesanan:</strong> {{ $order->order_code }}</p>
        <p><strong>Pelanggan:</strong> {{ $order->customer?->company_name }} ({{ $order->customer?->phone }})</p>
        <p><strong>Tanggal Pesanan:</strong> {{ $order->order_date?->translatedFormat('d F Y') }}</p>
        <p><strong>Alamat Kirim:</strong> {{ $order->delivery_address }}</p>
        <p><strong>Catatan:</strong> {{ $order->notes ?: '-' }}</p>
        <p><strong>Dicatat Oleh:</strong> {{ $order->creator?->name }}</p>
        @if($order->confirmer)
            <p><strong>Dikonfirmasi Oleh:</strong> {{ $order->confirmer->name }} ({{ $order->confirmed_at?->translatedFormat('d M Y H:i') }})</p>
        @endif

        <div class="table-wrap" style="margin-top: 14px;">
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
        <div class="card-header">
            <h2 class="card-title">Informasi &amp; Riwayat Pengiriman</h2>
        </div>
        @if($order->delivery)
            <p><strong>ID Pengiriman:</strong> {{ $order->delivery->delivery_code }}</p>
            <p><strong>Jadwal Kirim:</strong> {{ $order->delivery->delivery_date?->translatedFormat('d F Y') }}</p>
            <p><strong>Supir:</strong> {{ $order->delivery->driver?->user?->name ?? '-' }}</p>
            <p><strong>Kendaraan:</strong> {{ $order->delivery->vehicle ? $order->delivery->vehicle->vehicle_type.' ('.$order->delivery->vehicle->vehicle_number.')' : '-' }}</p>
            <p><strong>Estimasi Tiba:</strong> {{ $order->delivery->estimated_arrival?->translatedFormat('d M Y H:i') ?? '-' }}</p>

            <h3 style="font-size: 14px; color: var(--navy); margin: 16px 0 10px;">Riwayat Perubahan Status</h3>
            <div class="timeline">
                @foreach($order->delivery->histories as $hist)
                    <div class="timeline-item">
                        <strong>{{ $hist->status_label }}</strong>
                        <div style="font-size: 13px;">{{ $hist->description }}</div>
                        <div style="font-size: 11.5px; color: var(--text-muted);">
                            {{ $hist->updater?->name }} • {{ $hist->created_at?->translatedFormat('d M Y H:i') }}
                        </div>
                    </div>
                @endforeach
            </div>

            @if($order->delivery->proofs->isNotEmpty())
                <h3 style="font-size: 14px; color: var(--navy); margin: 18px 0 10px;">Bukti Penerimaan</h3>
                @foreach($order->delivery->proofs as $proof)
                    <div style="border: 1px solid var(--border); border-radius: 12px; padding: 12px; margin-bottom: 10px;">
                        <img src="{{ route('proofs.photo', $proof) }}" alt="Bukti Penerimaan" style="width: 100%; max-height: 220px; object-fit: cover; border-radius: 8px; margin-bottom: 8px;">
                        <div><strong>Penerima:</strong> {{ $proof->recipient_name }}</div>
                        <div style="font-size: 12.5px; color: var(--text-muted);">Diterima: {{ $proof->received_at?->translatedFormat('d M Y H:i') }}</div>
                        @if($proof->notes)
                            <div style="font-size: 12.5px;">{{ $proof->notes }}</div>
                        @endif
                    </div>
                @endforeach
            @endif
        @else
            <p style="color: var(--text-muted);">Belum dijadwalkan pengirimannya oleh Staff Operasional.</p>
        @endif
    </div>
</div>
@endsection
