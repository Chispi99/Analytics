<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    Clock,
    MapPin,
    Package,
    Truck,
    XCircle,
} from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { index as ordersIndex } from '@/routes/orders';
import { show as productsShow } from '@/routes/products';
import type { Order } from '@/types';

const props = defineProps<{
    order: Order;
    statusLabels: Record<string, string>;
}>();

const steps = [
    { key: 'pending', label: 'Pendiente', icon: Clock },
    { key: 'processing', label: 'En preparación', icon: Package },
    { key: 'shipped', label: 'Enviado', icon: Truck },
    { key: 'delivered', label: 'Entregado', icon: CheckCircle2 },
] as const;

const currentStepIndex = computed(() =>
    steps.findIndex((s) => s.key === props.order.shipping_status),
);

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
        : null;
</script>

<template>
    <Head :title="`Pedido ${order.order_number}`" />

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6">
            <Link
                :href="ordersIndex()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Volver a mis pedidos
            </Link>
            <div
                class="mt-2 flex flex-col justify-between gap-2 sm:flex-row sm:items-center"
            >
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">
                        Pedido {{ order.order_number }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        Realizado el
                        {{
                            formatDate(order.placed_at ?? order.created_at) ??
                            '-'
                        }}
                    </p>
                </div>
                <Badge
                    :variant="
                        order.shipping_status === 'cancelled'
                            ? 'destructive'
                            : 'default'
                    "
                    class="w-fit text-sm"
                >
                    {{
                        statusLabels[order.shipping_status] ??
                        order.shipping_status
                    }}
                </Badge>
            </div>
        </div>

        <!-- Shipping Status Tracker -->
        <Card class="mb-6">
            <CardHeader>
                <CardTitle class="text-base">Estado del envío</CardTitle>
            </CardHeader>
            <CardContent>
                <div
                    v-if="order.shipping_status === 'cancelled'"
                    class="flex items-center gap-3 rounded-lg border border-destructive/30 bg-destructive/10 p-4 text-destructive"
                >
                    <XCircle class="size-5 shrink-0" />
                    <div>
                        <p class="font-medium">Pedido cancelado</p>
                        <p class="text-xs opacity-80">
                            Este pedido fue cancelado y no se enviará.
                        </p>
                    </div>
                </div>

                <div v-else class="grid gap-4 sm:grid-cols-4">
                    <div
                        v-for="(step, idx) in steps"
                        :key="step.key"
                        class="flex items-center gap-3 rounded-lg border p-3 transition"
                        :class="
                            idx <= currentStepIndex
                                ? 'border-primary bg-primary/5 text-foreground'
                                : 'border-border/60 text-muted-foreground opacity-60'
                        "
                    >
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-full"
                            :class="
                                idx <= currentStepIndex
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-muted'
                            "
                        >
                            <component :is="step.icon" class="size-4" />
                        </div>
                        <div class="text-sm font-medium">{{ step.label }}</div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
            <!-- Purchased Products -->
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">
                        Productos comprados ({{ order.items?.length ?? 0 }})
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-for="item in order.items ?? []"
                        :key="item.id"
                        class="flex items-center justify-between gap-4 rounded-lg border p-3"
                    >
                        <div class="min-w-0">
                            <Link
                                v-if="item.product"
                                :href="productsShow(item.product.slug)"
                                class="font-medium hover:underline"
                            >
                                {{ item.product_name }}
                            </Link>
                            <p v-else class="font-medium">
                                {{ item.product_name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                SKU: {{ item.product_sku ?? 'N/A' }} · Cantidad:
                                {{ item.quantity }} x
                                {{ formatPrice(item.unit_price) }}
                            </p>
                        </div>
                        <span class="shrink-0 font-semibold">
                            {{ formatPrice(item.subtotal) }}
                        </span>
                    </div>

                    <Separator />

                    <div class="flex justify-between pt-1 text-base font-bold">
                        <span>Total pagado</span>
                        <span>{{ formatPrice(order.total) }}</span>
                    </div>
                </CardContent>
            </Card>

            <!-- Shipping Details -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <MapPin class="size-4 text-primary" />
                        Dirección de entrega
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-2 text-sm">
                    <p class="font-medium">{{ order.shipping_name }}</p>
                    <p class="text-muted-foreground">
                        {{ order.shipping_email }}
                    </p>
                    <p
                        v-if="order.shipping_phone"
                        class="text-muted-foreground"
                    >
                        {{ order.shipping_phone }}
                    </p>
                    <Separator class="my-2" />
                    <p>{{ order.shipping_address }}</p>
                    <p>
                        {{ order.shipping_postal_code }}
                        {{ order.shipping_city }}
                    </p>
                    <div v-if="order.notes" class="pt-2">
                        <p class="text-xs font-medium text-muted-foreground">
                            Notas:
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ order.notes }}
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
