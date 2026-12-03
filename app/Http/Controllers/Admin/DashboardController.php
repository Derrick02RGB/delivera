<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryHistory;
use App\Models\Notification;
use App\Models\Order;
use App\Services\DashboardStatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardStatsService $stats,
    ) {}

    public function index(Request $request): View
    {
        $counts = $this->stats->getOrderCounts();
        $chartSeries = $this->stats->getDailyOrderSeries(7);

        $recentOrders = Order::with(['customer', 'items.product', 'delivery.driver.user'])
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $notifications = Notification::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('is_read')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $recentActivities = DeliveryHistory::with(['delivery.order', 'updater'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('admin.dashboard', compact(
            'counts',
            'chartSeries',
            'recentOrders',
            'notifications',
            'recentActivities'
        ));
    }
}
