<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    LayoutDashboard,
    LogIn,
    Search,
    ShieldCheck,
    ShoppingBag,
    ShoppingCart,
    User as UserIcon,
    UserPlus,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Toaster } from '@/components/ui/sonner';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { getInitials } from '@/composables/useInitials';
import { dashboard, home, login, register } from '@/routes';
import { index as cartIndex } from '@/routes/cart';
import { index as ordersIndex } from '@/routes/orders';
import { index as productsIndex } from '@/routes/products';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const cartCount = computed(() => page.props.cartCount ?? 0);

const quickSearch = ref('');

const handleQuickSearch = () => {
    router.get(
        productsIndex.url({
            query: quickSearch.value.trim()
                ? { q: quickSearch.value.trim() }
                : undefined,
        }),
    );
};
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <header
            class="sticky top-0 z-40 border-b border-border/80 bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/75"
        >
            <div
                class="mx-auto flex min-h-16 max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2 sm:gap-4 sm:px-8 lg:px-12"
            >
                <div class="flex items-center gap-6">
                    <Link
                        :href="home()"
                        class="flex items-center gap-2.5 font-semibold tracking-tight"
                    >
                        <span
                            class="flex size-8 items-center justify-center rounded-lg bg-[#c34421] text-white"
                        >
                            <ShoppingBag class="size-5" />
                        </span>
                        <span class="text-base sm:text-lg">AnalyticsStore</span>
                    </Link>

                    <nav class="hidden items-center gap-1 md:flex">
                        <Link
                            :href="productsIndex()"
                            class="rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground transition hover:bg-accent hover:text-foreground"
                        >
                            Catálogo
                        </Link>
                        <Link
                            v-if="user"
                            :href="ordersIndex()"
                            class="rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground transition hover:bg-accent hover:text-foreground"
                        >
                            Mis pedidos
                        </Link>
                        <Link
                            v-if="user"
                            :href="dashboard()"
                            class="rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground transition hover:bg-accent hover:text-foreground"
                        >
                            Mi cuenta
                        </Link>
                        <a
                            v-if="user?.is_admin"
                            href="/admin"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium text-amber-600 transition hover:bg-amber-50 dark:text-amber-400 dark:hover:bg-amber-950/40"
                        >
                            <ShieldCheck class="size-4" />
                            Admin Filament
                        </a>
                    </nav>
                </div>

                <form
                    @submit.prevent="handleQuickSearch"
                    v-if="page.component !== 'products/Index'"
                    class="hidden max-w-xs flex-1 items-center lg:flex"
                >
                    <div class="relative w-full">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="quickSearch"
                            type="search"
                            placeholder="Buscar productos, marcas, SKU..."
                            class="h-9 w-full pl-9"
                        />
                    </div>
                </form>

                <div class="flex items-center gap-2">
                    <Button variant="ghost" size="sm" as-child class="relative">
                        <Link
                            :href="cartIndex()"
                            aria-label="Carrito de compra"
                        >
                            <ShoppingCart class="size-4" />
                            <span class="hidden sm:inline">Carrito</span>
                            <Badge
                                v-if="cartCount > 0"
                                variant="default"
                                class="ml-1 h-5 min-w-5 justify-center rounded-full px-1.5 text-[11px]"
                            >
                                {{ cartCount }}
                            </Badge>
                        </Link>
                    </Button>

                    <template v-if="user">
                        <DropdownMenu>
                            <DropdownMenuTrigger :as-child="true">
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    aria-label="Menú de cuenta"
                                    class="gap-2 rounded-full pr-2.5 pl-1.5"
                                >
                                    <Avatar class="size-7">
                                        <AvatarFallback
                                            class="bg-primary/10 text-xs font-semibold text-primary"
                                        >
                                            {{ getInitials(user.name) }}
                                        </AvatarFallback>
                                    </Avatar>
                                    <span
                                        class="hidden max-w-[120px] truncate text-sm font-medium md:inline"
                                    >
                                        {{ user.name }}
                                    </span>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" class="w-56">
                                <UserMenuContent :user="user" />
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </template>
                    <template v-else>
                        <Button variant="ghost" size="sm" as-child>
                            <Link :href="login()" aria-label="Entrar">
                                <LogIn class="size-4" />
                                <span class="hidden sm:inline">Entrar</span>
                            </Link>
                        </Button>
                        <Button size="sm" as-child>
                            <Link :href="register()">
                                <UserPlus class="hidden size-4 sm:inline" />
                                Crear cuenta
                            </Link>
                        </Button>
                    </template>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="mt-16 border-t border-border/70 bg-muted/30">
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-8 text-sm text-muted-foreground sm:flex-row sm:px-6 lg:px-8"
            >
                <div class="flex items-center gap-2">
                    <ShoppingBag class="size-4 text-primary" />
                    <span class="font-medium text-foreground"
                        >AnalyticsStore</span
                    >
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <Link :href="productsIndex()" class="hover:text-foreground">
                        Productos
                    </Link>
                    <Link
                        v-if="user"
                        :href="ordersIndex()"
                        class="hover:text-foreground"
                    >
                        Pedidos
                    </Link>
                    <Link
                        v-if="user"
                        :href="cartIndex()"
                        class="hover:text-foreground"
                    >
                        Carrito
                    </Link>
                    <Link
                        v-if="user"
                        :href="dashboard()"
                        class="hover:text-foreground"
                    >
                        <span class="inline-flex items-center gap-1">
                            <UserIcon class="size-3.5" /> Cuenta
                        </span>
                    </Link>
                    <a
                        v-if="user?.is_admin"
                        href="/admin"
                        class="inline-flex items-center gap-1 font-medium text-amber-600 hover:underline dark:text-amber-400"
                    >
                        <LayoutDashboard class="size-3.5" /> Panel Filament
                    </a>
                </div>
            </div>
        </footer>
    </div>
    <Toaster />
</template>
