<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Package, ShoppingBag } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { show as ordersShow } from '@/routes/orders';
import { index as productsIndex } from '@/routes/products';
import type { Order, PaginatedData } from '@/types';

defineProps<{
    orders: PaginatedData<Order>;
    statusLabels: Record<string, string>;
}>();

const statusVariant = (status: Order['shipping_status']) => {
    switch (status) {
        case 'delivered':
            return 'default';
        case 'cancelled':
            return 'destructive';
        default:
            return 'secondary';
    }
};

const formatPrice = (value: string | number) =>
    new Intl.NumberFormat('es-ES', {
        style: 'currency',
        currency: 'EUR',
    }).format(Number(value));

const formatDate = (date: string | null) =>
    date
        ? new Intl.DateTimeFormat('es-ES', {
              dateStyle: 'medium',
              timeStyle: 'short',
          }).format(new Date(date))
        : '-';
</script>

<template>
    <Head title="Mis pedidos" />

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Mis pedidos</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Consulta el listado de productos comprados y el estado de
                    envío de cada compra.
                </p>
            </div>
            <Button variant="outline" as-child>
                <Link :href="productsIndex()">Seguir comprando</Link>
            </Button>
        </div>

        <div
            v-if="orders.data.length === 0"
            class="flex flex-col items-center justify-center rounded-2xl border border-dashed py-16 text-center"
        >
            <Package class="mb-4 size-14 text-muted-foreground/40" />
            <h2 class="text-xl font-semibold">No tienes pedidos todavía</h2>
            <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                Cuando completes una compra aparecerá aquí junto con su estado
                de envío.
            </p>
            <Button class="mt-6" as-child>
                <Link :href="productsIndex()">
                    <ShoppingBag class="mr-2 size-4" />
                    Ir a la tienda
                </Link>
            </Button>
        </div>

        <div v-else class="space-y-4">
            <Card v-for="order in orders.data" :key="order.id">
                <CardHeader
                    class="flex flex-col justify-between gap-3 border-b bg-muted/20 py-4 sm:flex-row sm:items-center"
                >
                    <div class="flex flex-wrap items-center gap-4">
                        <div>
                            <p class="text-xs text-muted-foreground">Pedido</p>
                            <CardTitle class="text-base">{{
                                order.order_number
                            }}</CardTitle>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Fecha</p>
                            <p class="text-sm font-medium">
                                {{
                                    formatDate(
                                        order.placed_at ?? order.created_at,
                                    )
                                }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Envío</p>
                            <p class="text-sm font-medium">
                                {{ order.shipping_city }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <Badge :variant="statusVariant(order.shipping_status)">
                            {{
                                statusLabels[order.shipping_status] ??
                                order.shipping_status
                            }}
                        </Badge>
                        <span class="text-lg font-bold">
                            {{ formatPrice(order.total) }}
                        </span>
                        <Button size="sm" variant="outline" as-child>
                            <Link :href="ordersShow(order.id)">
                                Ver detalle
                                <ArrowRight class="ml-1.5 size-4" />
                            </Link>
                        </Button>
                    </div>
                </CardHeader>

                <CardContent class="p-4">
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="item in order.items ?? []"
                            :key="item.id"
                            class="flex items-center justify-between rounded-lg border p-2.5 text-sm"
                        >
                            <div class="min-w-0 pr-2">
                                <p class="truncate font-medium">
                                    {{ item.product_name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ item.quantity }} x
                                    {{ formatPrice(item.unit_price) }}
                                </p>
                            </div>
                            <span class="shrink-0 font-semibold">
                                {{ formatPrice(item.subtotal) }}
                            </span>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
