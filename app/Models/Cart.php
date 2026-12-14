<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'status'])]
class Cart extends Model
{
    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_CONVERTED = 'converted';

    public const string STATUS_ABANDONED = 'abandoned';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * @return HasOne<Order, $this>
     */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    public function totalAmount(): float
    {
        return (float) $this->items->sum(
            fn (CartItem $item): float => (float) $item->unit_price * $item->quantity,
        );
    }

    public function totalItems(): int
    {
        return (int) $this->items->sum('quantity');
    }
}
