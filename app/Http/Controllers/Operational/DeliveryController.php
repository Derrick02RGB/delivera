<?php

namespace App\Http\Controllers\Operational;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Order;
use App\Models\Vehicle;
use App\Services\DeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function __construct(
        private readonly DeliveryService $deliveryService,
    ) {}

    public function incoming(): View
    {
        $confirmedOrders = Order::with(['customer', 'items.product'])
            ->where('status', Order::STATUS_CONFIRMED)
            ->doesntHave('delivery')
            ->orderBy('order_date')
            ->paginate(10);

        $pendingCount = Order::where('status', Order::STATUS_PENDING)->count();

        return view('operational.incoming', compact('confirmedOrders', 'pendingCount'));
    }

    public function index(Request $request): View
    {
        $query = Delivery::with(['order.customer', 'order.items.product', 'driver.user', 'vehicle', 'latestProof'])
            ->orderByDesc('delivery_date')
            ->orderByDesc('id');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($date = $request->input('date')) {
            $query->whereDate('delivery_date', $date);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('delivery_code', 'like', "%{$search}%")
                    ->orWhereHas('order', fn ($oq) => $oq->where('order_code', 'like', "%{$search}%"));
            });
        }

        $deliveries = $query->paginate(10)->withQueryString();

        return view('operational.deliveries.index', compact('deliveries'));
    }

    public function create(Order $order): View|RedirectResponse
    {
        if (in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_CANCELLED, Order::STATUS_DELIVERED], true)) {
            return redirect()->route('operational.incoming')
                ->with('error', 'Pesanan yang belum dikonfirmasi Admin atau sudah dibatalkan tidak boleh dijadwalkan.');
        }

        if ($order->delivery) {
            return redirect()->route('operational.deliveries.edit', $order->delivery);
        }

        $order->load(['customer', 'items.product']);
        $drivers = Driver::with(['user', 'vehicle'])->where('status', '!=', Driver::STATUS_OFF)->get();
        $vehicles = Vehicle::where('status', '!=', Vehicle::STATUS_MAINTENANCE)->orderBy('vehicle_number')->get();

        return view('operational.deliveries.create', compact('order', 'drivers', 'vehicles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'driver_id' => ['required', 'exists:drivers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'delivery_date' => ['required', 'date'],
            'estimated_arrival' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'driver_id.required' => 'Supir wajib dipilih.',
            'vehicle_id.required' => 'Kendaraan wajib dipilih.',
            'delivery_date.required' => 'Tanggal pengiriman wajib diisi.',
        ]);

        $order = Order::findOrFail($validated['order_id']);

        try {
            $delivery = $this->deliveryService->scheduleOrder($order, $validated, $request->user());
        } catch (\DomainException $e) {
            return redirect()->route('operational.incoming')->with('error', $e->getMessage());
        }

        return redirect()->route('operational.deliveries.index')
            ->with('success', "Pengiriman {$delivery->delivery_code} untuk {$order->order_code} berhasil dijadwalkan.");
    }

    public function edit(Delivery $delivery): View
    {
        $delivery->load(['order.customer', 'order.items.product', 'driver.user', 'vehicle', 'histories.updater']);
        $drivers = Driver::with(['user', 'vehicle'])->where('status', '!=', Driver::STATUS_OFF)->get();
        $vehicles = Vehicle::where('status', '!=', Vehicle::STATUS_MAINTENANCE)->orderBy('vehicle_number')->get();

        return view('operational.deliveries.edit', compact('delivery', 'drivers', 'vehicles'));
    }

    public function update(Request $request, Delivery $delivery): RedirectResponse
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'exists:drivers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'delivery_date' => ['required', 'date'],
            'estimated_arrival' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->deliveryService->scheduleOrder($delivery->order, $validated, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('operational.deliveries.index')
            ->with('success', "Jadwal & penugasan {$delivery->delivery_code} berhasil diperbarui.");
    }

    public function drivers(): View
    {
        $drivers = Driver::with(['user', 'vehicle'])
            ->withCount(['deliveries as active_deliveries_count' => fn ($q) => $q->whereIn('status', [
                Delivery::STATUS_SCHEDULED,
                Delivery::STATUS_PREPARING,
                Delivery::STATUS_ON_DELIVERY,
                Delivery::STATUS_DELAYED,
            ])])
            ->get();

        $vehicles = Vehicle::withCount(['deliveries as active_deliveries_count' => fn ($q) => $q->whereIn('status', [
            Delivery::STATUS_SCHEDULED,
            Delivery::STATUS_PREPARING,
            Delivery::STATUS_ON_DELIVERY,
            Delivery::STATUS_DELAYED,
        ])])->orderBy('vehicle_number')->get();

        $unassignedDeliveries = Delivery::with(['order.customer'])
            ->whereNull('driver_id')
            ->whereNotIn('status', [Delivery::STATUS_DELIVERED, Delivery::STATUS_CANCELLED])
            ->get();

        return view('operational.drivers', compact('drivers', 'vehicles', 'unassignedDeliveries'));
    }

    public function storeVehicle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_number' => ['required', 'string', 'max:30', 'unique:vehicles,vehicle_number'],
            'vehicle_type' => ['required', 'string', 'max:80'],
            'capacity' => ['required', 'string', 'max:80'],
            'max_capacity_units' => ['required', 'integer', 'min:1'],
        ]);

        Vehicle::create([
            'vehicle_number' => strtoupper($validated['vehicle_number']),
            'vehicle_type' => $validated['vehicle_type'],
            'capacity' => $validated['capacity'],
            'max_capacity_units' => $validated['max_capacity_units'],
            'status' => Vehicle::STATUS_AVAILABLE,
        ]);

        return back()->with('success', 'Armada kendaraan baru berhasil ditambahkan.');
    }

    public function updateVehicle(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:available,in_use,maintenance'],
            'capacity' => ['nullable', 'string', 'max:80'],
            'max_capacity_units' => ['nullable', 'integer', 'min:1'],
        ]);

        $vehicle->update([
            'status' => $validated['status'],
            'capacity' => $validated['capacity'] ?? $vehicle->capacity,
            'max_capacity_units' => $validated['max_capacity_units'] ?? $vehicle->max_capacity_units,
        ]);

        return back()->with('success', "Status kendaraan {$vehicle->vehicle_number} berhasil diperbarui.");
    }

    public function updateDriver(Request $request, Driver $driver): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'status' => ['required', 'in:available,on_duty,off'],
        ]);

        $driver->update([
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'status' => $validated['status'],
        ]);

        return back()->with('success', "Pengaturan supir {$driver->user?->name} berhasil diperbarui.");
    }

    public function tracking(Request $request): View
    {
        $query = Delivery::with(['order.customer', 'order.items.product', 'driver.user', 'vehicle', 'histories.updater', 'latestProof'])
            ->orderByDesc('updated_at');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('delivery_code', 'like', "%{$search}%")
                    ->orWhereHas('order', fn ($oq) => $oq->where('order_code', 'like', "%{$search}%"));
            });
        }

        $deliveries = $query->paginate(8)->withQueryString();

        return view('operational.tracking', compact('deliveries'));
    }
}
