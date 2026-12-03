@extends('layouts.app')

@section('title', 'Tambah Pelanggan')
@section('page_title', 'Tambah Pelanggan Baru')
@section('page_subtitle', 'Simpan data pelanggan dan opsional buat akun login portal pelanggan')

@section('content')
<div class="card" style="max-width: 720px;">
    <form method="POST" action="{{ route('admin.customers.store') }}">
        @csrf

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Nama Perusahaan / Pelanggan</label>
                <input type="text" name="company_name" value="{{ old('company_name') }}" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Nomor Telepon</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="form-control" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Alamat Pengiriman Utama</label>
            <textarea name="address" rows="3" class="form-control" required>{{ old('address') }}</textarea>
        </div>

        <div style="padding: 14px; border-radius: 12px; background: var(--bg); border: 1px solid var(--border); margin-bottom: 16px;">
            <label style="display: flex; align-items: center; gap: 8px; font-weight: 700; color: var(--navy); cursor: pointer;">
                <input type="checkbox" name="create_account" value="1" id="createAccountToggle" @checked(old('create_account'))>
                <span>Sekaligus buatkan akun login portal pelanggan</span>
            </label>

            <div id="accountFields" style="margin-top: 12px; display: {{ old('create_account') ? 'block' : 'none' }};">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nama PIC</label>
                        <input type="text" name="contact_name" value="{{ old('contact_name') }}" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email Login</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password Awal</label>
                        <input type="password" name="password" class="form-control">
                    </div>
                </div>
            </div>
        </div>

        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary">Simpan Pelanggan</button>
            <a href="{{ route('admin.customers.index') }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('createAccountToggle')?.addEventListener('change', function () {
    document.getElementById('accountFields').style.display = this.checked ? 'block' : 'none';
});
</script>
@endpush
