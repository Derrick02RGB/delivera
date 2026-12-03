@extends('layouts.app')

@section('title', 'Data Pelanggan')
@section('page_title', 'Manajemen Data Pelanggan')
@section('page_subtitle', 'Kelola daftar perusahaan/pelanggan beserta informasi kontak & alamat')

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Daftar Pelanggan</h2>
        </div>
        <a href="{{ route('admin.customers.create') }}" class="btn btn-primary">+ Tambah Pelanggan</a>
    </div>

    <form method="GET" action="{{ route('admin.customers.index') }}" style="display: flex; gap: 10px; margin-bottom: 16px; max-width: 460px;">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama perusahaan, telepon, atau alamat...">
        <button type="submit" class="btn btn-navy">Cari</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Perusahaan / Pelanggan</th>
                    <th>Akun Login</th>
                    <th>No. Telepon</th>
                    <th>Alamat</th>
                    <th>Total Pesanan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                    <tr>
                        <td><strong>{{ $customer->company_name }}</strong></td>
                        <td>
                            @if($customer->user)
                                {{ $customer->user->email }}<br>
                                <span class="badge badge-success">Aktif</span>
                            @else
                                <span style="color: var(--text-muted);">Belum ada akun</span>
                            @endif
                        </td>
                        <td>{{ $customer->phone }}</td>
                        <td>{{ $customer->address }}</td>
                        <td><span class="badge badge-primary">{{ $customer->orders_count }} pesanan</span></td>
                        <td>
                            <div style="display: flex; gap: 6px;">
                                <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-outline btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" data-confirm="Hapus data pelanggan {{ $customer->company_name }} secara permanen?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline btn-sm" style="color: var(--danger);">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);">Belum ada data pelanggan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">{{ $customers->links() }}</div>
</div>
@endsection
