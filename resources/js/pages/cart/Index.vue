<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import {
    ArrowRight,
    Minus,
    Package,
    Plus,
    ShoppingBag,
    ShoppingCart,
    Trash2,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import {
    clear as cartClear,
    destroy as cartDestroy,
    update as cartUpdate,
} from '@/routes/cart';
import { create as checkoutCreate } from '@/routes/checkout';
import {
    index as productsIndex,
    show as productsShow,
} from '@/routes/products';
import type { Cart, CartItem } from '@/types';

defineProps<{
    cart: Cart;
}>();

const updateQuantity = (item: CartItem, newQty: number) => {
    if (newQty < 1) {
        removeItem(item);
        return;
    }

    router.patch(
        cartUpdate.url(item.id),
        { quantity: newQty },
        {
            preserveScroll: true,
            onError: (errors) =>
                toast.error(
                    errors.quantity ?? 'No se pudo actualizar el carrito.',
                ),
        },
    );
};

const removeItem = (item: CartItem) => {
    router.delete(cartDestroy.url(item.id), {
        preserveScroll: true,
    });
};

const clearAll = () => {
    router.delete(cartClear.url(), {
        preserveScroll: true,
    });
};

const formatPrice = (value: string | number) =>
    new Intl.NumberFormat('es-ES', {
        style: 'currency',
        currency: 'EUR',
    }).format(Number(value));
</script>

<template>
    <Head title="Carrito de compra" />

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div
            class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-3xl font-bold tracking-tight">
                    Tu carrito de compra
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Revisa los productos seleccionados antes de proceder al
                    envío.
                </p>
            </div>

            <Button
                v-if="cart.items.length > 0"
                variant="outline"
                size="sm"
                @click="clearAll"
            >
                <Trash2 class="mr-2 size-4" />
                Vaciar carrito
            </Button>
        </div>

        <div
            v-if="cart.items.length === 0"
            class="flex flex-col items-center justify-center rounded-2xl border border-dashed py-16 text-center"
        >
            <ShoppingCart class="mb-4 size-14 text-muted-foreground/40" />
            <h2 class="text-xl font-semibold">Tu carrito está vacío</h2>
            <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                Explora nuestro catálogo y añade productos para comenzar tu
                compra.
            </p>
            <Button class="mt-6" as-child>
                <Link :href="productsIndex()">
                    <ShoppingBag class="mr-2 size-4" />
                    Explorar productos
                </Link>
            </Button>
        </div>

        <div v-else class="grid gap-8 lg:grid-cols-[1fr_360px]">
            <div class="space-y-4">
                <Card v-for="item in cart.items" :key="item.id">
                    <CardContent
                        class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center"
                    >
                        <Link
                            :href="productsShow(item.product.slug)"
                            class="size-24 shrink-0 overflow-hidden rounded-lg border bg-muted"
                        >
                            <img
                                v-if="item.product.image_src"
                                :src="item.product.image_src"
                                :alt="item.product.name"
                                class="h-full w-full object-cover"
                            />
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center text-muted-foreground"
                            >
                                <Package class="size-8 opacity-40" />
                            </div>
                        </Link>

                        <div class="min-w-0 flex-1 space-y-1">
                            <p class="text-xs text-muted-foreground">
                                {{ item.product.category?.name ?? 'General' }} ·
                                SKU {{ item.product.sku }}
                            </p>
                            <Link
                                :href="productsShow(item.product.slug)"
                                class="block truncate text-base font-semibold hover:underline"
                            >
                                {{ item.product.name }}
                            </Link>
                            <p class="text-sm text-muted-foreground">
                                Precio unitario:
                                {{ formatPrice(item.unit_price) }}
                            </p>
                        </div>

                        <div
                            class="flex items-center justify-between gap-4 sm:justify-end"
                        >
                            <div
                                class="flex items-center rounded-md border bg-background"
                            >
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8 rounded-r-none"
                                    @click="
                                        updateQuantity(item, item.quantity - 1)
                                    "
                                >
                                    <Minus class="size-3.5" />
                                </Button>
                                <span
                                    class="w-10 text-center text-sm font-medium"
                                >
                                    {{ item.quantity }}
                                </span>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8 rounded-l-none"
                                    :disabled="
                                        item.quantity >= item.product.stock
                                    "
                                    @click="
                                        updateQuantity(item, item.quantity + 1)
                                    "
                                >
                                    <Plus class="size-3.5" />
                                </Button>
                            </div>

                            <div class="w-24 text-right font-bold">
                                {{ formatPrice(item.subtotal) }}
                            </div>

                            <Button
                                variant="ghost"
                                size="icon"
                                class="text-muted-foreground hover:text-destructive"
                                @click="removeItem(item)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div>
                <Card class="sticky top-24">
                    <CardHeader>
                        <CardTitle>Resumen del pedido</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground"
                                >Artículos ({{ cart.total_items }})</span
                            >
                            <span>{{ formatPrice(cart.total) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Envío</span>
                            <span class="font-medium text-emerald-600"
                                >Gratis</span
                            >
                        </div>
                        <Separator />
                        <div class="flex justify-between text-base font-bold">
                            <span>Total</span>
                            <span>{{ formatPrice(cart.total) }}</span>
                        </div>
                    </CardContent>
                    <CardFooter class="flex flex-col gap-2">
                        <Button size="lg" class="w-full" as-child>
                            <Link :href="checkoutCreate()">
                                Tramitar pedido
                                <ArrowRight class="ml-2 size-4" />
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            class="w-full"
                            as-child
                        >
                            <Link :href="productsIndex()">
                                Seguir comprando
                            </Link>
                        </Button>
                    </CardFooter>
                </Card>
            </div>
        </div>
    </div>
</template>
