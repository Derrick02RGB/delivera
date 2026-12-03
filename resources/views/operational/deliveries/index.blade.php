@extends('layouts.app')

@section('title', 'Jadwal Pengiriman')
@section('page_title', 'Manajemen Jadwal Pengiriman')
@section('page_subtitle', 'Satu sumber data pengiriman untuk Staff Operasional, Supir, dan Pelanggan')

@section('content')
<div class="card">
    <form method="GET" action="{{ route('operational.deliveries.index') }}" class="form-row" style="margin-bottom: 16px; align-items: end;">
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
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Tanggal Jadwal</label>
            <input type="date" name="date" value="{{ request('date') }}" class="form-control">
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="submit" class="btn btn-navy">Filter</button>
            <a href="{{ route('operational.deliveries.index') }}" class="btn btn-outline">Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID Pengiriman</th>
                    <th>ID Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Supir</th>
                    <th>Kendaraan</th>
                    <th>Jadwal &amp; Estimasi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deliveries as $del)
                    <tr>
                        <td><strong>{{ $del->delivery_code }}</strong></td>
                        <td><strong>{{ $del->order?->order_code }}</strong></td>
                        <td>{{ $del->order?->customer?->company_name }}</td>
                        <td>{{ $del->driver?->user?->name ?? '-' }}</td>
                        <td>{{ $del->vehicle ? $del->vehicle->vehicle_type.' '.$del->vehicle->vehicle_number : '-' }}</td>
                        <td>
                            {{ $del->delivery_date?->format('d/m/Y') }}<br>
                            <small style="color: var(--text-muted);">Est: {{ $del->estimated_arrival?->format('d/m H:i') ?? '-' }}</small>
                        </td>
                        <td><span class="badge {{ $del->status_badge }}">{{ $del->status_label }}</span></td>
                        <td>
                            @if(!in_array($del->status, ['delivered', 'cancelled']))
                                <a href="{{ route('operational.deliveries.edit', $del) }}" class="btn btn-outline btn-sm">Ubah Jadwal</a>
                            @else
                                <a href="{{ route('operational.tracking') }}?search={{ $del->delivery_code }}" class="btn btn-outline btn-sm">Riwayat</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:var(--text-muted);">Belum ada pengiriman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $deliveries->links() }}</div>
</div>
@endsection
