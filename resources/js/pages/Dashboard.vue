<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Package,
    ShieldCheck,
    ShoppingBag,
    ShoppingCart,
    Store,
} from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard, home } from '@/routes';
import { index as cartIndex } from '@/routes/cart';
import { index as ordersIndex, show as ordersShow } from '@/routes/orders';
import { show as productsShow } from '@/routes/products';
import type { Order, Product } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const props = withDefaults(
    defineProps<{
        stats?: {
            orders_count: number;
            total_spent: number;
            pending_orders: number;
        };
        recentOrders?: Order[];
        featuredProducts?: Product[];
        statusLabels?: Record<string, string>;
    }>(),
    {
        stats: () => ({
            orders_count: 0,
            total_spent: 0,
            pending_orders: 0,
        }),
        recentOrders: () => [],
        featuredProducts: () => [],
        statusLabels: () => ({}),
    },
);

const page = usePage();
const user = computed(() => page.props.auth.user);
const cartCount = computed(() => page.props.cartCount ?? 0);

const formatPrice = (value: string | number) =>
    new Intl.NumberFormat('es-ES', {
        style: 'currency',
        currency: 'EUR',
    }).format(Number(value));
</script>

<template>
    <Head title="Mi cuenta" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 rounded-xl border bg-card p-6 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Hola, {{ user.name }}
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Gestiona tus pedidos, tu carrito y los datos de tu cuenta.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" as-child>
                    <Link :href="home()">
                        <Store class="mr-2 size-4" />
                        Ir a la tienda
                    </Link>
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="cartIndex()">
                        <ShoppingCart class="mr-2 size-4" />
                        Carrito ({{ cartCount }})
                    </Link>
                </Button>
                <Button
                    v-if="user.is_admin"
                    as-child
                    class="bg-amber-600 text-white hover:bg-amber-700"
                >
                    <a href="/admin">
                        <ShieldCheck class="mr-2 size-4" />
                        Analíticas Filament
                    </a>
                </Button>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Pedidos realizados</CardDescription>
                    <CardTitle class="text-3xl">{{
                        props.stats.orders_count
                    }}</CardTitle>
                </CardHeader>
                <CardContent>
                    <Link
                        :href="ordersIndex()"
                        class="inline-flex items-center text-xs font-medium text-primary hover:underline"
                    >
                        Ver historial completo
                        <ArrowRight class="ml-1 size-3.5" />
                    </Link>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Total invertido</CardDescription>
                    <CardTitle class="text-3xl">{{
                        formatPrice(props.stats.total_spent)
                    }}</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-xs text-muted-foreground">
                        Acumulado en compras completadas
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Envíos en curso</CardDescription>
                    <CardTitle class="text-3xl">{{
                        props.stats.pending_orders
                    }}</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-xs text-muted-foreground">
                        Pedidos pendientes, en preparación o enviados
                    </p>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <div>
                        <CardTitle class="text-base"
                            >Pedidos recientes</CardTitle
                        >
                        <CardDescription
                            >Seguimiento de estado de envío</CardDescription
                        >
                    </div>
                    <Button variant="ghost" size="sm" as-child>
                        <Link :href="ordersIndex()">Ver todos</Link>
                    </Button>
                </CardHeader>
                <CardContent>
                    <div
                        v-if="props.recentOrders.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        <Package class="mx-auto mb-2 size-8 opacity-40" />
                        Todavía no has realizado ningún pedido.
                    </div>
                    <div v-else class="space-y-3">
                        <Link
                            v-for="order in props.recentOrders"
                            :key="order.id"
                            :href="ordersShow(order.id)"
                            class="flex items-center justify-between rounded-lg border p-3 transition hover:bg-accent/50"
                        >
                            <div>
                                <p class="font-medium">
                                    {{ order.order_number }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ order.items?.length ?? 0 }} producto(s) ·
                                    {{ order.shipping_city }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                <Badge variant="secondary">
                                    {{
                                        props.statusLabels[
                                            order.shipping_status
                                        ] ?? order.shipping_status
                                    }}
                                </Badge>
                                <span class="font-semibold">{{
                                    formatPrice(order.total)
                                }}</span>
                            </div>
                        </Link>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <div>
                        <CardTitle class="text-base"
                            >Productos destacados</CardTitle
                        >
                        <CardDescription
                            >Explora el catálogo disponible</CardDescription
                        >
                    </div>
                    <Button variant="ghost" size="sm" as-child>
                        <Link :href="home()">Catálogo</Link>
                    </Button>
                </CardHeader>
                <CardContent>
                    <div
                        v-if="props.featuredProducts.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        <ShoppingBag class="mx-auto mb-2 size-8 opacity-40" />
                        Sin productos destacados por el momento.
                    </div>
                    <div v-else class="space-y-3">
                        <Link
                            v-for="product in props.featuredProducts"
                            :key="product.id"
                            :href="productsShow(product.slug)"
                            class="flex items-center justify-between rounded-lg border p-3 transition hover:bg-accent/50"
                        >
                            <div class="min-w-0 pr-3">
                                <p class="truncate font-medium">
                                    {{ product.name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ product.category?.name ?? 'General' }} ·
                                    Stock: {{ product.stock }}
                                </p>
                            </div>
                            <span class="shrink-0 font-semibold">{{
                                formatPrice(product.price)
                            }}</span>
                        </Link>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
