@extends('layouts.app')

@section('title', 'Pesanan Masuk')
@section('page_title', 'Pesanan Masuk Siap Kirim')
@section('page_subtitle', 'Pesanan terkonfirmasi Admin yang siap dijadwalkan pengirimannya')

@section('content')
@if($pendingCount > 0)
    <div class="alert alert-info">
        <div>
            Terdapat <strong>{{ $pendingCount }} pesanan</strong> yang masih berstatus <em>Menunggu Konfirmasi Admin</em>. Sesuai aturan sistem, pesanan tersebut baru dapat dijadwalkan setelah dikonfirmasi oleh Admin.
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Daftar Pesanan Terkonfirmasi</h2>
        </div>
        <a href="{{ route('operational.ai.index') }}" class="btn btn-purple btn-sm">
            <x-icon name="ai" :size="16" /> Rekomendasi Jadwal AI
        </a>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Barang &amp; Jumlah</th>
                    <th>Alamat Tujuan</th>
                    <th>Tgl Pesanan</th>
                    <th>Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($confirmedOrders as $order)
                    <tr>
                        <td><strong>{{ $order->order_code }}</strong></td>
                        <td>{{ $order->customer?->company_name }}</td>
                        <td>{{ $order->item_summary }}</td>
                        <td>{{ $order->delivery_address }}</td>
                        <td>{{ $order->order_date?->format('d/m/Y') }}</td>
                        <td>{{ $order->notes ?: '-' }}</td>
                        <td>
                            <a href="{{ route('operational.deliveries.create', $order) }}" class="btn btn-primary btn-sm">
                                Atur Jadwal &amp; Supir
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:24px;">Semua pesanan terkonfirmasi sudah dijadwalkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $confirmedOrders->links() }}</div>
</div>
@endsection
