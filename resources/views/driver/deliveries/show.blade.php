@extends('layouts.app')

@section('title', 'Detail Pengiriman '.$delivery->delivery_code)
@section('page_title', 'Detail Tugas '.$delivery->delivery_code)
@section('page_subtitle', 'Pesanan '.$delivery->order?->order_code.' — '.$delivery->order?->customer?->company_name)

@section('content')
<div style="margin-bottom: 14px;">
    <a href="{{ route('driver.deliveries.index') }}" class="btn btn-outline">← Daftar Tugas Saya</a>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Informasi Pengiriman</h2>
                <p class="card-subtitle">Jadwal: {{ $delivery->delivery_date?->translatedFormat('d F Y') }}</p>
            </div>
            <span class="badge {{ $delivery->status_badge }}">{{ $delivery->status_label }}</span>
        </div>

        <p><strong>Pelanggan:</strong> {{ $delivery->order?->customer?->company_name }}</p>
        <p><strong>Telepon:</strong> <a href="tel:{{ $delivery->order?->customer?->phone }}">{{ $delivery->order?->customer?->phone }}</a></p>
        <p><strong>Alamat Tujuan:</strong> {{ $delivery->order?->delivery_address }}</p>
        <p><strong>Armada:</strong> {{ $delivery->vehicle ? $delivery->vehicle->vehicle_type.' ('.$delivery->vehicle->vehicle_number.')' : '-' }}</p>
        <p><strong>Catatan:</strong> {{ $delivery->notes ?: ($delivery->order?->notes ?: '-') }}</p>

        <h3 style="font-size: 14px; color: var(--navy); margin: 16px 0 8px;">Muatan Barang</h3>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($delivery->order?->items ?? [] as $item)
                        <tr>
                            <td>{{ $item->product?->product_name }}</td>
                            <td><strong>{{ $item->quantity }} {{ $item->product?->unit }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div>
        @if(!in_array($delivery->status, ['delivered', 'cancelled']))
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Perbarui Status Pengiriman</h2>
                </div>
                <form method="POST" action="{{ route('driver.deliveries.status', $delivery) }}">
                    @csrf
                    <div class="form-group">
                        <label class="form-label">Status Baru</label>
                        <select name="status" class="form-select" required>
                            <option value="preparing" @selected($delivery->status === 'preparing')>Persiapan Pengiriman (Muat Barang)</option>
                            <option value="on_delivery" @selected($delivery->status === 'on_delivery')>Dalam Perjalanan (Mulai Kirim)</option>
                            <option value="delayed" @selected($delivery->status === 'delayed')>Tertunda (Kendala di Jalan)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Catatan Lapangan (Opsional)</label>
                        <input type="text" name="description" class="form-control" placeholder="Contoh: Armada berangkat menuju lokasi Batam Centre">
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">Simpan Pembaruan Status</button>
                </form>
            </div>

            <div class="card" id="upload-proof">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Upload Bukti Barang Diterima</h2>
                        <p class="card-subtitle">Status otomatis menjadi Barang Diterima setelah bukti diunggah</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('driver.deliveries.proof', $delivery) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group">
                        <label class="form-label">Nama Penerima Barang</label>
                        <input type="text" name="recipient_name" class="form-control" placeholder="Contoh: Pak Hendra / Security" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Foto Bukti Penerimaan / Surat Jalan (JPG/PNG/WEBP)</label>
                        <input type="file" name="photo" id="proofPhotoInput" accept="image/*" class="form-control" required>
                        <div id="proofPhotoPreviewWrap" style="display: none; margin-top: 10px;">
                            <img id="proofPhotoPreview" alt="Pratinjau Foto Bukti" style="width: 100%; max-height: 210px; object-fit: cover; border-radius: 10px; border: 1px solid var(--border);">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Catatan Serah Terima (Opsional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="Barang diterima lengkap dan baik">
                    </div>
                    <button type="submit" class="btn btn-success btn-lg" style="width: 100%;">
                        <x-icon name="camera" :size="18" /> Upload Bukti &amp; Selesaikan Pengiriman
                    </button>
                </form>
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Riwayat &amp; Bukti</h2>
            </div>
            @if($delivery->proofs->isNotEmpty())
                @foreach($delivery->proofs as $proof)
                    <div style="border: 1px solid var(--border); border-radius: 12px; padding: 12px; margin-bottom: 14px;">
                        <img src="{{ route('proofs.photo', $proof) }}" alt="Bukti Penerimaan" style="width: 100%; max-height: 240px; object-fit: cover; border-radius: 8px; margin-bottom: 8px;">
                        <div><strong>Diterima Oleh:</strong> {{ $proof->recipient_name }}</div>
                        <div style="font-size: 12.5px; color: var(--text-muted);">{{ $proof->received_at?->translatedFormat('d M Y H:i') }}</div>
                    </div>
                @endforeach
            @endif

            <div class="timeline">
                @foreach($delivery->histories as $h)
                    <div class="timeline-item">
                        <strong>{{ $h->status_label }}</strong>
                        <div style="font-size: 13px;">{{ $h->description }}</div>
                        <div style="font-size: 11.5px; color: var(--text-muted);">{{ $h->updater?->name }} • {{ $h->created_at?->translatedFormat('d M Y H:i') }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('proofPhotoInput')?.addEventListener('change', function () {
    const file = this.files && this.files[0];
    const wrap = document.getElementById('proofPhotoPreviewWrap');
    const img = document.getElementById('proofPhotoPreview');
    if (!file || !wrap || !img) {
        if (wrap) wrap.style.display = 'none';
        return;
    }
    const reader = new FileReader();
    reader.onload = (e) => {
        img.src = e.target.result;
        wrap.style.display = 'block';
    };
    reader.readAsDataURL(file);
});
</script>
@endpush
