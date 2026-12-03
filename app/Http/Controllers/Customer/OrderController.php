<?php

namespace App\Http\Controllers\Customer;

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
        $customer = $this->resolveCustomer($request);

        $query = Order::with(['items.product', 'delivery.driver.user', 'delivery.vehicle'])
            ->where('customer_id', $customer->id)
            ->orderByDesc('id');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where('order_code', 'like', "%{$search}%");
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('customer.orders.index', compact('orders', 'customer'));
    }

    public function create(Request $request): View
    {
        $customer = $this->resolveCustomer($request);
        $products = Product::where('is_active', true)->orderBy('product_name')->get();

        return view('customer.orders.create', compact('customer', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = $this->resolveCustomer($request);

        $validated = $request->validate([
            'order_date' => ['required', 'date'],
            'delivery_address' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ], [
            'items.required' => 'Pilih minimal satu barang pesanan.',
        ]);

        $validated['customer_id'] = $customer->id;
        $validated['status'] = Order::STATUS_PENDING;

        $order = $this->orderService->createOrder($validated, $request->user());

        return redirect()->route('customer.orders.show', $order)
            ->with('success', "Pesanan {$order->order_code} berhasil dibuat dan menunggu konfirmasi Admin.");
    }

    public function show(Request $request, Order $order): View
    {
        $customer = $this->resolveCustomer($request);
        $this->authorizeCustomer($order, $customer);

        $order->load(['customer', 'items.product', 'delivery.driver.user', 'delivery.vehicle', 'delivery.histories.updater', 'delivery.proofs']);

        return view('customer.orders.show', compact('order'));
    }

    public function invoice(Request $request, Order $order): View
    {
        $customer = $this->resolveCustomer($request);
        $this->authorizeCustomer($order, $customer);

        $order->load(['customer', 'items.product', 'delivery.driver.user', 'delivery.vehicle']);

        return view('shared.invoice', compact('order'));
    }

    public function confirmReceipt(Request $request, Order $order): RedirectResponse
    {
        try {
            $this->orderService->confirmReceiptByCustomer($order, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Terima kasih! Penerimaan pesanan {$order->order_code} telah dikonfirmasi.");
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $customer = $this->resolveCustomer($request);
        $this->authorizeCustomer($order, $customer);

        if ($order->status !== Order::STATUS_PENDING) {
            return back()->with('error', 'Pesanan yang sudah dikonfirmasi atau sedang diproses tidak dapat dibatalkan sendiri. Hubungi Admin.');
        }

        $this->orderService->cancelOrder($order, $request->user(), $request->input('reason'));

        return back()->with('success', "Pesanan {$order->order_code} berhasil dibatalkan.");
    }

    public function tracking(Request $request): View
    {
        $customer = $this->resolveCustomer($request);

        $orders = Order::with(['items.product', 'delivery.driver.user', 'delivery.vehicle', 'delivery.histories.updater', 'delivery.proofs'])
            ->where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->get();

        $selectedCode = trim((string) $request->input('order'));
        $selectedOrder = null;

        if ($selectedCode !== '') {
            $selectedOrder = $orders->first(fn (Order $o) => strtoupper($o->order_code) === strtoupper($selectedCode));
        }

        if (! $selectedOrder) {
            $selectedOrder = $orders->first(fn (Order $o) => $o->status !== Order::STATUS_CANCELLED) ?? $orders->first();
        }

        return view('customer.tracking', compact('orders', 'selectedOrder', 'selectedCode'));
    }

    private function resolveCustomer(Request $request): Customer
    {
        $user = $request->user();

        return Customer::firstOrCreate(
            ['user_id' => $user->id],
            ['company_name' => $user->name, 'address' => 'Alamat belum dilengkapi', 'phone' => $user->phone ?? '-']
        );
    }

    private function authorizeCustomer(Order $order, Customer $customer): void
    {
        if ($order->customer_id !== $customer->id) {
            abort(403, 'Anda tidak boleh mengakses pesanan pelanggan lain.');
        }
    }
}
