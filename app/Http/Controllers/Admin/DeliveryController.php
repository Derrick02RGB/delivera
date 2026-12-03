<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Delivery::with(['order.customer', 'driver.user', 'vehicle', 'latestProof', 'histories.updater'])
            ->orderByDesc('delivery_date')
            ->orderByDesc('id');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('delivery_code', 'like', "%{$search}%")
                    ->orWhereHas('order', fn ($oq) => $oq->where('order_code', 'like', "%{$search}%"));
            });
        }

        $deliveries = $query->paginate(10)->withQueryString();

        return view('admin.deliveries.index', compact('deliveries'));
    }
}
