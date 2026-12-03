<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Driver;
use App\Services\DeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function __construct(
        private readonly DeliveryService $deliveryService,
    ) {}

    public function index(Request $request): View
    {
        $driver = $this->resolveDriver($request);
        $status = $request->input('status');

        $query = Delivery::with(['order.customer', 'order.items.product', 'vehicle', 'latestProof'])
            ->where('driver_id', $driver->id)
            ->orderByRaw("CASE WHEN status IN ('on_delivery','preparing','scheduled','delayed') THEN 0 ELSE 1 END")
            ->orderBy('delivery_date');

        if ($status) {
            $query->where('status', $status);
        }

        if ($request->boolean('today')) {
            $query->whereDate('delivery_date', now()->toDateString());
        }

        $deliveries = $query->paginate(10)->withQueryString();

        return view('driver.deliveries.index', compact('deliveries', 'driver'));
    }

    public function show(Request $request, Delivery $delivery): View
    {
        $driver = $this->resolveDriver($request);
        $this->authorizeDriver($delivery, $driver);

        $delivery->load(['order.customer', 'order.items.product', 'vehicle', 'histories.updater', 'proofs']);

        return view('driver.deliveries.show', compact('delivery', 'driver'));
    }

    public function updateStatus(Request $request, Delivery $delivery): RedirectResponse
    {
        $driver = $this->resolveDriver($request);
        $this->authorizeDriver($delivery, $driver);

        $validated = $request->validate([
            'status' => ['required', 'in:preparing,on_delivery,delayed,delivered'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $defaultDescription = match ($validated['status']) {
            Delivery::STATUS_PREPARING => 'Supir sedang mempersiapkan dan memuat barang ke kendaraan.',
            Delivery::STATUS_ON_DELIVERY => 'Supir memulai perjalanan pengiriman menuju alamat pelanggan.',
            Delivery::STATUS_DELAYED => 'Pengiriman mengalami penundaan sementara di perjalanan.',
            Delivery::STATUS_DELIVERED => 'Barang telah diserahkan kepada pelanggan.',
            default => 'Status pengiriman diperbarui.',
        };

        try {
            $this->deliveryService->updateStatus(
                $delivery,
                $validated['status'],
                trim((string) ($validated['description'] ?? '')) ?: $defaultDescription,
                $request->user()
            );
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Status pengiriman berhasil diperbarui.');
    }

    public function uploadProof(Request $request, Delivery $delivery): RedirectResponse
    {
        $driver = $this->resolveDriver($request);
        $this->authorizeDriver($delivery, $driver);

        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'photo' => [
                'required',
                'file',
                'max:4096',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $ext = strtolower((string) $value->getClientOriginalExtension());
                    $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                    if (! in_array($ext, $allowedExt, true)) {
                        $fail('Format foto bukti penerimaan harus JPG, PNG, GIF, atau WEBP.');

                        return;
                    }
                    if (@getimagesize($value->getRealPath()) === false) {
                        $fail('File yang diunggah bukan gambar yang valid.');
                    }
                },
            ],
        ], [
            'recipient_name.required' => 'Nama penerima barang wajib diisi.',
            'photo.required' => 'Foto bukti penerimaan barang wajib diunggah.',
        ]);

        $this->deliveryService->recordProof(
            $delivery,
            $request->file('photo'),
            $validated['recipient_name'],
            $validated['notes'] ?? null,
            $request->user()
        );

        return redirect()->route('driver.deliveries.show', $delivery)
            ->with('success', 'Bukti penerimaan barang berhasil diunggah dan pengiriman dinyatakan selesai.');
    }

    private function resolveDriver(Request $request): Driver
    {
        return Driver::firstOrCreate(
            ['user_id' => $request->user()->id],
            ['license_number' => 'SIM-B1-AUTO', 'status' => Driver::STATUS_AVAILABLE]
        );
    }

    private function authorizeDriver(Delivery $delivery, Driver $driver): void
    {
        if ($delivery->driver_id !== $driver->id) {
            abort(403, 'Anda hanya boleh mengakses tugas pengiriman yang ditugaskan kepada Anda.');
        }
    }
}
