<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Delivery extends Model
{
    use HasFactory;

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_ON_DELIVERY = 'on_delivery';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_DELAYED = 'delayed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_SCHEDULED => 'Dijadwalkan',
        self::STATUS_PREPARING => 'Persiapan Pengiriman',
        self::STATUS_ON_DELIVERY => 'Dalam Perjalanan',
        self::STATUS_DELIVERED => 'Barang Diterima',
        self::STATUS_DELAYED => 'Tertunda',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    protected $fillable = [
        'delivery_code',
        'order_id',
        'driver_id',
        'vehicle_id',
        'delivery_date',
        'estimated_arrival',
        'status',
        'notes',
        'assigned_by',
    ];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'estimated_arrival' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(DeliveryHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(DeliveryProof::class)->orderByDesc('received_at');
    }

    public function latestProof(): HasOne
    {
        return $this->hasOne(DeliveryProof::class)->latestOfMany('received_at');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_SCHEDULED => 'badge-info',
            self::STATUS_PREPARING => 'badge-purple',
            self::STATUS_ON_DELIVERY => 'badge-primary',
            self::STATUS_DELIVERED => 'badge-success',
            self::STATUS_DELAYED => 'badge-warning',
            self::STATUS_CANCELLED => 'badge-danger',
            default => 'badge-secondary',
        };
    }

    public static function generateDeliveryCode(): string
    {
        $latestId = (int) (self::query()->max('id') ?? 0);
        $next = $latestId + 1;

        do {
            $code = 'DEL-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $exists = self::query()->where('delivery_code', $code)->exists();
            $next++;
        } while ($exists);

        return $code;
    }

    public function releaseAssignedResourcesIfIdle(?int $driverId = null, ?int $vehicleId = null): void
    {
        $activeStatuses = [
            self::STATUS_SCHEDULED,
            self::STATUS_PREPARING,
            self::STATUS_ON_DELIVERY,
            self::STATUS_DELAYED,
        ];

        $targetDriverId = $driverId ?? $this->driver_id;
        if ($targetDriverId) {
            $hasActiveDriver = self::query()
                ->where('driver_id', $targetDriverId)
                ->where('id', '!=', $this->id)
                ->whereIn('status', $activeStatuses)
                ->exists();

            if (! $hasActiveDriver) {
                Driver::where('id', $targetDriverId)
                    ->where('status', '!=', Driver::STATUS_OFF)
                    ->update(['status' => Driver::STATUS_AVAILABLE]);
            }
        }

        $targetVehicleId = $vehicleId ?? $this->vehicle_id;
        if ($targetVehicleId) {
            $hasActiveVehicle = self::query()
                ->where('vehicle_id', $targetVehicleId)
                ->where('id', '!=', $this->id)
                ->whereIn('status', $activeStatuses)
                ->exists();

            if (! $hasActiveVehicle) {
                Vehicle::where('id', $targetVehicleId)
                    ->where('status', '!=', Vehicle::STATUS_MAINTENANCE)
                    ->update(['status' => Vehicle::STATUS_AVAILABLE]);
            }
        }
    }
}
