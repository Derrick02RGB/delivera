@php
    $user = auth()->user();
    $unreadCount = $user ? \App\Models\Notification::where('user_id', $user->id)->where('is_read', false)->count() : 0;

    $menus = match ($user?->role) {
        'admin' => [
            ['label' => 'Menu Utama', 'type' => 'header'],
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'dashboard'],
            ['label' => 'Data Pesanan', 'route' => 'admin.orders.index', 'active' => 'admin.orders.index|admin.orders.show|admin.orders.edit', 'icon' => 'orders'],
            ['label' => 'Tambah Pesanan', 'route' => 'admin.orders.create', 'active' => 'admin.orders.create', 'icon' => 'plus'],
            ['label' => 'Data Pelanggan', 'route' => 'admin.customers.index', 'active' => 'admin.customers.*', 'icon' => 'users'],
            ['label' => 'Data Produk', 'route' => 'admin.products.index', 'active' => 'admin.products.*', 'icon' => 'box'],
            ['label' => 'Pengiriman', 'route' => 'admin.deliveries.index', 'active' => 'admin.deliveries.*', 'icon' => 'truck'],
            ['label' => 'AI & Analitik', 'type' => 'header'],
            ['label' => 'AI Assistant', 'route' => 'admin.ai.index', 'active' => 'admin.ai.*', 'icon' => 'ai'],
            ['label' => 'Notifikasi', 'route' => 'notifications.index', 'active' => 'notifications.*', 'icon' => 'bell', 'badge' => $unreadCount],
            ['label' => 'Laporan', 'route' => 'admin.reports.index', 'active' => 'admin.reports.*', 'icon' => 'chart'],
            ['label' => 'Pengaturan Akun', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'icon' => 'settings'],
        ],
        'operational' => [
            ['label' => 'Operasional', 'type' => 'header'],
            ['label' => 'Dashboard', 'route' => 'operational.dashboard', 'active' => 'operational.dashboard', 'icon' => 'dashboard'],
            ['label' => 'Pesanan Masuk', 'route' => 'operational.incoming', 'active' => 'operational.incoming', 'icon' => 'orders'],
            ['label' => 'Jadwal Pengiriman', 'route' => 'operational.deliveries.index', 'active' => 'operational.deliveries.*', 'icon' => 'truck'],
            ['label' => 'Penugasan Supir', 'route' => 'operational.drivers', 'active' => 'operational.drivers', 'icon' => 'users'],
            ['label' => 'Tracking', 'route' => 'operational.tracking', 'active' => 'operational.tracking', 'icon' => 'map'],
            ['label' => 'AI & Laporan', 'type' => 'header'],
            ['label' => 'AI Assistant', 'route' => 'operational.ai.index', 'active' => 'operational.ai.*', 'icon' => 'ai'],
            ['label' => 'Laporan', 'route' => 'operational.reports.index', 'active' => 'operational.reports.*', 'icon' => 'chart'],
            ['label' => 'Notifikasi', 'route' => 'notifications.index', 'active' => 'notifications.*', 'icon' => 'bell', 'badge' => $unreadCount],
        ],
        'driver' => [
            ['label' => 'Lapangan / Supir', 'type' => 'header'],
            ['label' => 'Dashboard', 'route' => 'driver.dashboard', 'active' => 'driver.dashboard', 'icon' => 'dashboard'],
            ['label' => 'Tugas Saya', 'route' => 'driver.deliveries.index', 'active' => 'driver.deliveries.*', 'icon' => 'truck'],
            ['label' => 'Notifikasi', 'route' => 'notifications.index', 'active' => 'notifications.*', 'icon' => 'bell', 'badge' => $unreadCount],
            ['label' => 'Profil Supir', 'route' => 'profile.show', 'active' => 'profile.*', 'icon' => 'settings'],
        ],
        'manager' => [
            ['label' => 'Eksekutif', 'type' => 'header'],
            ['label' => 'Dashboard', 'route' => 'manager.dashboard', 'active' => 'manager.dashboard', 'icon' => 'dashboard'],
            ['label' => 'Data Pesanan', 'route' => 'manager.orders', 'active' => 'manager.orders', 'icon' => 'orders'],
            ['label' => 'Tracking Pengiriman', 'route' => 'manager.tracking', 'active' => 'manager.tracking', 'icon' => 'map'],
            ['label' => 'AI Insight', 'route' => 'manager.ai.index', 'active' => 'manager.ai.*', 'icon' => 'ai'],
            ['label' => 'Laporan Kinerja', 'route' => 'manager.reports.index', 'active' => 'manager.reports.*', 'icon' => 'chart'],
            ['label' => 'Notifikasi', 'route' => 'notifications.index', 'active' => 'notifications.*', 'icon' => 'bell', 'badge' => $unreadCount],
        ],
        default => [
            ['label' => 'Portal Pelanggan', 'type' => 'header'],
            ['label' => 'Dashboard', 'route' => 'customer.dashboard', 'active' => 'customer.dashboard', 'icon' => 'dashboard'],
            ['label' => 'Buat Pesanan', 'route' => 'customer.orders.create', 'active' => 'customer.orders.create', 'icon' => 'plus'],
            ['label' => 'Pesanan Saya', 'route' => 'customer.orders.index', 'active' => 'customer.orders.index|customer.orders.show', 'icon' => 'orders'],
            ['label' => 'Tracking', 'route' => 'customer.tracking', 'active' => 'customer.tracking', 'icon' => 'map'],
            ['label' => 'AI Chatbot', 'route' => 'customer.ai.index', 'active' => 'customer.ai.*', 'icon' => 'ai'],
            ['label' => 'Notifikasi', 'route' => 'notifications.index', 'active' => 'notifications.*', 'icon' => 'bell', 'badge' => $unreadCount],
            ['label' => 'Profil', 'route' => 'profile.show', 'active' => 'profile.*', 'icon' => 'settings'],
        ],
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — DELIVERA</title>
    <link rel="stylesheet" href="{{ asset('css/delivera.css') }}">
    @stack('styles')
</head>
<body>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<div class="app-shell">
    <aside class="sidebar" id="deliveraSidebar">
        <div class="sidebar-brand">
            <div class="brand-logo">
                <x-icon name="box" :size="22" />
            </div>
            <div>
                <div class="brand-title">DELIVERA</div>
                <div class="brand-subtitle">AI Order &amp; Delivery</div>
            </div>
        </div>

        <div class="sidebar-role-pill">
            <span>Akun Aktif</span>
            <strong>{{ $user?->role_label }}</strong>
        </div>

        <nav class="sidebar-nav">
            @foreach($menus as $item)
                @if(($item['type'] ?? 'link') === 'header')
                    <div class="nav-section-label">{{ $item['label'] }}</div>
                @else
                    @php
                        $patterns = explode('|', $item['active']);
                        $isActive = request()->routeIs(...$patterns);
                    @endphp
                    <a href="{{ route($item['route']) }}" class="nav-link {{ $isActive ? 'active' : '' }}">
                        <x-icon :name="$item['icon']" :size="18" />
                        <span>{{ $item['label'] }}</span>
                        @if(!empty($item['badge']) && $item['badge'] > 0)
                            <span class="nav-badge">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="sidebar-footer">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline" style="width: 100%; background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.16); color: #fff;">
                    <x-icon name="logout" :size="16" />
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Buka menu">
                    <x-icon name="menu" :size="20" />
                </button>
                <div>
                    <h1 class="topbar-title">@yield('page_title', 'DELIVERA')</h1>
                    <div class="topbar-subtitle">@yield('page_subtitle', 'AI Order & Delivery Management System')</div>
                </div>
            </div>

            <div class="topbar-actions">
                <a href="{{ route('notifications.index') }}" class="icon-btn" title="Notifikasi">
                    <x-icon name="bell" :size="18" />
                    @if($unreadCount > 0)
                        <span class="icon-dot">{{ $unreadCount }}</span>
                    @endif
                </a>
                <a href="{{ route('profile.show') }}" class="user-chip" title="Profil Saya">
                    <span class="user-avatar">{{ strtoupper(substr($user?->name ?? 'U', 0, 1)) }}</span>
                    <span style="font-size: 13px; font-weight: 600;">{{ \Illuminate\Support\Str::limit($user?->name, 20) }}</span>
                </a>
            </div>
        </header>

        <main class="content-body">
            @if(session('success'))
                <div class="alert alert-success">
                    <x-icon name="check" :size="18" />
                    <div>{{ session('success') }}</div>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">
                    <div>{{ session('error') }}</div>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">
                    <div>
                        <strong>Periksa kembali input Anda:</strong>
                        <ul style="margin: 6px 0 0 18px; padding: 0;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div class="delivera-modal" id="deliveraConfirmModal" role="dialog" aria-modal="true">
    <div class="delivera-modal-box">
        <h3 style="margin: 0 0 8px; color: var(--navy); font-size: 17px;">Konfirmasi Tindakan</h3>
        <p id="deliveraConfirmMessage" style="margin: 0 0 14px; color: var(--text-muted); font-size: 13.5px;"></p>
        <div id="deliveraConfirmReasonWrap" style="display: none; margin-bottom: 14px;">
            <label class="form-label" for="deliveraConfirmReasonInput">Alasan (Opsional)</label>
            <input type="text" id="deliveraConfirmReasonInput" class="form-control" placeholder="Tuliskan alasan pembatalan...">
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 8px;">
            <button type="button" id="deliveraConfirmCancel" class="btn btn-outline">Batal</button>
            <button type="button" id="deliveraConfirmOk" class="btn btn-danger">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<script src="{{ asset('js/delivera.js') }}"></script>
@stack('scripts')
</body>
</html>
