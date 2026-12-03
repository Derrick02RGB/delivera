@extends('layouts.app')

@section('title', 'Notifikasi')
@section('page_title', 'Notifikasi Sistem')
@section('page_subtitle', 'Pemberitahuan otomatis status pesanan dan pengiriman')

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Semua Notifikasi</h2>
            <p class="card-subtitle">Klik notifikasi untuk menandai sudah dibaca dan membuka halaman terkait.</p>
        </div>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-outline btn-sm">Tandai Semua Dibaca</button>
        </form>
    </div>

    @forelse($notifications as $item)
        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 14px; border-radius: 12px; border: 1px solid var(--border); margin-bottom: 10px; background: {{ $item->is_read ? '#fff' : '#F0F6FF' }};">
            <div>
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                    @if(!$item->is_read)
                        <span class="badge badge-primary">Baru</span>
                    @else
                        <span class="badge badge-secondary">Dibaca</span>
                    @endif
                    <strong style="color: var(--navy);">{{ $item->title }}</strong>
                </div>
                <div style="font-size: 13.5px; color: var(--text);">{{ $item->message }}</div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 5px;">
                    {{ $item->created_at->translatedFormat('d F Y, H:i') }} ({{ $item->created_at->diffForHumans() }})
                </div>
            </div>
            <form method="POST" action="{{ route('notifications.read', $item) }}">
                @csrf
                <button type="submit" class="btn btn-sm {{ $item->is_read ? 'btn-outline' : 'btn-primary' }}">
                    {{ $item->link ? 'Buka' : 'Tandai Dibaca' }}
                </button>
            </form>
        </div>
    @empty
        <p style="color: var(--text-muted); text-align: center; padding: 24px 0;">Belum ada notifikasi.</p>
    @endforelse

    <div class="pagination-wrap">{{ $notifications->links() }}</div>
</div>
@endsection
