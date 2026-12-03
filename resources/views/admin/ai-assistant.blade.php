@extends('layouts.app')

@section('title', 'AI Order Assistant')
@section('page_title', 'AI Order Assistant')
@section('page_subtitle', 'Membantu Admin memeriksa kelengkapan informasi & meringkas catatan pesanan')

@section('content')
<div class="ai-banner">
    <h2 style="margin: 0 0 4px;">AI Order Assistant untuk Admin</h2>
    <p style="margin: 0; opacity: 0.9; font-size: 13.5px;">
        Periksa kelengkapan informasi pesanan, rangkum instruksi catatan pelanggan, dan identifikasi pesanan mendesak sebelum dikonfirmasi.
    </p>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Analisis Draft / Catatan Pesanan</h2>
        </div>

        <form method="POST" action="{{ route('admin.ai.analyze') }}">
            @csrf
            <div class="form-group">
                <label class="form-label">Pelanggan</label>
                <select name="customer_id" class="form-select">
                    <option value="">-- Pilih Pelanggan --</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->company_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Tanggal Pesanan</label>
                    <input type="date" name="order_date" value="{{ old('order_date', now()->toDateString()) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Produk Utama</label>
                    <select name="items[0][product_id]" class="form-select">
                        <option value="">-- Pilih Produk --</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}">{{ $p->product_name }} ({{ $p->unit }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Jumlah</label>
                    <input type="number" name="items[0][quantity]" value="{{ old('items.0.quantity', 100) }}" min="0" class="form-control">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Alamat Pengiriman</label>
                <input type="text" name="delivery_address" value="{{ old('delivery_address') }}" class="form-control" placeholder="Contoh: Jl. Brigjen Katamso Km 4, Batu Aji, Batam">
            </div>
            <div class="form-group">
                <label class="form-label">Catatan Pesanan (untuk diringkas AI)</label>
                <textarea name="notes" rows="3" class="form-control" placeholder="Barang 100 sak, kirim besok pagi, lokasi Batu Aji, pelanggan minta dihubungi sebelum datang">{{ old('notes', 'Barang 100 sak, kirim besok pagi, lokasi Batu Aji, pelanggan minta dihubungi sebelum datang') }}</textarea>
            </div>
            <button type="submit" class="btn btn-purple">Analisis dengan AI</button>
        </form>

        @if(session('ai_result'))
            <div style="margin-top: 16px; padding: 14px; border-radius: 12px; background: var(--bg); border: 1px solid var(--border);">
                <x-ai-text :text="session('ai_result')['answer']" />
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Pesanan Menunggu Pemeriksaan Admin ({{ $pendingOrders->count() }})</h2>
        </div>
        @forelse($pendingOrders as $order)
            <div style="padding: 12px; border: 1px solid var(--border); border-radius: 12px; margin-bottom: 10px;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <strong>{{ $order->order_code }} — {{ $order->customer?->company_name }}</strong>
                    <div style="display: flex; gap: 6px;">
                        <form method="POST" action="{{ route('admin.ai.analyze') }}">
                            @csrf
                            <input type="hidden" name="order_id" value="{{ $order->id }}">
                            <button type="submit" class="btn btn-purple btn-sm">Analisis AI</button>
                        </form>
                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-primary btn-sm">Periksa</a>
                    </div>
                </div>
                <div style="font-size: 13px; margin-top: 4px;">{{ $order->item_summary }}</div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                    Alamat: {{ $order->delivery_address }}<br>
                    Catatan: {{ $order->notes ?: '-' }}
                </div>
            </div>
        @empty
            <p style="color: var(--text-muted);">Semua pesanan sudah diperiksa &amp; dikonfirmasi.</p>
        @endforelse

        @if($history->isNotEmpty())
            <h3 style="font-size: 14px; color: var(--navy); margin: 18px 0 10px;">Riwayat Analisis AI</h3>
            @foreach($history as $h)
                <div style="padding: 10px 0; border-bottom: 1px solid #F1F5F9; font-size: 12.5px;">
                    <strong>{{ $h->question }}</strong>
                    <div style="color: var(--text-muted); margin-top: 3px;">
                        <x-ai-text :text="\Illuminate\Support\Str::limit($h->answer, 220)" />
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>
@endsection
