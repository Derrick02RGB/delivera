@extends('layouts.guest')

@section('title', 'Masuk ke DELIVERA')

@section('content')
<div class="auth-grid">
    <div class="auth-aside">
        <div>
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 28px;">
                <div class="brand-logo" style="width: 48px; height: 48px;">
                    <x-icon name="box" :size="26" />
                </div>
                <div>
                    <div style="font-size: 22px; font-weight: 800; letter-spacing: 0.8px;">DELIVERA</div>
                    <div style="font-size: 12px; opacity: 0.78;">AI Order &amp; Delivery Management System</div>
                </div>
            </div>

            <h2 style="font-size: 26px; line-height: 1.25; margin: 0 0 14px;">
                Kelola Pesanan, Armada &amp; Pengiriman dalam Satu Platform Cerdas
            </h2>
            <p style="opacity: 0.85; font-size: 14px; margin: 0 0 24px;">
                Menghubungkan Admin Penjualan, Staff Operasional, Supir/Kurir, Manajer, dan Pelanggan secara terintegrasi dengan dukungan AI Assistant.
            </p>

            <div style="display: grid; gap: 10px; font-size: 13px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span class="badge" style="background: rgba(255,255,255,0.16); color: #fff;">✓</span>
                    <span>Anti-pesanan terlewat dengan kode unik otomatis (ORD-XXXX)</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span class="badge" style="background: rgba(255,255,255,0.16); color: #fff;">✓</span>
                    <span>Tracking pengiriman 5 tahap &amp; bukti foto penerimaan</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span class="badge" style="background: rgba(255,255,255,0.16); color: #fff;">✓</span>
                    <span>AI Customer Chatbot, Order Assistant &amp; Delivery Recommendation</span>
                </div>
            </div>
        </div>

        <div style="font-size: 12px; opacity: 0.7; margin-top: 28px;">
            Project UAS • DELIVERA Logistics Platform
        </div>
    </div>

    <div class="auth-main">
        <h2 style="margin: 0 0 6px; color: var(--navy); font-size: 22px;">Selamat Datang Kembali</h2>
        <p style="margin: 0 0 22px; color: var(--text-muted); font-size: 13.5px;">
            Masuk menggunakan akun Anda untuk mengakses dashboard sesuai peran.
        </p>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="nama@delivera.id" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input id="password" type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; font-size: 13px;">
                <label style="display: flex; align-items: center; gap: 7px; cursor: pointer;">
                    <input type="checkbox" name="remember" value="1">
                    <span>Ingat saya</span>
                </label>
                <a href="{{ route('register') }}">Daftar akun pelanggan</a>
            </div>

            <button type="submit" class="btn btn-purple btn-lg" style="width: 100%;">
                Masuk ke Dashboard
            </button>
        </form>

        <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid var(--border);">
            <div style="font-size: 12px; font-weight: 700; color: var(--navy); text-transform: uppercase; letter-spacing: 0.4px;">
                Akun Demo Cepat (Password: <code>password</code>)
            </div>
            <div class="demo-grid">
                <button type="button" class="demo-pill" data-demo-email="admin@delivera.id" data-demo-password="password">
                    <strong>Admin</strong><br><span style="color: var(--text-muted);">admin@delivera.id</span>
                </button>
                <button type="button" class="demo-pill" data-demo-email="operasional@delivera.id" data-demo-password="password">
                    <strong>Operasional</strong><br><span style="color: var(--text-muted);">operasional@delivera.id</span>
                </button>
                <button type="button" class="demo-pill" data-demo-email="andi@delivera.id" data-demo-password="password">
                    <strong>Supir (Andi)</strong><br><span style="color: var(--text-muted);">andi@delivera.id</span>
                </button>
                <button type="button" class="demo-pill" data-demo-email="pelanggan@majujaya.id" data-demo-password="password">
                    <strong>Pelanggan</strong><br><span style="color: var(--text-muted);">pelanggan@majujaya.id</span>
                </button>
                <button type="button" class="demo-pill" data-demo-email="manajer@delivera.id" data-demo-password="password">
                    <strong>Manajer</strong><br><span style="color: var(--text-muted);">manajer@delivera.id</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
