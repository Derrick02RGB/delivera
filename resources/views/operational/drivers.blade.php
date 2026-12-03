@extends('layouts.app')

@section('title', 'Penugasan Supir & Armada')
@section('page_title', 'Manajemen Supir & Armada')
@section('page_subtitle', 'Atur kendaraan default supir, status kesiapan, serta kondisi armada kendaraan')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Supir / Kurir</h2>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Supir</th>
                        <th>Kendaraan &amp; Status</th>
                        <th>Tugas Aktif</th>
                        <th>Simpan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($drivers as $d)
                        <tr>
                            <td>
                                <strong>{{ $d->user?->name }}</strong><br>
                                <small style="color: var(--text-muted);">{{ $d->license_number }} • {{ $d->user?->phone }}</small>
                            </td>
                            <td colspan="3">
                                <form method="POST" action="{{ route('operational.drivers.update', $d) }}" style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
                                    @csrf
                                    @method('PUT')
                                    <select name="vehicle_id" class="form-select" style="min-width: 150px; flex: 1; padding: 6px 10px; font-size: 12.5px;">
                                        <option value="">-- Tanpa Default --</option>
                                        @foreach($vehicles as $v)
                                            <option value="{{ $v->id }}" @selected($d->vehicle_id == $v->id)>
                                                {{ $v->vehicle_type }} ({{ $v->vehicle_number }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <select name="status" class="form-select" style="width: 135px; padding: 6px 10px; font-size: 12.5px;">
                                        @foreach(\App\Models\Driver::STATUSES as $k => $lbl)
                                            <option value="{{ $k }}" @selected($d->status === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <span class="badge badge-primary">{{ $d->active_deliveries_count }} tugas</span>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Armada Kendaraan</h2>
        </div>
        <div class="table-wrap" style="margin-bottom: 18px;">
            <table class="table">
                <thead>
                    <tr>
                        <th>No. Polisi &amp; Jenis</th>
                        <th>Kapasitas</th>
                        <th>Status Armada</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($vehicles as $v)
                        <tr>
                            <td>
                                <strong>{{ $v->vehicle_number }}</strong><br>
                                <small style="color: var(--text-muted);">{{ $v->vehicle_type }}</small>
                            </td>
                            <td>{{ $v->capacity }}</td>
                            <td>
                                <form method="POST" action="{{ route('operational.vehicles.update', $v) }}" style="display: flex; gap: 6px; align-items: center;">
                                    @csrf
                                    @method('PUT')
                                    <select name="status" class="form-select" style="width: 145px; padding: 6px 10px; font-size: 12.5px;">
                                        @foreach(\App\Models\Vehicle::STATUSES as $k => $lbl)
                                            <option value="{{ $k }}" @selected($v->status === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-outline btn-sm">Ubah</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h3 style="font-size: 14px; color: var(--navy); margin-bottom: 10px;">Tambah Kendaraan Baru</h3>
        <form method="POST" action="{{ route('operational.vehicles.store') }}" class="form-row">
            @csrf
            <input type="text" name="vehicle_number" class="form-control" placeholder="Plat (BP 9999 XY)" required>
            <input type="text" name="vehicle_type" class="form-control" placeholder="Jenis (Truk Box)" required>
            <input type="text" name="capacity" class="form-control" placeholder="Label (300 sak / 6 Ton)" required>
            <input type="number" name="max_capacity_units" class="form-control" placeholder="Kapasitas unit (300)" min="1" required>
            <button type="submit" class="btn btn-primary">Tambah Armada</button>
        </form>
    </div>
</div>
@endsection
