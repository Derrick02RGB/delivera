<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\DeliveryHistory;
use App\Models\DeliveryProof;
use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DeliveryService
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function scheduleOrder(Order $order, array $data, User $actor): Delivery
    {
        if (in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_CANCELLED, Order::STATUS_DELIVERED], true)) {
            throw new \DomainException('Pesanan yang belum dikonfirmasi, sudah selesai, atau dibatalkan tidak boleh dijadwalkan.');
        }

        return DB::transaction(function () use ($order, $data, $actor) {
            $isUpdate = $order->delivery()->exists();
            $delivery = $order->delivery;
            $previousDriverId = $delivery?->driver_id;
            $previousVehicleId = $delivery?->vehicle_id;

            if ($isUpdate && $delivery) {
                $oldDate = $delivery->delivery_date?->format('Y-m-d');
                $delivery->update([
                    'driver_id' => $data['driver_id'] ?? $delivery->driver_id,
                    'vehicle_id' => $data['vehicle_id'] ?? $delivery->vehicle_id,
                    'delivery_date' => $data['delivery_date'],
                    'estimated_arrival' => $data['estimated_arrival'] ?? null,
                    'notes' => $data['notes'] ?? $delivery->notes,
                    'assigned_by' => $actor->id,
                ]);

                $desc = $oldDate !== $data['delivery_date']
                    ? 'Jadwal pengiriman diperbarui menjadi '.$delivery->delivery_date->format('d/m/Y').'.'
                    : 'Penugasan supir / kendaraan diperbarui oleh Staff Operasional.';
            } else {
                $delivery = Delivery::create([
                    'delivery_code' => Delivery::generateDeliveryCode(),
                    'order_id' => $order->id,
                    'driver_id' => $data['driver_id'] ?? null,
                    'vehicle_id' => $data['vehicle_id'] ?? null,
                    'delivery_date' => $data['delivery_date'],
                    'estimated_arrival' => $data['estimated_arrival'] ?? null,
                    'status' => Delivery::STATUS_SCHEDULED,
                    'notes' => $data['notes'] ?? null,
                    'assigned_by' => $actor->id,
                ]);

                $order->update(['status' => Order::STATUS_PREPARING]);
                $desc = 'Pengiriman dijadwalkan untuk tanggal '.$delivery->delivery_date->format('d/m/Y').'.';
            }

            $delivery->load(['driver.user', 'vehicle', 'order.customer.user']);

            if ($delivery->driver) {
                $desc .= ' Supir: '.($delivery->driver->user?->name ?? '-');
            }
            if ($delivery->vehicle) {
                $desc .= ' ('.$delivery->vehicle->vehicle_type.' '.$delivery->vehicle->vehicle_number.').';
            }

            DeliveryHistory::create([
                'delivery_id' => $delivery->id,
                'status' => $delivery->status,
                'description' => $desc,
                'updated_by' => $actor->id,
            ]);

            if ($previousDriverId && $previousDriverId !== $delivery->driver_id) {
                $delivery->releaseAssignedResourcesIfIdle($previousDriverId, null);
            }
            if ($previousVehicleId && $previousVehicleId !== $delivery->vehicle_id) {
                $delivery->releaseAssignedResourcesIfIdle(null, $previousVehicleId);
            }

            if ($delivery->driver) {
                $delivery->driver->update(['status' => Driver::STATUS_ON_DUTY]);
            }
            if ($delivery->vehicle) {
                $delivery->vehicle->update(['status' => Vehicle::STATUS_IN_USE]);
            }

            if ($delivery->driver?->user) {
                $this->notifications->notifyUser(
                    $delivery->driver->user,
                    ($isUpdate ? 'Pembaruan Jadwal: ' : 'Tugas Pengiriman Baru: ').$delivery->delivery_code,
                    "Anda ditugaskan mengirim {$order->order_code} ({$order->customer?->company_name}) pada ".$delivery->delivery_date->format('d/m/Y').'.',
                    'delivery',
                    route('driver.deliveries.show', $delivery)
                );
            }

            if ($order->customer?->user) {
                $this->notifications->notifyUser(
                    $order->customer->user,
                    ($isUpdate ? 'Jadwal Pengiriman Diperbarui: ' : 'Pengiriman Dijadwalkan: ').$order->order_code,
                    "Pesanan {$order->order_code} dijadwalkan kirim tanggal ".$delivery->delivery_date->format('d/m/Y').($delivery->driver?->user ? ' bersama supir '.$delivery->driver->user->name : '').'.',
                    'delivery',
                    route('customer.tracking', ['order' => $order->order_code])
                );
            }

            return $delivery;
        });
    }

    public function updateStatus(Delivery $delivery, string $newStatus, string $description, User $actor): Delivery
    {
        if (! array_key_exists($newStatus, Delivery::STATUSES)) {
            throw new \DomainException('Status pengiriman tidak valid.');
        }

        if ($newStatus === Delivery::STATUS_DELIVERED && ! $delivery->proofs()->exists()) {
            throw new \DomainException('Pesanan belum boleh ditandai selesai sebelum mengunggah bukti penerimaan barang.');
        }

        return DB::transaction(function () use ($delivery, $newStatus, $description, $actor) {
            $delivery->update(['status' => $newStatus]);

            $mappedOrderStatus = match ($newStatus) {
                Delivery::STATUS_SCHEDULED, Delivery::STATUS_PREPARING, Delivery::STATUS_DELAYED => Order::STATUS_PREPARING,
                Delivery::STATUS_ON_DELIVERY => Order::STATUS_ON_DELIVERY,
                Delivery::STATUS_DELIVERED => Order::STATUS_DELIVERED,
                Delivery::STATUS_CANCELLED => Order::STATUS_CANCELLED,
                default => $delivery->order->status,
            };

            $delivery->order->update(['status' => $mappedOrderStatus]);

            DeliveryHistory::create([
                'delivery_id' => $delivery->id,
                'status' => $newStatus,
                'description' => $description,
                'updated_by' => $actor->id,
            ]);

            if (in_array($newStatus, [Delivery::STATUS_DELIVERED, Delivery::STATUS_CANCELLED], true)) {
                $delivery->releaseAssignedResourcesIfIdle();
            } elseif (in_array($newStatus, [Delivery::STATUS_PREPARING, Delivery::STATUS_ON_DELIVERY], true)) {
                $delivery->driver?->update(['status' => Driver::STATUS_ON_DUTY]);
                $delivery->vehicle?->update(['status' => Vehicle::STATUS_IN_USE]);
            }

            $delivery->load(['order.customer.user', 'driver.user']);
            $statusLabel = Delivery::STATUSES[$newStatus] ?? $newStatus;

            $this->notifications->notifyRoles(
                [User::ROLE_ADMIN],
                "Status {$delivery->delivery_code}: {$statusLabel}",
                "Pengiriman {$delivery->delivery_code} ({$delivery->order->order_code}) diperbarui oleh {$actor->name}: {$description}",
                'delivery',
                route('admin.orders.show', $delivery->order)
            );

            $this->notifications->notifyRoles(
                [User::ROLE_OPERATIONAL],
                "Status {$delivery->delivery_code}: {$statusLabel}",
                "Pengiriman {$delivery->delivery_code} ({$delivery->order->order_code}) diperbarui oleh {$actor->name}: {$description}",
                'delivery',
                route('operational.tracking', ['search' => $delivery->delivery_code])
            );

            if ($delivery->order->customer?->user) {
                $this->notifications->notifyUser(
                    $delivery->order->customer->user,
                    "Update Pengiriman {$delivery->order->order_code}: {$statusLabel}",
                    $description,
                    'delivery',
                    route('customer.tracking', ['order' => $delivery->order->order_code])
                );
            }

            return $delivery->fresh(['order', 'histories.updater', 'proofs']);
        });
    }

    public function recordProof(Delivery $delivery, UploadedFile $photo, string $recipientName, ?string $notes, User $actor): DeliveryProof
    {
        return DB::transaction(function () use ($delivery, $photo, $recipientName, $notes, $actor) {
            $ext = strtolower($photo->getClientOriginalExtension() ?: 'jpg');
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                $ext = 'jpg';
            }
            $filename = Str::uuid()->toString().'.'.$ext;
            Storage::disk('public')->putFileAs('delivery_proofs', $photo, $filename);
            $path = 'delivery_proofs/'.$filename;

            $proof = DeliveryProof::create([
                'delivery_id' => $delivery->id,
                'photo' => $path,
                'recipient_name' => $recipientName,
                'notes' => $notes,
                'received_at' => now(),
                'uploaded_by' => $actor->id,
            ]);

            $delivery->update(['status' => Delivery::STATUS_DELIVERED]);
            $delivery->order->update(['status' => Order::STATUS_DELIVERED]);

            DeliveryHistory::create([
                'delivery_id' => $delivery->id,
                'status' => Delivery::STATUS_DELIVERED,
                'description' => "Bukti penerimaan diunggah. Barang diterima oleh {$recipientName}.".($notes ? " Catatan: {$notes}" : ''),
                'updated_by' => $actor->id,
            ]);

            $delivery->releaseAssignedResourcesIfIdle();

            $delivery->load(['order.customer.user']);
            $this->notifications->notifyRoles(
                [User::ROLE_ADMIN],
                'Pengiriman Selesai: '.$delivery->delivery_code,
                "Pesanan {$delivery->order->order_code} telah diterima oleh {$recipientName}. Bukti penerimaan telah diunggah.",
                'delivery',
                route('admin.orders.show', $delivery->order)
            );

            $this->notifications->notifyRoles(
                [User::ROLE_OPERATIONAL],
                'Pengiriman Selesai: '.$delivery->delivery_code,
                "Pesanan {$delivery->order->order_code} telah diterima oleh {$recipientName}. Bukti penerimaan telah diunggah.",
                'delivery',
                route('operational.tracking', ['search' => $delivery->delivery_code])
            );

            if ($delivery->order->customer?->user) {
                $this->notifications->notifyUser(
                    $delivery->order->customer->user,
                    'Barang Diterima: '.$delivery->order->order_code,
                    "Pesanan {$delivery->order->order_code} telah diterima oleh {$recipientName}. Anda dapat melihat foto bukti penerimaan & mengonfirmasi penerimaan.",
                    'delivery',
                    route('customer.tracking', ['order' => $delivery->order->order_code])
                );
            }

            return $proof;
        });
    }
}
