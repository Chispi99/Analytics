<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, Lock, Truck } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { index as cartIndex } from '@/routes/cart';
import { store as ordersStore } from '@/routes/orders';
import type { Cart } from '@/types';

const props = defineProps<{
    cart: Cart;
    defaults: {
        shipping_name: string;
        shipping_email: string;
        shipping_phone: string;
        shipping_address: string;
        shipping_city: string;
        shipping_postal_code: string;
    };
}>();

const form = useForm({
    shipping_name: props.defaults.shipping_name,
    shipping_email: props.defaults.shipping_email,
    shipping_phone: props.defaults.shipping_phone,
    shipping_address: props.defaults.shipping_address,
    shipping_city: props.defaults.shipping_city,
    shipping_postal_code: props.defaults.shipping_postal_code,
    notes: '',
});

const submit = () => {
    form.post(ordersStore.url());
};

const formatPrice = (value: string | number) =>
    new Intl.NumberFormat('es-ES', {
        style: 'currency',
        currency: 'EUR',
    }).format(Number(value));
</script>

<template>
    <Head title="Finalizar compra" />

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6">
            <Link
                :href="cartIndex()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Volver al carrito
            </Link>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">
                Finalizar compra
            </h1>
        </div>

        <div class="grid gap-8 lg:grid-cols-[1fr_380px]">
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Truck class="size-5 text-primary" />
                        Datos de envío
                    </CardTitle>
                    <CardDescription>
                        Indica la dirección donde recibirás tu pedido.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-5">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="shipping_name"
                                    >Nombre completo</Label
                                >
                                <Input
                                    id="shipping_name"
                                    v-model="form.shipping_name"
                                    required
                                />
                                <InputError
                                    :message="form.errors.shipping_name"
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label for="shipping_email">Email</Label>
                                <Input
                                    id="shipping_email"
                                    v-model="form.shipping_email"
                                    type="email"
                                    required
                                />
                                <InputError
                                    :message="form.errors.shipping_email"
                                />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="shipping_phone">Teléfono</Label>
                                <Input
                                    id="shipping_phone"
                                    v-model="form.shipping_phone"
                                    placeholder="+34 600 000 000"
                                />
                                <InputError
                                    :message="form.errors.shipping_phone"
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label for="shipping_postal_code"
                                    >Código postal</Label
                                >
                                <Input
                                    id="shipping_postal_code"
                                    v-model="form.shipping_postal_code"
                                    required
                                    placeholder="28001"
                                />
                                <InputError
                                    :message="form.errors.shipping_postal_code"
                                />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="shipping_address">Dirección</Label>
                                <Input
                                    id="shipping_address"
                                    v-model="form.shipping_address"
                                    required
                                    placeholder="Calle Mayor 12, 3ºB"
                                />
                                <InputError
                                    :message="form.errors.shipping_address"
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label for="shipping_city">Ciudad</Label>
                                <Input
                                    id="shipping_city"
                                    v-model="form.shipping_city"
                                    required
                                    placeholder="Madrid"
                                />
                                <InputError
                                    :message="form.errors.shipping_city"
                                />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="notes"
                                >Notas de entrega (opcional)</Label
                            >
                            <textarea
                                id="notes"
                                v-model="form.notes"
                                rows="3"
                                placeholder="Horario preferido, portería, instrucciones..."
                                class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            />
                            <InputError :message="form.errors.notes" />
                        </div>

                        <InputError
                            :message="
                                (form.errors as Record<string, string>).cart
                            "
                        />

                        <Button
                            type="submit"
                            size="lg"
                            class="w-full"
                            :disabled="form.processing"
                        >
                            <CheckCircle2 class="mr-2 size-4" />
                            Confirmar y realizar pedido ({{
                                formatPrice(cart.total)
                            }})
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <div>
                <Card class="sticky top-24">
                    <CardHeader>
                        <CardTitle
                            >Tu pedido ({{ cart.total_items }})</CardTitle
                        >
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-3">
                            <div
                                v-for="item in cart.items"
                                :key="item.id"
                                class="flex items-start justify-between gap-3 text-sm"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-medium">
                                        {{ item.product.name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ item.quantity }} x
                                        {{ formatPrice(item.unit_price) }}
                                    </p>
                                </div>
                                <span class="shrink-0 font-medium">
                                    {{ formatPrice(item.subtotal) }}
                                </span>
                            </div>
                        </div>

                        <Separator />

                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Envío</span>
                                <span class="font-medium text-emerald-600"
                                    >Gratis</span
                                >
                            </div>
                            <div
                                class="flex justify-between text-base font-bold"
                            >
                                <span>Total a pagar</span>
                                <span>{{ formatPrice(cart.total) }}</span>
                            </div>
                        </div>

                        <div
                            class="flex items-center gap-2 rounded-lg bg-muted/50 p-3 text-xs text-muted-foreground"
                        >
                            <Lock class="size-4 shrink-0" />
                            <span>
                                Al confirmar se descontará el stock y podrás
                                seguir el estado de envío en tiempo real.
                            </span>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
