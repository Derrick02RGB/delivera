<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $customer = Customer::firstOrCreate(
            ['user_id' => $user->id],
            ['company_name' => $user->name, 'address' => 'Alamat belum dilengkapi', 'phone' => $user->phone ?? '-']
        );

        $orders = Order::with(['items.product', 'delivery.driver.user', 'delivery.vehicle'])
            ->where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->get();

        $summary = [
            'total' => $orders->count(),
            'active' => $orders->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_PREPARING, Order::STATUS_ON_DELIVERY])->count(),
            'on_delivery' => $orders->where('status', Order::STATUS_ON_DELIVERY)->count(),
            'delivered' => $orders->where('status', Order::STATUS_DELIVERED)->count(),
        ];

        $activeOrder = $orders->first(fn (Order $o) => in_array($o->status, [Order::STATUS_ON_DELIVERY, Order::STATUS_PREPARING, Order::STATUS_CONFIRMED, Order::STATUS_PENDING], true))
            ?? $orders->first();

        $recentOrders = $orders->take(5);

        return view('customer.dashboard', compact('customer', 'summary', 'activeOrder', 'recentOrders'));
    }
}
