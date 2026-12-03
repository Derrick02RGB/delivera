@extends('layouts.app')

@section('title', 'Tugas Saya')
@section('page_title', 'Daftar Tugas Pengiriman Saya')
@section('page_subtitle', 'Hanya menampilkan pengiriman yang ditugaskan kepada akun supir Anda')

@section('content')
<div class="card">
    <form method="GET" action="{{ route('driver.deliveries.index') }}" style="display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; align-items: center;">
        <select name="status" class="form-select" style="max-width: 220px;">
            <option value="">Semua Status</option>
            @foreach(\App\Models\Delivery::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <label style="display: flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
            <input type="checkbox" name="today" value="1" @checked(request()->boolean('today'))>
            <span>Jadwal Hari Ini Saja</span>
        </label>
        <button type="submit" class="btn btn-navy">Filter</button>
        <a href="{{ route('driver.deliveries.index') }}" class="btn btn-outline">Reset</a>
    </form>

    @forelse($deliveries as $del)
        <div style="border: 1px solid var(--border); border-radius: 14px; padding: 16px; margin-bottom: 12px;">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div>
                    <strong style="color: var(--navy); font-size: 15px;">{{ $del->delivery_code }} — {{ $del->order?->order_code }}</strong>
                    <div style="font-size: 13px;">{{ $del->order?->customer?->company_name }} • {{ $del->delivery_date?->translatedFormat('d M Y') }}</div>
                    <div style="font-size: 12.5px; color: var(--text-muted);">{{ $del->order?->delivery_address }}</div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span class="badge {{ $del->status_badge }}">{{ $del->status_label }}</span>
                    <a href="{{ route('driver.deliveries.show', $del) }}" class="btn btn-primary btn-sm">Detail</a>
                </div>
            </div>
        </div>
    @empty
        <p style="color: var(--text-muted);">Belum ada tugas pengiriman.</p>
    @endforelse

    <div class="pagination-wrap">{{ $deliveries->links() }}</div>
</div>
@endsection
