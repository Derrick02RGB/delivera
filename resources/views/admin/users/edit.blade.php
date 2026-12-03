@extends('layouts.app')

@section('title', 'Edit Akun Pengguna')
@section('page_title', 'Edit Akun: '.$user->name)
@section('page_subtitle', 'Perbarui identitas akun, peran (role), status aktif, atau kata sandi')

@section('content')
<div class="card" style="max-width: 720px;">
    <form method="POST" action="{{ route('admin.users.update', $user) }}">
        @csrf
        @method('PUT')

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Role Akun</label>
                <select name="role" id="editUserRole" class="form-select" required>
                    @foreach(\App\Models\User::ROLES as $key => $label)
                        <option value="{{ $key }}" @selected(old('role', $user->role) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Nomor Telepon</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control">
            </div>
        </div>

        <div id="editDriverFields" style="display: none;">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nomor SIM (Supir)</label>
                    <input type="text" name="license_number" value="{{ old('license_number', $user->driver?->license_number) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Kendaraan Default</label>
                    <select name="vehicle_id" class="form-select">
                        <option value="">-- Belum ditentukan --</option>
                        @foreach($vehicles as $v)
                            <option value="{{ $v->id }}" @selected(old('vehicle_id', $user->driver?->vehicle_id) == $v->id)>
                                {{ $v->vehicle_type }} ({{ $v->vehicle_number }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div id="editCustomerFields" style="display: none;">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nama Perusahaan (Pelanggan)</label>
                    <input type="text" name="company_name" value="{{ old('company_name', $user->customer?->company_name) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Alamat Pengiriman Utama</label>
                    <input type="text" name="address" value="{{ old('address', $user->customer?->address) }}" class="form-control">
                </div>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Password Baru (Opsional)</label>
            <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengganti password">
        </div>

        <div class="form-group">
            <input type="hidden" name="is_active" value="0">
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                <span>Akun aktif (dapat login ke DELIVERA)</span>
            </label>
        </div>

        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary">Simpan Perubahan Akun</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Kembali</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const editRole = document.getElementById('editUserRole');
function syncEditRoleFields() {
    const val = editRole.value;
    document.getElementById('editDriverFields').style.display = val === 'driver' ? 'block' : 'none';
    document.getElementById('editCustomerFields').style.display = val === 'customer' ? 'block' : 'none';
}
editRole?.addEventListener('change', syncEditRoleFields);
syncEditRoleFields();
</script>
@endpush
