@extends('layouts.app')

@section('title', 'Tracking Pengiriman')
@section('page_title', 'Pemantauan Tracking Pengiriman')
@section('page_subtitle', 'Lihat progres 5 tahap & riwayat perubahan status dari supir')

@section('content')
<div class="card">
    <form method="GET" action="{{ route('operational.tracking') }}" class="form-row" style="align-items: end;">
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Cari Kode Pengiriman / Pesanan</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="DEL-0001 / ORD-0001">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Filter Status</label>
            <select name="status" class="form-select">
                <option value="">Semua</option>
                @foreach(\App\Models\Delivery::STATUSES as $k => $lbl)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-navy">Terapkan</button>
    </form>
</div>

@forelse($deliveries as $del)
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $del->delivery_code }} — {{ $del->order?->order_code }} ({{ $del->order?->customer?->company_name }})</h2>
                <p class="card-subtitle">
                    Supir: {{ $del->driver?->user?->name ?? '-' }} •
                    Kendaraan: {{ $del->vehicle ? $del->vehicle->vehicle_type.' '.$del->vehicle->vehicle_number : '-' }} •
                    Jadwal: {{ $del->delivery_date?->translatedFormat('d F Y') }}
                </p>
            </div>
            <span class="badge {{ $del->status_badge }}">{{ $del->status_label }}</span>
        </div>

        <x-tracking-stepper :order="$del->order" />

        <div class="grid-2" style="margin-top: 14px;">
            <div>
                <strong style="font-size: 13px; color: var(--navy);">Riwayat Status Terkini:</strong>
                <div class="timeline" style="margin-top: 8px;">
                    @foreach($del->histories->take(4) as $hist)
                        <div class="timeline-item">
                            <strong>{{ $hist->status_label }}</strong> — {{ $hist->description }}
                            <div style="font-size: 11.5px; color: var(--text-muted);">{{ $hist->updater?->name }} • {{ $hist->created_at?->translatedFormat('d M Y H:i') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div>
                @if($del->latestProof)
                    <strong style="font-size: 13px; color: var(--navy);">Bukti Penerimaan Barang:</strong>
                    <div style="display: flex; gap: 12px; align-items: center; margin-top: 8px;">
                        <img src="{{ route('proofs.photo', $del->latestProof) }}" alt="Bukti Terima" style="width: 110px; height: 78px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border);">
                        <div style="font-size: 13px;">
                            <strong>Penerima:</strong> {{ $del->latestProof->recipient_name }}<br>
                            <span style="color: var(--text-muted);">{{ $del->latestProof->received_at?->translatedFormat('d M Y H:i') }}</span>
                        </div>
                    </div>
                @else
                    <div style="color: var(--text-muted); font-size: 13px;">Belum ada bukti penerimaan yang diunggah supir.</div>
                @endif
            </div>
        </div>
    </div>
@empty
    <div class="card"><p style="color: var(--text-muted);">Belum ada data tracking pengiriman.</p></div>
@endforelse

<div class="pagination-wrap">{{ $deliveries->links() }}</div>
@endsection
