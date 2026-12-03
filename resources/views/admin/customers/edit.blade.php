@extends('layouts.app')

@section('title', 'Edit Pelanggan')
@section('page_title', 'Edit Data Pelanggan')
@section('page_subtitle', $customer->company_name)

@section('content')
<div class="card" style="max-width: 680px;">
    <form method="POST" action="{{ route('admin.customers.update', $customer) }}">
        @csrf
        @method('PUT')

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Nama Perusahaan / Pelanggan</label>
                <input type="text" name="company_name" value="{{ old('company_name', $customer->company_name) }}" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Nomor Telepon</label>
                <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" class="form-control" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Alamat</label>
            <textarea name="address" rows="3" class="form-control" required>{{ old('address', $customer->address) }}</textarea>
        </div>

        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.customers.index') }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
@endsection
