<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryHistory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function createOrder(array $data, User $actor): Order
    {
        return DB::transaction(function () use ($data, $actor) {
            $status = $data['status'] ?? Order::STATUS_PENDING;
            if (! in_array($status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED], true)) {
                $status = Order::STATUS_PENDING;
            }

            $order = Order::create([
                'order_code' => Order::generateOrderCode(),
                'customer_id' => $data['customer_id'],
                'order_date' => $data['order_date'],
                'delivery_address' => $data['delivery_address'],
                'notes' => $data['notes'] ?? null,
                'total_amount' => 0,
                'status' => $status,
                'confirmed_by' => $status === Order::STATUS_CONFIRMED ? $actor->id : null,
                'confirmed_at' => $status === Order::STATUS_CONFIRMED ? now() : null,
                'created_by' => $actor->id,
            ]);

            $this->syncItems($order, $data['items']);
            $order->load(['customer.user', 'items.product']);

            $customerName = $order->customer?->company_name ?? 'Pelanggan';

            if ($actor->role === User::ROLE_CUSTOMER) {
                $this->notifications->notifyRoles(
                    [User::ROLE_ADMIN],
                    'Pesanan Baru Masuk: '.$order->order_code,
                    "Pelanggan {$customerName} membuat pesanan baru {$order->order_code}. Segera periksa dan konfirmasi.",
                    'order',
                    route('admin.orders.show', $order)
                );
            } elseif ($status === Order::STATUS_CONFIRMED) {
                $this->notifications->notifyRoles(
                    [User::ROLE_OPERATIONAL],
                    'Pesanan Siap Dijadwalkan: '.$order->order_code,
                    "Pesanan {$order->order_code} ({$customerName}) sudah dikonfirmasi Admin dan siap dijadwalkan.",
                    'delivery',
                    route('operational.incoming')
                );
            } else {
                $this->notifications->notifyRoles(
                    [User::ROLE_ADMIN],
                    'Pesanan Baru Dicatat: '.$order->order_code,
                    "Pesanan {$order->order_code} untuk {$customerName} menunggu konfirmasi.",
                    'order',
                    route('admin.orders.show', $order)
                );
            }

            return $order;
        });
    }

    public function updateOrder(Order $order, array $data): Order
    {
        if (in_array($order->status, [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED], true)) {
            throw new \DomainException('Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        return DB::transaction(function () use ($order, $data) {
            $order->update([
                'customer_id' => $data['customer_id'],
                'order_date' => $data['order_date'],
                'delivery_address' => $data['delivery_address'],
                'notes' => $data['notes'] ?? null,
            ]);

            if (! empty($data['items'])) {
                $this->syncItems($order, $data['items']);
            }

            return $order->fresh(['customer.user', 'items.product', 'delivery']);
        });
    }

    public function confirmOrder(Order $order, User $actor): Order
    {
        if ($order->status !== Order::STATUS_PENDING) {
            throw new \DomainException('Hanya pesanan berstatus Menunggu Konfirmasi yang dapat dikonfirmasi.');
        }

        $order->update([
            'status' => Order::STATUS_CONFIRMED,
            'confirmed_by' => $actor->id,
            'confirmed_at' => now(),
        ]);

        $order->load(['customer.user']);
        $customerName = $order->customer?->company_name ?? 'Pelanggan';

        $this->notifications->notifyRoles(
            [User::ROLE_OPERATIONAL],
            'Pesanan Siap Dikirim: '.$order->order_code,
            "Pesanan {$order->order_code} ({$customerName}) telah dikonfirmasi dan siap dijadwalkan.",
            'delivery',
            route('operational.incoming')
        );

        if ($order->customer?->user) {
            $this->notifications->notifyUser(
                $order->customer->user,
                'Pesanan Dikonfirmasi: '.$order->order_code,
                "Pesanan {$order->order_code} Anda telah dikonfirmasi oleh Admin dan akan segera dijadwalkan pengirimannya.",
                'order',
                route('customer.tracking', ['order' => $order->order_code])
            );
        }

        return $order;
    }

    public function cancelOrder(Order $order, User $actor, ?string $reason = null): Order
    {
        if ($order->status === Order::STATUS_DELIVERED) {
            throw new \DomainException('Pesanan yang sudah diterima pelanggan tidak dapat dibatalkan.');
        }

        if ($order->status === Order::STATUS_CANCELLED) {
            return $order;
        }

        return DB::transaction(function () use ($order, $actor, $reason) {
            $noteSuffix = $reason ? "\n[Alasan Pembatalan: {$reason}]" : '';
            $order->update([
                'status' => Order::STATUS_CANCELLED,
                'notes' => trim(($order->notes ?? '').$noteSuffix),
            ]);

            if ($order->delivery) {
                $order->delivery->update(['status' => Delivery::STATUS_CANCELLED]);
                DeliveryHistory::create([
                    'delivery_id' => $order->delivery->id,
                    'status' => Delivery::STATUS_CANCELLED,
                    'description' => $reason ?: 'Pengiriman dibatalkan karena pesanan dibatalkan.',
                    'updated_by' => $actor->id,
                ]);
                $order->delivery->releaseAssignedResourcesIfIdle();
            }

            $order->load(['customer.user', 'delivery.driver.user']);

            if ($actor->role === User::ROLE_CUSTOMER) {
                $this->notifications->notifyRoles(
                    [User::ROLE_ADMIN],
                    'Pesanan Dibatalkan Pelanggan: '.$order->order_code,
                    "{$order->customer?->company_name} membatalkan pesanan {$order->order_code}.".($reason ? " Alasan: {$reason}" : ''),
                    'order',
                    route('admin.orders.show', $order)
                );
            } elseif ($order->customer?->user) {
                $this->notifications->notifyUser(
                    $order->customer->user,
                    'Pesanan Dibatalkan: '.$order->order_code,
                    "Pesanan {$order->order_code} telah dibatalkan.".($reason ? " Alasan: {$reason}" : ''),
                    'order',
                    route('customer.orders.show', $order)
                );
            }

            if ($order->delivery?->driver?->user) {
                $this->notifications->notifyUser(
                    $order->delivery->driver->user,
                    'Pengiriman Dibatalkan: '.$order->delivery->delivery_code,
                    "Tugas pengiriman {$order->delivery->delivery_code} ({$order->order_code}) telah dibatalkan.",
                    'delivery',
                    route('driver.deliveries.index')
                );
            }

            return $order;
        });
    }

    public function confirmReceiptByCustomer(Order $order, User $customerUser): Order
    {
        $customer = Customer::where('user_id', $customerUser->id)->first();
        if (! $customer || $order->customer_id !== $customer->id) {
            abort(403, 'Anda tidak berhak mengakses pesanan ini.');
        }

        if (! in_array($order->status, [Order::STATUS_ON_DELIVERY, Order::STATUS_DELIVERED], true)) {
            throw new \DomainException('Konfirmasi penerimaan hanya dapat dilakukan saat pesanan sedang dikirim atau telah tiba.');
        }

        return DB::transaction(function () use ($order, $customerUser) {
            $order->update([
                'status' => Order::STATUS_DELIVERED,
                'customer_confirmed_at' => now(),
            ]);

            if ($order->delivery) {
                $delivery = $order->delivery;
                $wasDelivered = $delivery->status === Delivery::STATUS_DELIVERED;

                $delivery->update(['status' => Delivery::STATUS_DELIVERED]);

                DeliveryHistory::create([
                    'delivery_id' => $delivery->id,
                    'status' => Delivery::STATUS_DELIVERED,
                    'description' => $wasDelivered
                        ? 'Pelanggan mengonfirmasi bahwa barang telah diterima dengan baik.'
                        : 'Barang dikonfirmasi diterima langsung oleh pelanggan melalui aplikasi.',
                    'updated_by' => $customerUser->id,
                ]);
            }

            $this->notifications->notifyRoles(
                [User::ROLE_ADMIN],
                'Penerimaan Dikonfirmasi Pelanggan: '.$order->order_code,
                "{$customerUser->name} mengonfirmasi bahwa pesanan {$order->order_code} telah diterima.",
                'order',
                route('admin.orders.show', $order)
            );

            $this->notifications->notifyRoles(
                [User::ROLE_OPERATIONAL],
                'Penerimaan Dikonfirmasi Pelanggan: '.$order->order_code,
                "{$customerUser->name} mengonfirmasi bahwa pesanan {$order->order_code} telah diterima.",
                'order',
                route('operational.tracking', ['search' => $order->order_code])
            );

            return $order->fresh(['delivery.histories', 'delivery.proofs']);
        });
    }

    private function syncItems(Order $order, array $items): void
    {
        $order->items()->delete();
        $total = 0;

        foreach ($items as $row) {
            $product = Product::findOrFail($row['product_id']);
            $qty = (int) $row['quantity'];
            if ($qty <= 0) {
                continue;
            }
            $unitPrice = isset($row['unit_price']) && is_numeric($row['unit_price'])
                ? (float) $row['unit_price']
                : (float) $product->price;
            $subtotal = $qty * $unitPrice;

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ]);

            $total += $subtotal;
        }

        $order->update(['total_amount' => $total]);
    }
}
