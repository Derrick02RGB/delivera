@extends('layouts.app')

@section('title', 'Tracking Eksekutif')
@section('page_title', 'Monitoring Tracking Pengiriman')
@section('page_subtitle', 'Progres pengiriman dan bukti penerimaan barang pelanggan')

@section('content')
@forelse($deliveries as $del)
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $del->delivery_code }} — {{ $del->order?->order_code }} ({{ $del->order?->customer?->company_name }})</h2>
                <p class="card-subtitle">Supir: {{ $del->driver?->user?->name ?? '-' }} • Jadwal: {{ $del->delivery_date?->translatedFormat('d F Y') }}</p>
            </div>
            <span class="badge {{ $del->status_badge }}">{{ $del->status_label }}</span>
        </div>
        <x-tracking-stepper :order="$del->order" />
        @if($del->latestProof)
            <div style="margin-top: 10px; font-size: 13px;">
                <strong>Penerima:</strong> {{ $del->latestProof->recipient_name }} ({{ $del->latestProof->received_at?->translatedFormat('d M Y H:i') }}) —
                <a href="{{ route('proofs.photo', $del->latestProof) }}" target="_blank">Lihat Foto Bukti</a>
            </div>
        @endif
    </div>
@empty
    <div class="card"><p style="color: var(--text-muted);">Belum ada pengiriman.</p></div>
@endforelse
<div class="pagination-wrap">{{ $deliveries->links() }}</div>
@endsection
