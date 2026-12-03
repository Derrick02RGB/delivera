<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $driver = Driver::with('vehicle')->where('user_id', $request->user()->id)->first();

        $todayDeliveries = collect();
        $activeCount = 0;
        $completedCount = 0;

        if ($driver) {
            $todayDeliveries = Delivery::with(['order.customer', 'order.items.product', 'vehicle', 'latestProof'])
                ->where('driver_id', $driver->id)
                ->whereIn('status', [
                    Delivery::STATUS_SCHEDULED,
                    Delivery::STATUS_PREPARING,
                    Delivery::STATUS_ON_DELIVERY,
                    Delivery::STATUS_DELAYED,
                ])
                ->orderBy('delivery_date')
                ->get();

            $activeCount = $todayDeliveries->count();
            $completedCount = Delivery::where('driver_id', $driver->id)
                ->where('status', Delivery::STATUS_DELIVERED)
                ->count();
        }

        return view('driver.dashboard', compact('driver', 'todayDeliveries', 'activeCount', 'completedCount'));
    }
}
