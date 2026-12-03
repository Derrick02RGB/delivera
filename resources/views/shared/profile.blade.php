@extends('layouts.app')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Akun')
@section('page_subtitle', 'Kelola informasi profil dan kata sandi Anda')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Informasi Akun ({{ $user->role_label }})</h2>
                <p class="card-subtitle">Email: {{ $user->email }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
            </div>

            <div class="form-group">
                <label class="form-label">Nomor Telepon</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
            </div>

            @if($user->role === 'customer' && $user->customer)
                <div class="form-group">
                    <label class="form-label">Nama Perusahaan / Pelanggan</label>
                    <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $user->customer->company_name) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Alamat Pengiriman Utama</label>
                    <textarea name="address" rows="3" class="form-control" required>{{ old('address', $user->customer->address) }}</textarea>
                </div>
            @endif

            @if($user->role === 'driver' && $user->driver)
                <div class="form-group">
                    <label class="form-label">Nomor SIM</label>
                    <input type="text" name="license_number" class="form-control" value="{{ old('license_number', $user->driver->license_number) }}" required>
                </div>
            @endif

            <hr style="border: 0; border-top: 1px solid var(--border); margin: 18px 0;">

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Password Baru (Opsional)</label>
                    <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak diganti">
                </div>
                <div class="form-group">
                    <label class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" class="form-control">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Ringkasan Peran &amp; Akses</h2>
        </div>
        <p><strong>Peran Sistem:</strong> <span class="badge badge-primary">{{ $user->role_label }}</span></p>
        <p><strong>Status Akun:</strong> <span class="badge {{ $user->is_active ? 'badge-success' : 'badge-danger' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></p>

        @if($user->role === 'driver' && $user->driver)
            <div class="alert alert-info" style="margin-top: 16px;">
                <div>
                    <strong>Armada Terdaftar:</strong><br>
                    @if($user->driver->vehicle)
                        {{ $user->driver->vehicle->vehicle_type }} ({{ $user->driver->vehicle->vehicle_number }}) — Kapasitas {{ $user->driver->vehicle->capacity }}
                    @else
                        Belum ada kendaraan tetap ditugaskan.
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
