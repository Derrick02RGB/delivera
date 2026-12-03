@extends('layouts.app')

@section('title', 'Tracking Pengiriman')
@section('page_title', 'Lacak Pengiriman Pesanan')
@section('page_subtitle', 'Pantau perjalanan barang dari pemesanan hingga tiba di lokasi Anda')

@section('content')
<div class="card">
    <form method="GET" action="{{ route('customer.tracking') }}" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: end;">
        <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 240px;">
            <label class="form-label">Pilih / Masukkan Kode Pesanan Anda</label>
            <select name="order" class="form-select">
                @foreach($orders as $o)
                    <option value="{{ $o->order_code }}" @selected($selectedOrder?->id === $o->id)>
                        {{ $o->order_code }} — {{ $o->item_summary }} ({{ $o->status_label }})
                    </option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Lacak Pesanan</button>
    </form>
</div>

@if($selectedOrder)
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $selectedOrder->order_code }} — {{ $selectedOrder->item_summary }}</h2>
                <p class="card-subtitle">Tujuan: {{ $selectedOrder->delivery_address }}</p>
            </div>
            <span class="badge {{ $selectedOrder->status_badge }}">{{ $selectedOrder->status_label }}</span>
        </div>

        <x-tracking-stepper :order="$selectedOrder" />

        <div class="grid-2" style="margin-top: 18px;">
            <div>
                <h3 style="font-size: 14px; color: var(--navy); margin-bottom: 10px;">Detail Armada &amp; Estimasi</h3>
                @if($selectedOrder->delivery)
                    <p><strong>ID Pengiriman:</strong> {{ $selectedOrder->delivery->delivery_code }}</p>
                    <p><strong>Jadwal Kirim:</strong> {{ $selectedOrder->delivery->delivery_date?->translatedFormat('d F Y') }}</p>
                    <p><strong>Estimasi Kedatangan:</strong> {{ $selectedOrder->delivery->estimated_arrival?->translatedFormat('d F Y, H:i') ?? 'Menunggu jadwal supir' }} WIB</p>
                    <p><strong>Supir:</strong> {{ $selectedOrder->delivery->driver?->user?->name ?? '-' }}</p>
                    <p><strong>Nomor Kendaraan:</strong> {{ $selectedOrder->delivery->vehicle?->vehicle_number ?? '-' }} ({{ $selectedOrder->delivery->vehicle?->vehicle_type ?? '-' }})</p>
                    <p><strong>Catatan Pengiriman:</strong> {{ $selectedOrder->delivery->notes ?: '-' }}</p>

                    @if(in_array($selectedOrder->status, ['on_delivery', 'delivered']) && !$selectedOrder->customer_confirmed_at)
                        <form method="POST" action="{{ route('customer.orders.confirm-receipt', $selectedOrder) }}" style="margin-top: 14px;">
                            @csrf
                            <button type="submit" class="btn btn-success">✓ Konfirmasi Barang Sudah Diterima</button>
                        </form>
                    @endif
                @else
                    <p style="color: var(--text-muted);">Pesanan sedang diproses Admin dan belum dijadwalkan pengirimannya.</p>
                @endif
            </div>

            <div>
                <h3 style="font-size: 14px; color: var(--navy); margin-bottom: 10px;">Riwayat Status &amp; Bukti Penerimaan</h3>
                @if($selectedOrder->delivery?->latestProof)
                    <div style="border: 1px solid var(--border); border-radius: 12px; padding: 12px; margin-bottom: 14px;">
                        <img src="{{ route('proofs.photo', $selectedOrder->delivery->latestProof) }}" alt="Bukti Penerimaan" style="width: 100%; max-height: 190px; object-fit: cover; border-radius: 8px; margin-bottom: 8px;">
                        <div><strong>Diterima Oleh:</strong> {{ $selectedOrder->delivery->latestProof->recipient_name }}</div>
                        <div style="font-size: 12px; color: var(--text-muted);">{{ $selectedOrder->delivery->latestProof->received_at?->translatedFormat('d M Y H:i') }}</div>
                    </div>
                @endif

                @if($selectedOrder->delivery && $selectedOrder->delivery->histories->isNotEmpty())
                    <div class="timeline">
                        @foreach($selectedOrder->delivery->histories as $h)
                            <div class="timeline-item">
                                <strong>{{ $h->status_label }}</strong>
                                <div style="font-size: 13px;">{{ $h->description }}</div>
                                <div style="font-size: 11.5px; color: var(--text-muted);">{{ $h->created_at?->translatedFormat('d M Y H:i') }}</div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p style="color: var(--text-muted);">Belum ada catatan pembaruan status pengiriman.</p>
                @endif
            </div>
        </div>
    </div>
@else
    <div class="card"><p style="color: var(--text-muted);">Anda belum memiliki pesanan untuk dilacak.</p></div>
@endif
@endsection
