<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Ajustes de perfil',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Ajustes de perfil" />

    <h1 class="sr-only">Ajustes de perfil</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Perfil"
            description="Actualiza tus datos de contacto y envío."
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Nombre completo"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Correo electrónico</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    placeholder="Correo electrónico"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="phone">Teléfono</Label>
                    <Input
                        id="phone"
                        name="phone"
                        class="mt-1 block w-full"
                        :default-value="user.phone ?? ''"
                        autocomplete="tel"
                        placeholder="+34 600 000 000"
                    />
                    <InputError class="mt-2" :message="errors.phone" />
                </div>

                <div class="grid gap-2">
                    <Label for="postal_code">Código postal</Label>
                    <Input
                        id="postal_code"
                        name="postal_code"
                        class="mt-1 block w-full"
                        :default-value="user.postal_code ?? ''"
                        autocomplete="postal-code"
                        placeholder="28001"
                    />
                    <InputError class="mt-2" :message="errors.postal_code" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="shipping_address">Dirección de envío</Label>
                    <Input
                        id="shipping_address"
                        name="shipping_address"
                        class="mt-1 block w-full"
                        :default-value="user.shipping_address ?? ''"
                        autocomplete="street-address"
                        placeholder="Calle Mayor 12, 3ºB"
                    />
                    <InputError
                        class="mt-2"
                        :message="errors.shipping_address"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="city">Ciudad</Label>
                    <Input
                        id="city"
                        name="city"
                        class="mt-1 block w-full"
                        :default-value="user.city ?? ''"
                        autocomplete="address-level2"
                        placeholder="Madrid"
                    />
                    <InputError class="mt-2" :message="errors.city" />
                </div>
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    Tu correo está pendiente de verificación.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        Reenviar el correo de verificación
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    Te hemos enviado un nuevo enlace de verificación.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing" data-test="update-profile-button"
                    >Guardar</Button
                >
            </div>
        </Form>
    </div>

    <DeleteUser />
</template>
