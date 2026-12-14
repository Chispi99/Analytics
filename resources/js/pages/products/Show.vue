<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    Package,
    ShieldCheck,
    ShoppingBag,
    ShoppingCart,
    Truck,
    XCircle,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { login } from '@/routes';
import { store as cartStore } from '@/routes/cart';
import {
    index as productsIndex,
    show as productsShow,
} from '@/routes/products';
import type { Product } from '@/types';

const props = defineProps<{
    product: Product;
    relatedProducts: Product[];
}>();

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));
const quantity = ref(1);
const processing = ref(false);
const errorMessage = ref('');

const submitToCart = (buyNow: boolean) => {
    if (!isAuthenticated.value) {
        router.visit(login.url());
        return;
    }

    errorMessage.value = '';
    processing.value = true;

    router.post(
        cartStore.url(),
        {
            product_id: props.product.id,
            quantity: quantity.value,
            buy_now: buyNow,
        },
        {
            preserveScroll: true,
            onError: (errors) => {
                errorMessage.value =
                    errors.quantity ?? 'No se pudo añadir al carrito.';
            },
            onFinish: () => {
                processing.value = false;
            },
        },
    );
};

const formatPrice = (value: string | number) =>
    new Intl.NumberFormat('es-ES', {
        style: 'currency',
        currency: 'EUR',
    }).format(Number(value));
</script>

<template>
    <Head :title="product.name" />

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center gap-2 text-sm text-muted-foreground">
            <Link
                :href="productsIndex()"
                class="inline-flex items-center gap-1 hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Volver al catálogo
            </Link>
            <span>/</span>
            <Link
                v-if="product.category"
                :href="
                    productsIndex.url({
                        query: { category: product.category.slug },
                    })
                "
                class="hover:text-foreground"
            >
                {{ product.category.name }}
            </Link>
            <span v-if="product.category">/</span>
            <span class="truncate text-foreground">{{ product.name }}</span>
        </div>

        <div class="grid gap-10 lg:grid-cols-2">
            <!-- Image -->
            <div
                class="relative aspect-square overflow-hidden rounded-2xl border bg-muted"
            >
                <img
                    v-if="product.image_src"
                    :src="product.image_src"
                    :alt="product.name"
                    class="h-full w-full object-cover"
                />
                <div
                    v-else
                    class="flex h-full w-full items-center justify-center bg-gradient-to-br from-muted to-muted/40 text-muted-foreground"
                >
                    <Package class="size-24 opacity-30" />
                </div>

                <div class="absolute top-4 left-4 flex gap-2">
                    <Badge v-if="product.is_featured">Destacado</Badge>
                    <Badge v-if="product.compare_at_price" variant="secondary">
                        Oferta
                    </Badge>
                </div>
            </div>

            <!-- Details -->
            <div class="flex flex-col space-y-6">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <Badge v-if="product.category" variant="outline">
                            {{ product.category.name }}
                        </Badge>
                        <span
                            v-if="product.brand"
                            class="font-medium text-muted-foreground"
                        >
                            {{ product.brand }}
                        </span>
                        <span class="text-xs text-muted-foreground">
                            SKU: {{ product.sku }}
                        </span>
                    </div>

                    <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
                        {{ product.name }}
                    </h1>
                </div>

                <div class="flex items-baseline gap-3">
                    <span class="text-3xl font-bold">
                        {{ formatPrice(product.price) }}
                    </span>
                    <span
                        v-if="product.compare_at_price"
                        class="text-lg text-muted-foreground line-through"
                    >
                        {{ formatPrice(product.compare_at_price) }}
                    </span>
                </div>

                <div class="flex items-center gap-2 text-sm">
                    <template v-if="product.stock > 0">
                        <CheckCircle2 class="size-4 text-emerald-600" />
                        <span
                            class="font-medium text-emerald-700 dark:text-emerald-400"
                        >
                            En stock ({{ product.stock }} unidades disponibles)
                        </span>
                    </template>
                    <template v-else>
                        <XCircle class="size-4 text-destructive" />
                        <span class="font-medium text-destructive">
                            Sin stock disponible
                        </span>
                    </template>
                </div>

                <p class="leading-relaxed text-muted-foreground">
                    {{ product.description }}
                </p>

                <Separator />

                <div class="space-y-4">
                    <div class="flex items-end gap-4">
                        <div class="w-28 space-y-1.5">
                            <Label for="quantity">Cantidad</Label>
                            <Input
                                id="quantity"
                                v-model.number="quantity"
                                type="number"
                                min="1"
                                :max="Math.max(1, product.stock)"
                                :disabled="product.stock === 0"
                            />
                        </div>

                        <div class="flex flex-1 flex-wrap gap-3">
                            <Button
                                size="lg"
                                class="flex-1"
                                :disabled="product.stock === 0 || processing"
                                @click="submitToCart(false)"
                            >
                                <ShoppingCart class="mr-2 size-4" />
                                Añadir al carrito
                            </Button>

                            <Button
                                size="lg"
                                variant="secondary"
                                class="flex-1"
                                :disabled="product.stock === 0 || processing"
                                @click="submitToCart(true)"
                            >
                                <ShoppingBag class="mr-2 size-4" />
                                Comprar ahora
                            </Button>
                        </div>
                    </div>

                    <p
                        v-if="errorMessage"
                        class="text-sm font-medium text-destructive"
                    >
                        {{ errorMessage }}
                    </p>

                    <p
                        v-if="!isAuthenticated"
                        class="text-xs text-muted-foreground"
                    >
                        Inicia sesión o crea una cuenta para guardar productos
                        en tu carrito y completar pedidos.
                    </p>
                </div>

                <div
                    class="grid gap-3 rounded-xl border bg-muted/30 p-4 sm:grid-cols-2"
                >
                    <div class="flex items-start gap-3">
                        <Truck class="mt-0.5 size-5 text-primary" />
                        <div class="text-sm">
                            <p class="font-medium">Envío con seguimiento</p>
                            <p class="text-xs text-muted-foreground">
                                Consulta el estado en tiempo real desde Mis
                                pedidos.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <ShieldCheck class="mt-0.5 size-5 text-primary" />
                        <div class="text-sm">
                            <p class="font-medium">Compra protegida</p>
                            <p class="text-xs text-muted-foreground">
                                Reserva de stock verificada al confirmar tu
                                pedido.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related products -->
        <div v-if="relatedProducts.length > 0" class="mt-16 space-y-6">
            <h2 class="text-2xl font-bold tracking-tight">
                Productos relacionados
            </h2>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <Card
                    v-for="item in relatedProducts"
                    :key="item.id"
                    class="overflow-hidden transition hover:shadow-md"
                >
                    <Link
                        :href="productsShow(item.slug)"
                        class="block aspect-[4/3] bg-muted"
                    >
                        <img
                            v-if="item.image_src"
                            :src="item.image_src"
                            :alt="item.name"
                            class="h-full w-full object-cover"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center text-muted-foreground"
                        >
                            <Package class="size-10 opacity-40" />
                        </div>
                    </Link>
                    <CardContent class="p-4">
                        <Link
                            :href="productsShow(item.slug)"
                            class="line-clamp-1 font-semibold hover:underline"
                        >
                            {{ item.name }}
                        </Link>
                        <p class="mt-1 font-bold">
                            {{ formatPrice(item.price) }}
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
