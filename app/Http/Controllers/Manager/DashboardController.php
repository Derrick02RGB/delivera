<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Order;
use App\Services\DashboardStatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardStatsService $stats,
    ) {}

    public function index(): View
    {
        $counts = $this->stats->getOrderCounts();
        $chartSeries = $this->stats->getDailyOrderSeries(7);

        $driverStats = Driver::with('user')
            ->withCount([
                'deliveries as completed_count' => fn ($q) => $q->where('status', Delivery::STATUS_DELIVERED),
                'deliveries as active_count' => fn ($q) => $q->whereIn('status', [Delivery::STATUS_SCHEDULED, Delivery::STATUS_PREPARING, Delivery::STATUS_ON_DELIVERY]),
                'deliveries as delayed_count' => fn ($q) => $q->where('status', Delivery::STATUS_DELAYED),
            ])
            ->get();

        $recentOrders = Order::with(['customer', 'delivery.driver.user'])
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $completionRate = $counts['total'] > 0
            ? round(($counts['delivered'] / max(1, $counts['total'] - $counts['cancelled'])) * 100, 1)
            : 0;

        return view('manager.dashboard', compact('counts', 'chartSeries', 'driverStats', 'recentOrders', 'completionRate'));
    }

    public function orders(Request $request): View
    {
        $query = Order::with(['customer', 'items.product', 'delivery.driver.user', 'delivery.vehicle'])
            ->orderByDesc('id');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('company_name', 'like', "%{$search}%"));
            });
        }

        $orders = $query->paginate(12)->withQueryString();

        return view('manager.orders', compact('orders'));
    }

    public function tracking(): View
    {
        $deliveries = Delivery::with(['order.customer', 'driver.user', 'vehicle', 'histories.updater', 'latestProof'])
            ->orderByDesc('delivery_date')
            ->paginate(10);

        return view('manager.tracking', compact('deliveries'));
    }
}
