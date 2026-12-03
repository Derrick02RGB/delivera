@extends('layouts.app')

@section('title', 'Akses Dibatasi')
@section('page_title', 'Akses Dibatasi (403)')
@section('page_subtitle', 'Hak akses halaman tidak sesuai dengan peran akun Anda')

@section('content')
<div class="card" style="max-width: 560px; margin: 40px auto; text-align: center; padding: 36px;">
    <div style="font-size: 42px; font-weight: 800; color: var(--navy);">403</div>
    <h2 style="margin: 8px 0 10px; color: var(--navy);">Akses Tidak Diizinkan</h2>
    <p style="color: var(--text-muted); margin-bottom: 22px;">
        {{ $exception->getMessage() ?: 'Anda tidak memiliki kewenangan untuk membuka halaman atau data ini.' }}
    </p>
    @auth
        <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="btn btn-primary">
            Kembali ke Dashboard Saya
        </a>
    @else
        <a href="{{ route('login') }}" class="btn btn-primary">Ke Halaman Login</a>
    @endauth
</div>
@endsection
