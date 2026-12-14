<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $key
 * @property int|null $user_id
 * @property int|null $product_id
 * @property int|null $order_id
 * @property string|null $session_id
 * @property string|null $value
 * @property array<string, mixed>|null $metadata
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $url
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'key',
    'user_id',
    'product_id',
    'order_id',
    'session_id',
    'value',
    'metadata',
    'ip_address',
    'user_agent',
    'url',
])]
class Analytic extends Model
{
    public const string KEY_PRODUCT_IMPRESSION = 'product_impression';

    public const string KEY_PRODUCT_SEARCH = 'product_search';

    public const string KEY_PRODUCT_VIEWED = 'product_viewed';

    public const string KEY_CART_ITEM_ADDED = 'cart_item_added';

    public const string KEY_CART_ITEM_UPDATED = 'cart_item_updated';

    public const string KEY_CART_ITEM_REMOVED = 'cart_item_removed';

    public const string KEY_CART_VIEWED = 'cart_viewed';

    public const string KEY_CHECKOUT_STARTED = 'checkout_started';

    public const string KEY_PRODUCT_PURCHASED = 'product_purchased';

    public const string KEY_ORDER_COMPLETED = 'order_completed';

    public const string KEY_ORDER_VIEWED = 'order_viewed';

    public const string KEY_ORDER_SHIPPING_UPDATED = 'order_shipping_updated';

    public const string KEY_USER_REGISTERED = 'user_registered';

    public const string KEY_USER_LOGGED_IN = 'user_logged_in';

    public const string KEY_USER_PROFILE_UPDATED = 'user_profile_updated';

    public const string KEY_USER_ACCOUNT_DELETED = 'user_account_deleted';

    public const string KEY_EXCEPTION_OCCURRED = 'exception_occurred';

    /**
     * @return array<string, string>
     */
    public static function keyLabels(): array
    {
        return [
            self::KEY_PRODUCT_IMPRESSION => 'Impresión de producto',
            self::KEY_PRODUCT_SEARCH => 'Búsqueda de producto',
            self::KEY_PRODUCT_VIEWED => 'Producto visto',
            self::KEY_CART_ITEM_ADDED => 'Añadido al carrito',
            self::KEY_CART_ITEM_UPDATED => 'Cantidad actualizada en carrito',
            self::KEY_CART_ITEM_REMOVED => 'Eliminado del carrito',
            self::KEY_CART_VIEWED => 'Carrito visto',
            self::KEY_CHECKOUT_STARTED => 'Checkout iniciado',
            self::KEY_PRODUCT_PURCHASED => 'Producto comprado',
            self::KEY_ORDER_COMPLETED => 'Pedido completado',
            self::KEY_ORDER_VIEWED => 'Pedido consultado',
            self::KEY_ORDER_SHIPPING_UPDATED => 'Estado de envío actualizado',
            self::KEY_USER_REGISTERED => 'Usuario registrado',
            self::KEY_USER_LOGGED_IN => 'Inicio de sesión',
            self::KEY_USER_PROFILE_UPDATED => 'Perfil actualizado',
            self::KEY_USER_ACCOUNT_DELETED => 'Cuenta eliminada',
            self::KEY_EXCEPTION_OCCURRED => 'Excepción registrada',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'metadata' => 'array',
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
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
