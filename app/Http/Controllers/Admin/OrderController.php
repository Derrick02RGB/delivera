<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): View
    {
        $query = Order::with(['customer', 'items.product', 'delivery.driver.user', 'delivery.vehicle'])
            ->orderByDesc('id');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                    ->orWhere('delivery_address', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('company_name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('order_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('order_date', '<=', $dateTo);
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function create(): View
    {
        $customers = Customer::orderBy('company_name')->get();
        $products = Product::where('is_active', true)->orderBy('product_name')->get();

        return view('admin.orders.create', compact('customers', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'order_date' => ['required', 'date'],
            'delivery_address' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'in:pending,confirmed'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ], [
            'customer_id.required' => 'Pelanggan wajib dipilih.',
            'items.required' => 'Minimal satu barang harus ditambahkan.',
        ]);

        $order = $this->orderService->createOrder($validated, $request->user());

        return redirect()->route('admin.orders.show', $order)
            ->with('success', "Pesanan {$order->order_code} berhasil disimpan.");
    }

    public function show(Order $order): View
    {
        $order->load(['customer.user', 'items.product', 'creator', 'confirmer', 'delivery.driver.user', 'delivery.vehicle', 'delivery.histories.updater', 'delivery.proofs']);

        return view('admin.orders.show', compact('order'));
    }

    public function edit(Order $order): View|RedirectResponse
    {
        if (in_array($order->status, [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED], true)) {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        $order->load('items.product');
        $customers = Customer::orderBy('company_name')->get();
        $products = Product::where('is_active', true)->orderBy('product_name')->get();

        return view('admin.orders.edit', compact('order', 'customers', 'products'));
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'order_date' => ['required', 'date'],
            'delivery_address' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $this->orderService->updateOrder($order, $validated);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', "Pesanan {$order->order_code} berhasil diperbarui.");
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        try {
            $this->orderService->confirmOrder($order, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$order->order_code} telah dikonfirmasi dan diteruskan ke Staff Operasional.");
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        try {
            $this->orderService->cancelOrder($order, $request->user(), $request->input('reason'));
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$order->order_code} telah dibatalkan.");
    }

    public function destroy(Order $order): RedirectResponse
    {
        if (! in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_CANCELLED], true)) {
            return back()->with('error', 'Hanya pesanan berstatus Menunggu Konfirmasi atau Dibatalkan yang dapat dihapus permanen. Gunakan fitur Batalkan untuk pesanan aktif.');
        }

        $code = $order->order_code;
        $order->delete();

        return redirect()->route('admin.orders.index')
            ->with('success', "Pesanan {$code} telah dihapus.");
    }

    public function invoice(Order $order): View
    {
        $order->load(['customer', 'items.product', 'delivery.driver.user', 'delivery.vehicle']);

        return view('shared.invoice', compact('order'));
    }
}
