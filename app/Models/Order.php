<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_ON_DELIVERY = 'on_delivery';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Menunggu Konfirmasi',
        self::STATUS_CONFIRMED => 'Dikonfirmasi',
        self::STATUS_PREPARING => 'Persiapan Pengiriman',
        self::STATUS_ON_DELIVERY => 'Dalam Perjalanan',
        self::STATUS_DELIVERED => 'Barang Diterima',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    protected $fillable = [
        'order_code',
        'customer_id',
        'order_date',
        'delivery_address',
        'notes',
        'total_amount',
        'status',
        'confirmed_by',
        'confirmed_at',
        'customer_confirmed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'total_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'customer_confirmed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'badge-warning',
            self::STATUS_CONFIRMED => 'badge-info',
            self::STATUS_PREPARING => 'badge-purple',
            self::STATUS_ON_DELIVERY => 'badge-primary',
            self::STATUS_DELIVERED => 'badge-success',
            self::STATUS_CANCELLED => 'badge-danger',
            default => 'badge-secondary',
        };
    }

    public function getTotalQuantityAttribute(): int
    {
        return (int) $this->items->sum('quantity');
    }

    public function getItemSummaryAttribute(): string
    {
        if ($this->items->isEmpty()) {
            return '-';
        }

        return $this->items->map(function (OrderItem $item) {
            $name = $item->product?->product_name ?? 'Produk';
            $unit = $item->product?->unit ?? 'unit';

            return "{$name} ({$item->quantity} {$unit})";
        })->implode(', ');
    }

    public static function generateOrderCode(): string
    {
        $latestId = (int) (self::query()->max('id') ?? 0);
        $next = $latestId + 1;

        do {
            $code = 'ORD-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $exists = self::query()->where('order_code', $code)->exists();
            $next++;
        } while ($exists);

        return $code;
    }

    public function recalculateTotal(): void
    {
        $total = $this->items()->sum('subtotal');
        $this->update(['total_amount' => $total]);
    }
}
