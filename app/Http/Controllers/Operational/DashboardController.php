<?php

namespace App\Http\Controllers\Operational;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Order;
use App\Models\Vehicle;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $readyToScheduleCount = Order::where('status', Order::STATUS_CONFIRMED)
            ->doesntHave('delivery')
            ->count();

        $todayDeliveriesCount = Delivery::whereDate('delivery_date', now()->toDateString())
            ->where('status', '!=', Delivery::STATUS_CANCELLED)
            ->count();

        $onDeliveryCount = Delivery::where('status', Delivery::STATUS_ON_DELIVERY)->count();
        $delayedCount = Delivery::where('status', Delivery::STATUS_DELAYED)->count();
        $availableDrivers = Driver::where('status', Driver::STATUS_AVAILABLE)->count();
        $availableVehicles = Vehicle::where('status', Vehicle::STATUS_AVAILABLE)->count();

        $incomingOrders = Order::with(['customer', 'items.product'])
            ->where('status', Order::STATUS_CONFIRMED)
            ->doesntHave('delivery')
            ->orderBy('order_date')
            ->limit(5)
            ->get();

        $activeDeliveries = Delivery::with(['order.customer', 'driver.user', 'vehicle'])
            ->whereIn('status', [Delivery::STATUS_SCHEDULED, Delivery::STATUS_PREPARING, Delivery::STATUS_ON_DELIVERY, Delivery::STATUS_DELAYED])
            ->orderBy('delivery_date')
            ->limit(6)
            ->get();

        return view('operational.dashboard', compact(
            'readyToScheduleCount',
            'todayDeliveriesCount',
            'onDeliveryCount',
            'delayedCount',
            'availableDrivers',
            'availableVehicles',
            'incomingOrders',
            'activeDeliveries'
        ));
    }
}
