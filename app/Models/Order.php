<?php

namespace App\Models;

use App\Services\AnalyticsTracker;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $order_number
 * @property int $user_id
 * @property int|null $cart_id
 * @property string $total
 * @property string $shipping_status
 * @property string $shipping_name
 * @property string $shipping_email
 * @property string|null $shipping_phone
 * @property string $shipping_address
 * @property string $shipping_city
 * @property string $shipping_postal_code
 * @property string|null $notes
 * @property CarbonInterface|null $placed_at
 * @property CarbonInterface|null $shipped_at
 * @property CarbonInterface|null $delivered_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'order_number',
    'user_id',
    'cart_id',
    'total',
    'shipping_status',
    'shipping_name',
    'shipping_email',
    'shipping_phone',
    'shipping_address',
    'shipping_city',
    'shipping_postal_code',
    'notes',
    'placed_at',
    'shipped_at',
    'delivered_at',
])]
class Order extends Model
{
    public const string STATUS_PENDING = 'pending';

    public const string STATUS_PROCESSING = 'processing';

    public const string STATUS_SHIPPED = 'shipped';

    public const string STATUS_DELIVERED = 'delivered';

    public const string STATUS_CANCELLED = 'cancelled';

    protected static function booted(): void
    {
        static::updating(function (Order $order): void {
            if (! $order->isDirty('shipping_status')) {
                return;
            }

            if ($order->shipping_status === self::STATUS_SHIPPED && $order->shipped_at === null) {
                $order->shipped_at = now();
            }

            if ($order->shipping_status === self::STATUS_DELIVERED && $order->delivered_at === null) {
                $order->delivered_at = now();
            }
        });

        static::updated(function (Order $order): void {
            if ($order->wasChanged('shipping_status')) {
                app(AnalyticsTracker::class)->track(Analytic::KEY_ORDER_SHIPPING_UPDATED, [
                    'user_id' => $order->user_id,
                    'order_id' => $order->id,
                    'value' => $order->total,
                    'metadata' => [
                        'order_number' => $order->order_number,
                        'from_status' => $order->getOriginal('shipping_status'),
                        'to_status' => $order->shipping_status,
                    ],
                ]);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public static function shippingStatuses(): array
    {
        return [
            self::STATUS_PENDING => 'Pendiente',
            self::STATUS_PROCESSING => 'En preparación',
            self::STATUS_SHIPPED => 'Enviado',
            self::STATUS_DELIVERED => 'Entregado',
            self::STATUS_CANCELLED => 'Cancelado',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'placed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Cart, $this>
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<Analytic, $this>
     */
    public function analytics(): HasMany
    {
        return $this->hasMany(Analytic::class);
    }
}
