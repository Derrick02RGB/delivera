@extends('layouts.app')

@section('title', 'Tambah Pesanan')
@section('page_title', 'Tambah Pesanan Baru')
@section('page_subtitle', 'Catat pesanan pelanggan dengan kode unik otomatis & bantuan AI Order Assistant')

@section('content')
<div class="grid-main-side">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Formulir Pesanan Baru</h2>
        </div>

        <form method="POST" action="{{ route('admin.orders.store') }}" id="adminOrderForm">
            @csrf
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="customer_id">Pelanggan</label>
                    <select name="customer_id" id="customer_id" class="form-select" required>
                        <option value="">-- Pilih Pelanggan --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" data-address="{{ $c->address }}" @selected(old('customer_id') == $c->id)>
                                {{ $c->company_name }} ({{ $c->phone }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="order_date">Tanggal Pesanan</label>
                    <input type="date" name="order_date" id="order_date" class="form-control" value="{{ old('order_date', now()->toDateString()) }}" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="delivery_address">Alamat Pengiriman</label>
                <textarea name="delivery_address" id="delivery_address" rows="2" class="form-control" placeholder="Alamat lengkap tujuan pengiriman" required>{{ old('delivery_address') }}</textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="notes">Catatan Pesanan (Opsional)</label>
                <textarea name="notes" id="notes" rows="2" class="form-control" placeholder="Contoh: Barang 100 sak, kirim besok pagi, lokasi Batu Aji, pelanggan minta dihubungi sebelum datang">{{ old('notes') }}</textarea>
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <label class="form-label" style="margin-bottom: 0;">Detail Produk / Barang</label>
                    <button type="button" id="addOrderItemBtn" class="btn btn-outline btn-sm">+ Tambah Baris Barang</button>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th style="width: 110px;">Jumlah</th>
                                <th>Harga Satuan</th>
                                <th>Subtotal</th>
                                <th style="width: 80px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="orderItemsBody">
                            <tr>
                                <td>
                                    <select name="items[0][product_id]" class="form-select item-product" required>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}">{{ $p->product_name }} ({{ $p->unit }})</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" name="items[0][quantity]" class="form-control item-qty" min="1" value="10" required></td>
                                <td class="item-price">-</td>
                                <td class="item-subtotal" style="font-weight:700;">-</td>
                                <td><button type="button" class="btn btn-outline btn-sm remove-item-btn">Hapus</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div style="text-align: right; margin-top: 10px; font-size: 15px; font-weight: 800; color: var(--navy);">
                    Total Estimasi: <span id="grandTotalDisplay">Rp 0</span>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Status Awal Pesanan</label>
                <select name="status" class="form-select">
                    <option value="pending">Menunggu Konfirmasi (Periksa dulu)</option>
                    <option value="confirmed">Langsung Dikonfirmasi (Siap dikirim Operasional)</option>
                </select>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="submit" class="btn btn-primary">Simpan Pesanan</button>
                <button type="button" id="analyzeDraftBtn" class="btn btn-purple">
                    <x-icon name="ai" :size="16" />
                    Periksa Kelengkapan dengan AI
                </button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">AI Order Assistant</h2>
                <p class="card-subtitle">Deteksi data kurang lengkap &amp; buat ringkasan otomatis</p>
            </div>
        </div>

        <div id="aiOrderPanel" style="background: var(--bg); border: 1px solid var(--border); border-radius: 12px; padding: 14px; font-size: 13px; white-space: pre-line; min-height: 180px;">
            Klik tombol <strong>"Periksa Kelengkapan dengan AI"</strong> untuk menganalisis pelanggan, alamat, jumlah barang, dan catatan pesanan sebelum disimpan.
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('shared.order-items-script')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const customerSelect = document.getElementById('customer_id');
    const addressInput = document.getElementById('delivery_address');
    if (customerSelect && addressInput) {
        customerSelect.addEventListener('change', () => {
            const opt = customerSelect.options[customerSelect.selectedIndex];
            if (opt && opt.dataset.address && addressInput.value.trim() === '') {
                addressInput.value = opt.dataset.address;
            }
        });
    }

    const analyzeBtn = document.getElementById('analyzeDraftBtn');
    const aiPanel = document.getElementById('aiOrderPanel');
    const form = document.getElementById('adminOrderForm');

    if (analyzeBtn && aiPanel && form) {
        analyzeBtn.addEventListener('click', async () => {
            aiPanel.textContent = 'AI Order Assistant sedang memeriksa kelengkapan draft pesanan...';
            const formData = new FormData(form);
            const items = [];
            document.querySelectorAll('#orderItemsBody tr').forEach((tr) => {
                const pid = tr.querySelector('.item-product')?.value;
                const qty = tr.querySelector('.item-qty')?.value;
                if (pid) items.push({ product_id: pid, quantity: qty });
            });

            try {
                const res = await fetch('{{ route('admin.ai.analyze') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        customer_id: formData.get('customer_id'),
                        order_date: formData.get('order_date'),
                        delivery_address: formData.get('delivery_address'),
                        notes: formData.get('notes'),
                        items,
                    }),
                });
                const data = await res.json();
                aiPanel.innerHTML = window.renderDeliveraMarkdown(data.answer || 'Tidak ada respons.');
            } catch (err) {
                aiPanel.textContent = 'Gagal memanggil AI Order Assistant. Silakan periksa field secara manual.';
            }
        });
    }
});
</script>
@endpush
