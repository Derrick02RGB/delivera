<?php

use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DeliveryController as AdminDeliveryController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AIController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Driver\DashboardController as DriverDashboardController;
use App\Http\Controllers\Driver\DeliveryController as DriverDeliveryController;
use App\Http\Controllers\Manager\DashboardController as ManagerDashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Operational\DashboardController as OperationalDashboardController;
use App\Http\Controllers\Operational\DeliveryController as OperationalDeliveryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProofMediaController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(Auth::user()->dashboardRoute());
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/delivery-proofs/{proof}/photo', [ProofMediaController::class, 'show'])->name('proofs.photo');
});

// 1. ADMIN ROUTES
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [AdminOrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [AdminOrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/edit', [AdminOrderController::class, 'edit'])->name('orders.edit');
    Route::put('/orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
    Route::post('/orders/{order}/confirm', [AdminOrderController::class, 'confirm'])->name('orders.confirm');
    Route::post('/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
    Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');
    Route::get('/orders/{order}/invoice', [AdminOrderController::class, 'invoice'])->name('orders.invoice');

    Route::resource('/customers', AdminCustomerController::class)->except(['show']);
    Route::resource('/products', AdminProductController::class)->except(['show']);

    Route::get('/deliveries', [AdminDeliveryController::class, 'index'])->name('deliveries.index');

    Route::get('/ai-assistant', [AIController::class, 'adminIndex'])->name('ai.index');
    Route::post('/ai-assistant/analyze', [AIController::class, 'adminAnalyze'])->name('ai.analyze');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
});

// 2. STAFF OPERASIONAL ROUTES
Route::prefix('operational')->name('operational.')->middleware(['auth', 'role:operational'])->group(function () {
    Route::get('/dashboard', [OperationalDashboardController::class, 'index'])->name('dashboard');
    Route::get('/incoming', [OperationalDeliveryController::class, 'incoming'])->name('incoming');

    Route::get('/deliveries', [OperationalDeliveryController::class, 'index'])->name('deliveries.index');
    Route::get('/deliveries/create/{order}', [OperationalDeliveryController::class, 'create'])->name('deliveries.create');
    Route::post('/deliveries', [OperationalDeliveryController::class, 'store'])->name('deliveries.store');
    Route::get('/deliveries/{delivery}/edit', [OperationalDeliveryController::class, 'edit'])->name('deliveries.edit');
    Route::put('/deliveries/{delivery}', [OperationalDeliveryController::class, 'update'])->name('deliveries.update');

    Route::get('/drivers', [OperationalDeliveryController::class, 'drivers'])->name('drivers');
    Route::put('/drivers/{driver}', [OperationalDeliveryController::class, 'updateDriver'])->name('drivers.update');
    Route::post('/vehicles', [OperationalDeliveryController::class, 'storeVehicle'])->name('vehicles.store');
    Route::put('/vehicles/{vehicle}', [OperationalDeliveryController::class, 'updateVehicle'])->name('vehicles.update');

    Route::get('/tracking', [OperationalDeliveryController::class, 'tracking'])->name('tracking');

    Route::get('/ai-assistant', [AIController::class, 'operationalIndex'])->name('ai.index');
    Route::post('/ai-assistant/ask', [AIController::class, 'operationalAsk'])->name('ai.ask');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');
});

// 3. SUPIR / KURIR ROUTES
Route::prefix('driver')->name('driver.')->middleware(['auth', 'role:driver'])->group(function () {
    Route::get('/dashboard', [DriverDashboardController::class, 'index'])->name('dashboard');
    Route::get('/deliveries', [DriverDeliveryController::class, 'index'])->name('deliveries.index');
    Route::get('/deliveries/{delivery}', [DriverDeliveryController::class, 'show'])->name('deliveries.show');
    Route::post('/deliveries/{delivery}/status', [DriverDeliveryController::class, 'updateStatus'])->name('deliveries.status');
    Route::post('/deliveries/{delivery}/proof', [DriverDeliveryController::class, 'uploadProof'])->name('deliveries.proof');
});

// 4. PELANGGAN ROUTES
Route::prefix('customer')->name('customer.')->middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');

    Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [CustomerOrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [CustomerOrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/invoice', [CustomerOrderController::class, 'invoice'])->name('orders.invoice');
    Route::post('/orders/{order}/cancel', [CustomerOrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/confirm-receipt', [CustomerOrderController::class, 'confirmReceipt'])->name('orders.confirm-receipt');

    Route::get('/tracking', [CustomerOrderController::class, 'tracking'])->name('tracking');

    Route::get('/ai-chatbot', [AIController::class, 'customerIndex'])->name('ai.index');
    Route::post('/ai-chatbot/ask', [AIController::class, 'customerAsk'])->name('ai.ask');
});

// 5. MANAJER ROUTES
Route::prefix('manager')->name('manager.')->middleware(['auth', 'role:manager'])->group(function () {
    Route::get('/dashboard', [ManagerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [ManagerDashboardController::class, 'orders'])->name('orders');
    Route::get('/tracking', [ManagerDashboardController::class, 'tracking'])->name('tracking');

    Route::get('/ai-assistant', [AIController::class, 'operationalIndex'])->name('ai.index');
    Route::post('/ai-assistant/ask', [AIController::class, 'operationalAsk'])->name('ai.ask');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');
});
