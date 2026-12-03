<?php

namespace Database\Seeders;

use App\Models\AiConversation;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryHistory;
use App\Models\DeliveryProof;
use App\Models\Driver;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DeliveraSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Users (5 roles: Admin, Staff Operasional, Supir/Kurir, Pelanggan, Manajer)
        $admin = User::create([
            'name' => 'Rina Kartika (Admin)',
            'email' => 'admin@delivera.id',
            'password' => $password,
            'role' => User::ROLE_ADMIN,
            'phone' => '081270001001',
            'is_active' => true,
        ]);

        $operational = User::create([
            'name' => 'Bagus Pratama (Operasional)',
            'email' => 'operasional@delivera.id',
            'password' => $password,
            'role' => User::ROLE_OPERATIONAL,
            'phone' => '081270001002',
            'is_active' => true,
        ]);

        $driverUser1 = User::create([
            'name' => 'Andi Wijaya',
            'email' => 'andi@delivera.id',
            'password' => $password,
            'role' => User::ROLE_DRIVER,
            'phone' => '081270001003',
            'is_active' => true,
        ]);

        $driverUser2 = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@delivera.id',
            'password' => $password,
            'role' => User::ROLE_DRIVER,
            'phone' => '081270001004',
            'is_active' => true,
        ]);

        $customerUser1 = User::create([
            'name' => 'Hendra Gunawan',
            'email' => 'pelanggan@majujaya.id',
            'password' => $password,
            'role' => User::ROLE_CUSTOMER,
            'phone' => '081277889900',
            'is_active' => true,
        ]);

        $customerUser2 = User::create([
            'name' => 'Siti Rahmawati',
            'email' => 'pelanggan@suksesabadi.id',
            'password' => $password,
            'role' => User::ROLE_CUSTOMER,
            'phone' => '081366554433',
            'is_active' => true,
        ]);

        $manager = User::create([
            'name' => 'Derrick Tan (Manajer)',
            'email' => 'manajer@delivera.id',
            'password' => $password,
            'role' => User::ROLE_MANAGER,
            'phone' => '081270001005',
            'is_active' => true,
        ]);

        // 2. Customers
        $customer1 = Customer::create([
            'user_id' => $customerUser1->id,
            'company_name' => 'PT Maju Jaya',
            'address' => 'Jl. Engku Putri No. 18, Batam Centre, Batam',
            'phone' => '081277889900',
        ]);

        $customer2 = Customer::create([
            'user_id' => $customerUser2->id,
            'company_name' => 'CV Sukses Abadi',
            'address' => 'Komplek Industri Batu Ampar Blok C-12, Batam',
            'phone' => '081366554433',
        ]);

        $customer3 = Customer::create([
            'user_id' => null,
            'company_name' => 'PT Karya Nusantara',
            'address' => 'Jl. Brigjen Katamso Km 4, Batu Aji, Batam',
            'phone' => '081177112233',
        ]);

        // 3. Products
        $semen = Product::create([
            'product_name' => 'Semen Portland 50kg',
            'description' => 'Semen bangunan serbaguna mutu SNI per sak 50 kg.',
            'unit' => 'sak',
            'price' => 65000,
            'is_active' => true,
        ]);

        $besi = Product::create([
            'product_name' => 'Besi Beton 10mm',
            'description' => 'Besi tulangan ulir/polos standar konstruksi panjang 12 meter.',
            'unit' => 'batang',
            'price' => 78000,
            'is_active' => true,
        ]);

        $pasir = Product::create([
            'product_name' => 'Pasir Bangunan Cuci',
            'description' => 'Pasir cor bersih bebas lumpur untuk campuran beton.',
            'unit' => 'm3',
            'price' => 320000,
            'is_active' => true,
        ]);

        $keramik = Product::create([
            'product_name' => 'Keramik Lantai 40x40',
            'description' => 'Keramik lantai motif granit matte isi 6 keping per dus.',
            'unit' => 'dus',
            'price' => 95000,
            'is_active' => true,
        ]);

        $cat = Product::create([
            'product_name' => 'Cat Tembok Eksterior 25kg',
            'description' => 'Cat pelapis anti cuaca kemasan pail 25 kg.',
            'unit' => 'pail',
            'price' => 420000,
            'is_active' => true,
        ]);

        // 4. Vehicles
        $truck1 = Vehicle::create([
            'vehicle_number' => 'B 1234 XX',
            'vehicle_type' => 'Truk Engkel',
            'capacity' => '250 sak / 5 Ton',
            'max_capacity_units' => 250,
            'status' => Vehicle::STATUS_IN_USE,
        ]);

        $truck2 = Vehicle::create([
            'vehicle_number' => 'BP 8821 AB',
            'vehicle_type' => 'Truk Box',
            'capacity' => '400 unit / 8 Ton',
            'max_capacity_units' => 400,
            'status' => Vehicle::STATUS_AVAILABLE,
        ]);

        $pickup = Vehicle::create([
            'vehicle_number' => 'BP 4410 CD',
            'vehicle_type' => 'Mobil Pickup',
            'capacity' => '80 unit / 1.5 Ton',
            'max_capacity_units' => 80,
            'status' => Vehicle::STATUS_AVAILABLE,
        ]);

        // 5. Drivers
        $driver1 = Driver::create([
            'user_id' => $driverUser1->id,
            'license_number' => 'SIM-B1-8890123',
            'vehicle_id' => $truck1->id,
            'status' => Driver::STATUS_ON_DUTY,
        ]);

        $driver2 = Driver::create([
            'user_id' => $driverUser2->id,
            'license_number' => 'SIM-B1-7765432',
            'vehicle_id' => $truck2->id,
            'status' => Driver::STATUS_AVAILABLE,
        ]);

        // 6. Orders + Items + Deliveries + Histories + Proofs
        // ORD-0001: Preparing / Scheduled (Sesuai Skenario Demo & Contoh di Rancangan)
        $ord1 = Order::create([
            'order_code' => 'ORD-0001',
            'customer_id' => $customer1->id,
            'order_date' => now()->toDateString(),
            'delivery_address' => 'Jl. Engku Putri No. 18, Batam Centre, Batam',
            'notes' => 'Kirim pagi, hubungi Pak Hendra sebelum truk tiba di lokasi.',
            'total_amount' => 6500000,
            'status' => Order::STATUS_PREPARING,
            'confirmed_by' => $admin->id,
            'confirmed_at' => now()->subHours(5),
            'created_by' => $admin->id,
        ]);
        OrderItem::create([
            'order_id' => $ord1->id,
            'product_id' => $semen->id,
            'quantity' => 100,
            'unit_price' => 65000,
            'subtotal' => 6500000,
        ]);
        $del1 = Delivery::create([
            'delivery_code' => 'DEL-0001',
            'order_id' => $ord1->id,
            'driver_id' => $driver1->id,
            'vehicle_id' => $truck1->id,
            'delivery_date' => now()->addDay()->toDateString(),
            'estimated_arrival' => now()->addDay()->setTime(10, 30),
            'status' => Delivery::STATUS_PREPARING,
            'notes' => 'Prioritas pengiriman pagi ke Batam Centre.',
            'assigned_by' => $operational->id,
        ]);
        DeliveryHistory::create([
            'delivery_id' => $del1->id,
            'status' => Delivery::STATUS_SCHEDULED,
            'description' => 'Pengiriman dijadwalkan dengan supir Andi Wijaya (Truk B 1234 XX).',
            'updated_by' => $operational->id,
            'created_at' => now()->subHours(4),
        ]);
        DeliveryHistory::create([
            'delivery_id' => $del1->id,
            'status' => Delivery::STATUS_PREPARING,
            'description' => 'Barang 100 sak semen sedang dimuat dan disiapkan di gudang.',
            'updated_by' => $driverUser1->id,
            'created_at' => now()->subHours(2),
        ]);

        // ORD-0002: On Delivery (Active trip by Andi)
        $ord2 = Order::create([
            'order_code' => 'ORD-0002',
            'customer_id' => $customer1->id,
            'order_date' => now()->subDay()->toDateString(),
            'delivery_address' => 'Proyek Ruko Harbour Bay Blok B-7, Batam',
            'notes' => 'Bongkar muat lewat gerbang selatan proyek.',
            'total_amount' => 5600000,
            'status' => Order::STATUS_ON_DELIVERY,
            'confirmed_by' => $admin->id,
            'confirmed_at' => now()->subDay()->addHour(),
            'created_by' => $customerUser1->id,
        ]);
        OrderItem::create([
            'order_id' => $ord2->id,
            'product_id' => $besi->id,
            'quantity' => 50,
            'unit_price' => 78000,
            'subtotal' => 3900000,
        ]);
        OrderItem::create([
            'order_id' => $ord2->id,
            'product_id' => $keramik->id,
            'quantity' => 20,
            'unit_price' => 85000,
            'subtotal' => 1700000,
        ]);
        $del2 = Delivery::create([
            'delivery_code' => 'DEL-0002',
            'order_id' => $ord2->id,
            'driver_id' => $driver1->id,
            'vehicle_id' => $truck1->id,
            'delivery_date' => now()->toDateString(),
            'estimated_arrival' => now()->addHours(2),
            'status' => Delivery::STATUS_ON_DELIVERY,
            'notes' => 'Dalam perjalanan menuju Harbour Bay.',
            'assigned_by' => $operational->id,
        ]);
        DeliveryHistory::create([
            'delivery_id' => $del2->id,
            'status' => Delivery::STATUS_SCHEDULED,
            'description' => 'Pengiriman dijadwalkan untuk hari ini oleh Staff Operasional.',
            'updated_by' => $operational->id,
            'created_at' => now()->subHours(6),
        ]);
        DeliveryHistory::create([
            'delivery_id' => $del2->id,
            'status' => Delivery::STATUS_ON_DELIVERY,
            'description' => 'Supir Andi Wijaya memulai perjalanan menuju lokasi pelanggan.',
            'updated_by' => $driverUser1->id,
            'created_at' => now()->subHour(),
        ]);

        // ORD-0003: Confirmed (Ready for Operational to schedule!)
        $ord3 = Order::create([
            'order_code' => 'ORD-0003',
            'customer_id' => $customer2->id,
            'order_date' => now()->toDateString(),
            'delivery_address' => 'Komplek Industri Batu Ampar Blok C-12, Batam',
            'notes' => 'Mohon dikirim dengan truk box agar cat dan keramik terlindung hujan.',
            'total_amount' => 4560000,
            'status' => Order::STATUS_CONFIRMED,
            'confirmed_by' => $admin->id,
            'confirmed_at' => now()->subHours(3),
            'created_by' => $customerUser2->id,
        ]);
        OrderItem::create([
            'order_id' => $ord3->id,
            'product_id' => $keramik->id,
            'quantity' => 30,
            'unit_price' => 95000,
            'subtotal' => 2850000,
        ]);
        OrderItem::create([
            'order_id' => $ord3->id,
            'product_id' => $cat->id,
            'quantity' => 4,
            'unit_price' => 420000,
            'subtotal' => 1680000,
        ]);
        $ord3->update(['total_amount' => 4530000]);

        // ORD-0004: Pending (Waiting for Admin confirmation!)
        $ord4 = Order::create([
            'order_code' => 'ORD-0004',
            'customer_id' => $customer3->id,
            'order_date' => now()->toDateString(),
            'delivery_address' => 'Jl. Brigjen Katamso Km 4, Batu Aji, Batam',
            'notes' => 'Barang 60 sak semen & 10 m3 pasir, kirim besok pagi, hubungi mandor sebelum datang.',
            'total_amount' => 7100000,
            'status' => Order::STATUS_PENDING,
            'created_by' => $admin->id,
        ]);
        OrderItem::create([
            'order_id' => $ord4->id,
            'product_id' => $semen->id,
            'quantity' => 60,
            'unit_price' => 65000,
            'subtotal' => 3900000,
        ]);
        OrderItem::create([
            'order_id' => $ord4->id,
            'product_id' => $pasir->id,
            'quantity' => 10,
            'unit_price' => 320000,
            'subtotal' => 3200000,
        ]);

        // ORD-0005 & ORD-0006: Delivered (Historical data for Reports & AI Estimation!)
        $sampleProofPath = $this->createSampleProofImage();

        $ord5 = Order::create([
            'order_code' => 'ORD-0005',
            'customer_id' => $customer1->id,
            'order_date' => now()->subDays(3)->toDateString(),
            'delivery_address' => 'Jl. Engku Putri No. 18, Batam Centre, Batam',
            'notes' => 'Pengiriman tahap awal proyek.',
            'total_amount' => 5200000,
            'status' => Order::STATUS_DELIVERED,
            'confirmed_by' => $admin->id,
            'confirmed_at' => now()->subDays(3)->addHour(),
            'customer_confirmed_at' => now()->subDays(2)->addHours(5),
            'created_by' => $customerUser1->id,
        ]);
        OrderItem::create([
            'order_id' => $ord5->id,
            'product_id' => $semen->id,
            'quantity' => 80,
            'unit_price' => 65000,
            'subtotal' => 5200000,
        ]);
        $del5 = Delivery::create([
            'delivery_code' => 'DEL-0005',
            'order_id' => $ord5->id,
            'driver_id' => $driver2->id,
            'vehicle_id' => $truck2->id,
            'delivery_date' => now()->subDays(2)->toDateString(),
            'estimated_arrival' => now()->subDays(2)->setTime(11, 0),
            'status' => Delivery::STATUS_DELIVERED,
            'notes' => 'Pengiriman selesai tepat waktu.',
            'assigned_by' => $operational->id,
        ]);
        DeliveryHistory::create([
            'delivery_id' => $del5->id,
            'status' => Delivery::STATUS_SCHEDULED,
            'description' => 'Pengiriman dijadwalkan bersama Budi Santoso (BP 8821 AB).',
            'updated_by' => $operational->id,
            'created_at' => now()->subDays(3)->addHours(2),
        ]);
        DeliveryHistory::create([
            'delivery_id' => $del5->id,
            'status' => Delivery::STATUS_ON_DELIVERY,
            'description' => 'Armada berangkat dari gudang menuju Batam Centre.',
            'updated_by' => $driverUser2->id,
            'created_at' => now()->subDays(2)->setTime(8, 30),
        ]);
        DeliveryHistory::create([
            'delivery_id' => $del5->id,
            'status' => Delivery::STATUS_DELIVERED,
            'description' => 'Barang diterima lengkap oleh Kepala Gudang Proyek (Pak Agus).',
            'updated_by' => $driverUser2->id,
            'created_at' => now()->subDays(2)->setTime(10, 45),
        ]);
        DeliveryProof::create([
            'delivery_id' => $del5->id,
            'photo' => $sampleProofPath,
            'recipient_name' => 'Agus Setiawan (Kepala Proyek)',
            'notes' => '80 sak semen diterima dalam kondisi utuh dan kering.',
            'received_at' => now()->subDays(2)->setTime(10, 45),
            'uploaded_by' => $driverUser2->id,
        ]);

        // ORD-0006: Delivered 4 days ago
        $ord6 = Order::create([
            'order_code' => 'ORD-0006',
            'customer_id' => $customer2->id,
            'order_date' => now()->subDays(5)->toDateString(),
            'delivery_address' => 'Komplek Industri Batu Ampar Blok C-12, Batam',
            'notes' => 'Kirim siang.',
            'total_amount' => 3900000,
            'status' => Order::STATUS_DELIVERED,
            'confirmed_by' => $admin->id,
            'confirmed_at' => now()->subDays(5)->addHours(2),
            'customer_confirmed_at' => now()->subDays(4)->addHours(6),
            'created_by' => $customerUser2->id,
        ]);
        OrderItem::create([
            'order_id' => $ord6->id,
            'product_id' => $besi->id,
            'quantity' => 50,
            'unit_price' => 78000,
            'subtotal' => 3900000,
        ]);
        $del6 = Delivery::create([
            'delivery_code' => 'DEL-0006',
            'order_id' => $ord6->id,
            'driver_id' => $driver1->id,
            'vehicle_id' => $truck1->id,
            'delivery_date' => now()->subDays(4)->toDateString(),
            'estimated_arrival' => now()->subDays(4)->setTime(14, 30),
            'status' => Delivery::STATUS_DELIVERED,
            'notes' => 'Selesai dikirim.',
            'assigned_by' => $operational->id,
        ]);
        DeliveryHistory::create([
            'delivery_id' => $del6->id,
            'status' => Delivery::STATUS_DELIVERED,
            'description' => 'Barang diterima di gudang Batu Ampar.',
            'updated_by' => $driverUser1->id,
            'created_at' => now()->subDays(4)->setTime(14, 15),
        ]);
        DeliveryProof::create([
            'delivery_id' => $del6->id,
            'photo' => $sampleProofPath,
            'recipient_name' => 'Siti Rahmawati',
            'notes' => 'Besi beton 50 batang diterima sesuai surat jalan.',
            'received_at' => now()->subDays(4)->setTime(14, 15),
            'uploaded_by' => $driverUser1->id,
        ]);

        // ORD-0007: Cancelled
        $ord7 = Order::create([
            'order_code' => 'ORD-0007',
            'customer_id' => $customer3->id,
            'order_date' => now()->subDays(2)->toDateString(),
            'delivery_address' => 'Jl. Brigjen Katamso Km 4, Batu Aji, Batam',
            'notes' => 'Dibatalkan pelanggan karena perubahan jadwal proyek.',
            'total_amount' => 1900000,
            'status' => Order::STATUS_CANCELLED,
            'created_by' => $admin->id,
        ]);
        OrderItem::create([
            'order_id' => $ord7->id,
            'product_id' => $keramik->id,
            'quantity' => 20,
            'unit_price' => 95000,
            'subtotal' => 1900000,
        ]);

        // 7. Notifications
        Notification::create([
            'user_id' => $admin->id,
            'title' => 'Pesanan Baru Menunggu Konfirmasi',
            'message' => 'Pesanan ORD-0004 dari PT Karya Nusantara (Rp 7.100.000) menunggu pemeriksaan dan konfirmasi.',
            'type' => 'order',
            'link' => '/admin/orders/'.$ord4->id,
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $operational->id,
            'title' => 'Pesanan Siap Dijadwalkan',
            'message' => 'Pesanan ORD-0003 dari CV Sukses Abadi telah dikonfirmasi Admin dan siap dijadwalkan pengirimannya.',
            'type' => 'delivery',
            'link' => '/operational/incoming',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $driverUser1->id,
            'title' => 'Tugas Pengiriman Baru: DEL-0001',
            'message' => 'Anda ditugaskan mengirim pesanan ORD-0001 (100 sak Semen) ke PT Maju Jaya besok pagi.',
            'type' => 'delivery',
            'link' => '/driver/deliveries/'.$del1->id,
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $customerUser1->id,
            'title' => 'Pesanan ORD-0002 Dalam Perjalanan',
            'message' => 'Supir Andi Wijaya (Truk B 1234 XX) sedang dalam perjalanan mengantar pesanan ORD-0002.',
            'type' => 'delivery',
            'link' => '/customer/tracking?order=ORD-0002',
            'is_read' => false,
        ]);

        // 8. Sample AI Conversations
        AiConversation::create([
            'user_id' => $customerUser1->id,
            'context_type' => 'chatbot',
            'order_id' => $ord1->id,
            'question' => 'Halo, pesanan saya ORD-0001 sudah sampai mana?',
            'answer' => "Halo! Saya sudah memeriksa data pesanan **ORD-0001** (PT Maju Jaya) di database DELIVERA:\n- **Barang:** Semen Portland 50kg (100 sak)\n- **Status Pengiriman:** Persiapan Pengiriman (DEL-0001)\n- **Jadwal Kirim:** ".now()->addDay()->translatedFormat('d F Y')."\n- **Supir & Armada:** Andi Wijaya (Truk Engkel B 1234 XX)\nBarang Anda sedang disiapkan di gudang untuk pengiriman besok pagi.",
            'provider' => 'local',
        ]);
    }

    private function createSampleProofImage(): string
    {
        $relativePath = 'delivery_proofs/sample-bukti-terima.svg';
        $svg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="640" height="400" viewBox="0 0 640 400">
  <rect width="640" height="400" rx="16" fill="#F3F6FB"/>
  <rect x="24" y="24" width="592" height="352" rx="14" fill="#FFFFFF" stroke="#D5E1F2" stroke-width="2"/>
  <rect x="24" y="24" width="592" height="68" rx="14" fill="#173B75"/>
  <text x="48" y="64" fill="#FFFFFF" font-family="Arial, sans-serif" font-size="22" font-weight="bold">DELIVERA — BUKTI PENERIMAAN BARANG</text>
  <rect x="48" y="118" width="220" height="190" rx="10" fill="#E8F0FC" stroke="#3478D4" stroke-dasharray="6 4"/>
  <path d="M90 245 L145 185 L188 228 L215 198 L250 245 Z" fill="#3478D4" opacity="0.75"/>
  <circle cx="122" cy="158" r="16" fill="#8B78E6"/>
  <text x="158" y="285" text-anchor="middle" fill="#173B75" font-family="Arial, sans-serif" font-size="13" font-weight="bold">Dokumentasi Serah Terima</text>
  <text x="296" y="146" fill="#173B75" font-family="Arial, sans-serif" font-size="16" font-weight="bold">Status: DITERIMA LENGKAP</text>
  <text x="296" y="182" fill="#475569" font-family="Arial, sans-serif" font-size="14">Penerima: Perwakilan Pelanggan</text>
  <text x="296" y="210" fill="#475569" font-family="Arial, sans-serif" font-size="14">Kondisi: Barang Utuh &amp; Sesuai Surat Jalan</text>
  <text x="296" y="238" fill="#475569" font-family="Arial, sans-serif" font-size="14">Verifikasi: Tercatat di Sistem DELIVERA</text>
  <rect x="296" y="266" width="190" height="40" rx="8" fill="#DCFCE7"/>
  <text x="391" y="291" text-anchor="middle" fill="#15803D" font-family="Arial, sans-serif" font-size="14" font-weight="bold">TERVERIFIKASI</text>
</svg>
SVG;

        Storage::disk('public')->put($relativePath, $svg);

        return $relativePath;
    }
}
