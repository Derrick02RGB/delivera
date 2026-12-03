@extends('layouts.app')

@section('title', 'Jadwalkan Pengiriman '.$order->order_code)
@section('page_title', 'Jadwalkan Pengiriman '.$order->order_code)
@section('page_subtitle', 'Tentukan tanggal kirim, estimasi kedatangan, supir, dan kendaraan')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Form Penjadwalan &amp; Penugasan</h2>
        </div>

        <form method="POST" action="{{ route('operational.deliveries.store') }}">
            @csrf
            <input type="hidden" name="order_id" value="{{ $order->id }}">

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Tanggal Pengiriman</label>
                    <input type="date" name="delivery_date" value="{{ old('delivery_date', now()->addDay()->toDateString()) }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Estimasi Kedatangan</label>
                    <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival', now()->addDay()->setTime(11, 0)->format('Y-m-d\TH:i')) }}" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Supir / Kurir</label>
                <select name="driver_id" id="driverSelect" class="form-select" required>
                    <option value="">-- Pilih Supir --</option>
                    @foreach($drivers as $d)
                        <option value="{{ $d->id }}" data-vehicle="{{ $d->vehicle_id }}" @selected(old('driver_id') == $d->id)>
                            {{ $d->user?->name }} ({{ $d->status_label }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Kendaraan</label>
                <select name="vehicle_id" id="vehicleSelect" class="form-select" required>
                    <option value="">-- Pilih Kendaraan --</option>
                    @foreach($vehicles as $v)
                        <option value="{{ $v->id }}" @selected(old('vehicle_id') == $v->id)>
                            {{ $v->vehicle_type }} {{ $v->vehicle_number }} — Kapasitas {{ $v->capacity }} ({{ $v->status_label }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan Pengiriman untuk Supir</label>
                <textarea name="notes" rows="2" class="form-control" placeholder="Instruksi rute atau bongkar muat">{{ old('notes', $order->notes) }}</textarea>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary">Simpan Jadwal Pengiriman</button>
                <a href="{{ route('operational.incoming') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Ringkasan Pesanan {{ $order->order_code }}</h2>
        </div>
        <p><strong>Pelanggan:</strong> {{ $order->customer?->company_name }} ({{ $order->customer?->phone }})</p>
        <p><strong>Alamat Tujuan:</strong> {{ $order->delivery_address }}</p>
        <p><strong>Barang:</strong> {{ $order->item_summary }}</p>
        <p><strong>Total Qty:</strong> {{ $order->total_quantity }} unit</p>
        <p><strong>Catatan Pelanggan:</strong> {{ $order->notes ?: '-' }}</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('driverSelect')?.addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    const vehicleSel = document.getElementById('vehicleSelect');
    if (opt && opt.dataset.vehicle && vehicleSel && !vehicleSel.value) {
        vehicleSel.value = opt.dataset.vehicle;
    }
});
</script>
@endpush
