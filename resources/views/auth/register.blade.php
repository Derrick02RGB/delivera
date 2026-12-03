@extends('layouts.guest')

@section('title', 'Daftar Akun Pelanggan')

@section('content')
<div class="auth-grid" style="max-width: 920px;">
    <div class="auth-aside">
        <div>
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px;">
                <div class="brand-logo" style="width: 44px; height: 44px;">
                    <x-icon name="box" :size="24" />
                </div>
                <div>
                    <div style="font-size: 20px; font-weight: 800;">DELIVERA</div>
                    <div style="font-size: 12px; opacity: 0.78;">Portal Pelanggan</div>
                </div>
            </div>
            <h2 style="font-size: 24px; line-height: 1.3; margin: 0 0 14px;">
                Buat Akun Pelanggan DELIVERA
            </h2>
            <p style="opacity: 0.85; font-size: 13.5px;">
                Setelah mendaftar, Anda dapat membuat pesanan barang langsung dari aplikasi, memantau status pengiriman secara real-time, melihat bukti penerimaan, dan bertanya ke AI Chatbot kapan saja.
            </p>
        </div>
        <div style="font-size: 13px; margin-top: 24px;">
            Sudah punya akun? <a href="{{ route('login') }}" style="color: #fff; font-weight: 700; text-decoration: underline;">Masuk di sini</a>
        </div>
    </div>

    <div class="auth-main">
        <h2 style="margin: 0 0 6px; color: var(--navy);">Registrasi Pelanggan</h2>
        <p style="margin: 0 0 18px; color: var(--text-muted); font-size: 13px;">Lengkapi data kontak dan alamat pengiriman utama perusahaan/pribadi Anda.</p>

        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('register.post') }}">
            @csrf
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="name">Nama Lengkap PIC</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="company_name">Nama Perusahaan / Toko</label>
                    <input id="company_name" type="text" name="company_name" value="{{ old('company_name') }}" class="form-control" placeholder="Contoh: PT Maju Jaya" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="phone">Nomor Telepon / WhatsApp</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone') }}" class="form-control" placeholder="08xxxxxxxxxx" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="address">Alamat Pengiriman Utama</label>
                <textarea id="address" name="address" rows="2" class="form-control" required>{{ old('address') }}</textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input id="password" type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password_confirmation">Konfirmasi Password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
                </div>
            </div>

            <button type="submit" class="btn btn-purple btn-lg" style="width: 100%; margin-top: 4px;">
                Daftar &amp; Masuk Dashboard
            </button>
        </form>
    </div>
</div>
@endsection
