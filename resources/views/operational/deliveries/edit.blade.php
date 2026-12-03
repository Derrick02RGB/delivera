@extends('layouts.app')

@section('title', 'Ubah Jadwal '.$delivery->delivery_code)
@section('page_title', 'Ubah Jadwal & Penugasan '.$delivery->delivery_code)
@section('page_subtitle', 'Pesanan '.$delivery->order?->order_code.' — '.$delivery->order?->customer?->company_name)

@section('content')
<div class="grid-2">
    <div class="card">
        <form method="POST" action="{{ route('operational.deliveries.update', $delivery) }}">
            @csrf
            @method('PUT')

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Tanggal Pengiriman</label>
                    <input type="date" name="delivery_date" value="{{ old('delivery_date', $delivery->delivery_date?->toDateString()) }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Estimasi Kedatangan</label>
                    <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival', $delivery->estimated_arrival?->format('Y-m-d\TH:i')) }}" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Supir</label>
                <select name="driver_id" class="form-select" required>
                    @foreach($drivers as $d)
                        <option value="{{ $d->id }}" @selected(old('driver_id', $delivery->driver_id) == $d->id)>
                            {{ $d->user?->name }} ({{ $d->status_label }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Kendaraan</label>
                <select name="vehicle_id" class="form-select" required>
                    @foreach($vehicles as $v)
                        <option value="{{ $v->id }}" @selected(old('vehicle_id', $delivery->vehicle_id) == $v->id)>
                            {{ $v->vehicle_type }} {{ $v->vehicle_number }} ({{ $v->capacity }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan Pengiriman</label>
                <textarea name="notes" rows="2" class="form-control">{{ old('notes', $delivery->notes) }}</textarea>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary">Perbarui Jadwal</button>
                <a href="{{ route('operational.deliveries.index') }}" class="btn btn-outline">Kembali</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Riwayat Perubahan</h2>
        </div>
        <div class="timeline">
            @foreach($delivery->histories as $h)
                <div class="timeline-item">
                    <strong>{{ $h->status_label }}</strong>
                    <div style="font-size: 13px;">{{ $h->description }}</div>
                    <div style="font-size: 11.5px; color: var(--text-muted);">{{ $h->updater?->name }} • {{ $h->created_at?->translatedFormat('d M Y H:i') }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
