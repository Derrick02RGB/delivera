@extends('layouts.app')

@section('title', 'Pengaturan Akun Pengguna')
@section('page_title', 'Manajemen Akun Pengguna')
@section('page_subtitle', 'Kelola akun Admin, Staff Operasional, Supir/Kurir, Manajer, dan Pelanggan')

@section('content')
<div class="grid-main-side">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Akun Terdaftar</h2>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama &amp; Email</th>
                        <th>Role</th>
                        <th>Telepon</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td>
                                <strong>{{ $u->name }}</strong><br>
                                <small style="color: var(--text-muted);">{{ $u->email }}</small>
                            </td>
                            <td><span class="badge badge-primary">{{ $u->role_label }}</span></td>
                            <td>{{ $u->phone ?: '-' }}</td>
                            <td>
                                <span class="badge {{ $u->is_active ? 'badge-success' : 'badge-danger' }}">
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-primary btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.users.update', $u) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="name" value="{{ $u->name }}">
                                        <input type="hidden" name="email" value="{{ $u->email }}">
                                        <input type="hidden" name="role" value="{{ $u->role }}">
                                        <input type="hidden" name="phone" value="{{ $u->phone }}">
                                        <input type="hidden" name="is_active" value="{{ $u->is_active ? 0 : 1 }}">
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    @if($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}" data-confirm="Hapus akun {{ $u->name }} secara permanen?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline btn-sm" style="color: var(--danger);">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $users->links() }}</div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Tambah Akun Baru</h2>
        </div>
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Telepon</label>
                <input type="text" name="phone" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Role Akun</label>
                <select name="role" id="userRoleSelect" class="form-select" required>
                    @foreach(\App\Models\User::ROLES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div id="driverExtraFields" style="display: none;">
                <div class="form-group">
                    <label class="form-label">Nomor SIM (Supir)</label>
                    <input type="text" name="license_number" class="form-control" placeholder="SIM-B1-12345">
                </div>
                <div class="form-group">
                    <label class="form-label">Kendaraan Default</label>
                    <select name="vehicle_id" class="form-select">
                        <option value="">-- Opsional --</option>
                        @foreach($vehicles as $v)
                            <option value="{{ $v->id }}">{{ $v->vehicle_type }} ({{ $v->vehicle_number }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div id="customerExtraFields" style="display: none;">
                <div class="form-group">
                    <label class="form-label">Nama Perusahaan (Pelanggan)</label>
                    <input type="text" name="company_name" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Alamat Pengiriman</label>
                    <input type="text" name="address" class="form-control">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">Buat Akun</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const roleSel = document.getElementById('userRoleSelect');
function syncExtraFields() {
    const val = roleSel.value;
    document.getElementById('driverExtraFields').style.display = val === 'driver' ? 'block' : 'none';
    document.getElementById('customerExtraFields').style.display = val === 'customer' ? 'block' : 'none';
}
roleSel?.addEventListener('change', syncExtraFields);
syncExtraFields();
</script>
@endpush
