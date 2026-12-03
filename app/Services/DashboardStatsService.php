<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardStatsService
{
    public function getOrderCounts(): array
    {
        return [
            'total' => Order::count(),
            'pending' => Order::where('status', Order::STATUS_PENDING)->count(),
            'confirmed' => Order::where('status', Order::STATUS_CONFIRMED)->count(),
            'preparing' => Order::where('status', Order::STATUS_PREPARING)->count(),
            'on_delivery' => Order::where('status', Order::STATUS_ON_DELIVERY)->count(),
            'delivered' => Order::where('status', Order::STATUS_DELIVERED)->count(),
            'cancelled' => Order::where('status', Order::STATUS_CANCELLED)->count(),
            'waiting_process' => Order::whereIn('status', [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_PREPARING])->count(),
            'delayed_deliveries' => Delivery::where('status', Delivery::STATUS_DELAYED)->count(),
            'total_revenue' => (float) Order::where('status', '!=', Order::STATUS_CANCELLED)->sum('total_amount'),
        ];
    }

    public function getDailyOrderSeries(int $days = 7): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $orders = Order::query()
            ->where('order_date', '>=', $start->toDateString())
            ->get(['order_date', 'status', 'total_amount']);

        $labels = [];
        $totals = [];
        $delivered = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $key = $date->toDateString();
            $dayOrders = $orders->filter(fn (Order $o) => $o->order_date?->toDateString() === $key);

            $labels[] = $date->translatedFormat('d M');
            $totals[] = $dayOrders->count();
            $delivered[] = $dayOrders->where('status', Order::STATUS_DELIVERED)->count();
        }

        return [
            'labels' => $labels,
            'totals' => $totals,
            'delivered' => $delivered,
        ];
    }

    public function getReportData(?string $startDate, ?string $endDate, ?string $status = null): array
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->subDays(30)->startOfDay();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();

        $query = Order::with(['customer', 'items.product', 'delivery.driver.user', 'delivery.vehicle'])
            ->whereBetween('order_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('order_date')
            ->orderByDesc('id');

        if ($status && array_key_exists($status, Order::STATUSES)) {
            $query->where('status', $status);
        }

        /** @var Collection<int, Order> $orders */
        $orders = $query->get();

        $deliveries = Delivery::with(['order.customer', 'driver.user', 'vehicle'])
            ->whereBetween('delivery_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('delivery_date')
            ->get();

        $summary = [
            'total_orders' => $orders->count(),
            'completed_deliveries' => $orders->where('status', Order::STATUS_DELIVERED)->count(),
            'delayed_deliveries' => $deliveries->where('status', Delivery::STATUS_DELAYED)->count(),
            'cancelled_orders' => $orders->where('status', Order::STATUS_CANCELLED)->count(),
            'active_deliveries' => $orders->whereIn('status', [Order::STATUS_PREPARING, Order::STATUS_ON_DELIVERY])->count(),
            'total_value' => (float) $orders->where('status', '!=', Order::STATUS_CANCELLED)->sum('total_amount'),
        ];

        $dailyBreakdown = $orders->groupBy(fn (Order $o) => $o->order_date?->toDateString() ?? '-')
            ->map(function (Collection $group, string $date) {
                return [
                    'date' => $date,
                    'count' => $group->count(),
                    'delivered' => $group->where('status', Order::STATUS_DELIVERED)->count(),
                    'cancelled' => $group->where('status', Order::STATUS_CANCELLED)->count(),
                    'amount' => (float) $group->where('status', '!=', Order::STATUS_CANCELLED)->sum('total_amount'),
                ];
            })
            ->sortKeys()
            ->values();

        return [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'orders' => $orders,
            'deliveries' => $deliveries,
            'summary' => $summary,
            'daily_breakdown' => $dailyBreakdown,
        ];
    }
}
