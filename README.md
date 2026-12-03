# DELIVERA — AI Order & Delivery Management System

Platform web berbasis **Laravel + MySQL** untuk mengelola seluruh siklus pesanan pelanggan hingga pengiriman barang, lengkap dengan **AI Assistant** (Customer AI Chatbot, AI Order Assistant, dan AI Delivery Recommendation).

## Peran Pengguna (5 Role)
1. **Admin (`admin@delivera.id`)** — Kelola pesanan, konfirmasi pesanan, CRUD pelanggan, CRUD produk, manajemen akun pengguna, laporan, dan AI Order Assistant.
2. **Staff Operasional (`operasional@delivera.id`)** — Kelola pesanan siap kirim, jadwalkan pengiriman, tugaskan supir & armada, pantau tracking, dan AI Delivery Recommendation.
3. **Supir / Kurir (`andi@delivera.id`, `budi@delivera.id`)** — Lihat daftar tugas pengiriman mobile-friendly, perbarui status pengiriman, dan unggah foto bukti penerimaan.
4. **Pelanggan (`pelanggan@majujaya.id`, `pelanggan@suksesabadi.id`)** — Buat pesanan, pantau tracking 5 tahap, konfirmasi penerimaan barang, cetak bukti pesanan, dan gunakan AI Chatbot.
5. **Manajer (`manajer@delivera.id`)** — Pantau dashboard kinerja, monitoring pesanan & tracking, laporan & ekspor CSV/PDF, serta AI Insight.

*(Password seluruh akun demo seeder: `password`)*

## Instalasi Lokal (Laragon / MySQL)
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

## Konfigurasi AI (Opsional)
Atur variabel berikut di `.env` (jika kosong, sistem otomatis menggunakan fallback cerdas berbasis database lokal DELIVERA):
```env
AI_PROVIDER=auto
GEMINI_API_KEY=
OPENAI_API_KEY=
```
