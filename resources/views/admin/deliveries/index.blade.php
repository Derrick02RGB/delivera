@extends('layouts.app')

@section('title', 'Daftar Pengiriman')
@section('page_title', 'Monitoring Pengiriman')
@section('page_subtitle', 'Lihat seluruh jadwal, supir, armada, dan status pengiriman terkini')

@section('content')
<div class="card">
    <form method="GET" action="{{ route('admin.deliveries.index') }}" class="form-row" style="margin-bottom: 16px; align-items: end;">
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Cari ID Pengiriman / Pesanan</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="DEL-0001 / ORD-0001">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                @foreach(\App\Models\Delivery::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="submit" class="btn btn-navy">Filter</button>
            <a href="{{ route('admin.deliveries.index') }}" class="btn btn-outline">Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID Pengiriman</th>
                    <th>Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Supir &amp; Armada</th>
                    <th>Jadwal Kirim</th>
                    <th>Status</th>
                    <th>Bukti / Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deliveries as $del)
                    <tr>
                        <td><strong>{{ $del->delivery_code }}</strong></td>
                        <td><a href="{{ route('admin.orders.show', $del->order) }}"><strong>{{ $del->order?->order_code }}</strong></a></td>
                        <td>{{ $del->order?->customer?->company_name }}</td>
                        <td>
                            {{ $del->driver?->user?->name ?? '-' }}<br>
                            <small style="color: var(--text-muted);">{{ $del->vehicle ? $del->vehicle->vehicle_type.' '.$del->vehicle->vehicle_number : '-' }}</small>
                        </td>
                        <td>{{ $del->delivery_date?->format('d/m/Y') }}</td>
                        <td><span class="badge {{ $del->status_badge }}">{{ $del->status_label }}</span></td>
                        <td>
                            @if($del->latestProof)
                                <a href="{{ route('proofs.photo', $del->latestProof) }}" target="_blank" class="btn btn-success btn-sm">Lihat Foto</a>
                            @else
                                <a href="{{ route('admin.orders.show', $del->order) }}" class="btn btn-outline btn-sm">Detail</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;color:var(--text-muted);">Belum ada pengiriman dijadwalkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $deliveries->links() }}</div>
</div>
@endsection
