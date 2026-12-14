<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowDownUp,
    ArrowRight,
    Check,
    ChevronLeft,
    ChevronRight,
    Package,
    Plus,
    Search,
    SlidersHorizontal,
    X,
} from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { login } from '@/routes';
import { store as cartStore } from '@/routes/cart';
import {
    index as productsIndex,
    show as productsShow,
} from '@/routes/products';
import type { Category, PaginatedData, Product } from '@/types';
const props = defineProps<{
    products: PaginatedData<Product>;
    categories: Category[];
    brands: string[];
    filters: {
        q: string;
        category: string;
        brand: string;
        min_price: string | number;
        max_price: string | number;
        in_stock: boolean;
        sort: string;
    };
}>();

const filtersOpen = ref(false);
const pending = ref<number | null>(null);
const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));

const form = reactive({
    q: props.filters.q ?? '',
    category: props.filters.category ?? '',
    brand: props.filters.brand ?? '',
    min_price: String(props.filters.min_price ?? ''),
    max_price: String(props.filters.max_price ?? ''),
    in_stock: Boolean(props.filters.in_stock),
    sort: props.filters.sort ?? 'featured',
});

const hasActiveFilters = computed(
    () =>
        Boolean(form.q) ||
        Boolean(form.category) ||
        Boolean(form.brand) ||
        Boolean(form.min_price) ||
        Boolean(form.max_price) ||
        form.in_stock ||
        form.sort !== 'featured',
);

const applyFilters = () => {
    const query: Record<string, string | number | boolean> = {};
    if (form.q.trim()) query.q = form.q.trim();
    if (form.category) query.category = form.category;
    if (form.brand) query.brand = form.brand;
    if (form.min_price !== '') query.min_price = form.min_price;
    if (form.max_price !== '') query.max_price = form.max_price;
    if (form.in_stock) query.in_stock = 1;
    if (form.sort && form.sort !== 'featured') query.sort = form.sort;

    router.get(productsIndex.url({ query }), {}, { preserveScroll: true });
};

const selectCategory = (slug: string) => {
    form.category = form.category === slug ? '' : slug;
    applyFilters();
};

const clearFilters = () => {
    form.q = '';
    form.category = '';
    form.brand = '';
    form.min_price = '';
    form.max_price = '';
    form.in_stock = false;
    form.sort = 'featured';
    router.get(productsIndex.url());
};

const addToCart = (product: Product) => {
    if (!isAuthenticated.value) {
        router.visit(login.url());
        return;
    }

    if (pending.value !== null) return;
    pending.value = product.id;
    router.post(
        cartStore.url(),
        {
            product_id: product.id,
            quantity: 1,
        },
        {
            preserveScroll: true,
            onError: (errors) =>
                toast.error(
                    errors.quantity ??
                        errors.product_id ??
                        'No se pudo añadir al carrito.',
                ),
            onFinish: () => {
                pending.value = null;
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
    <Head title="Catálogo de objetos" />
    <div class="mx-auto max-w-7xl px-5 pb-12 sm:px-8 lg:px-12">
        <section
            class="flex flex-col gap-6 pt-10 pb-8 sm:pt-14 md:flex-row md:items-end md:justify-between lg:pt-18 lg:pb-10"
        >
            <h1
                class="text-5xl leading-[0.98] font-semibold tracking-[-.065em] sm:text-6xl lg:text-7xl"
            >
                Catálogo de objetos<span class="text-[#d7522c]">.</span>
            </h1>
            <form
                aria-label="Buscar en el catálogo"
                class="flex w-full items-center gap-3 border-b border-foreground/50 pb-2.5 md:w-72"
                @submit.prevent="applyFilters"
            >
                <Search class="size-4 shrink-0" />
                <input
                    v-model="form.q"
                    aria-label="Producto, marca o SKU"
                    type="search"
                    placeholder="Producto, marca o SKU"
                    class="min-w-0 flex-1 bg-transparent text-sm outline-none focus-visible:underline"
                />
                <button aria-label="Buscar" class="rounded p-1 hover:bg-muted">
                    <ArrowRight class="size-4" />
                </button>
            </form>
        </section>

        <div
            class="flex flex-col gap-4 border-y border-border py-3.5 lg:flex-row lg:items-center lg:justify-between"
        >
            <nav aria-label="Categorías" class="flex flex-wrap gap-1">
                <button
                    class="category-tab"
                    :aria-pressed="!form.category"
                    @click="selectCategory('')"
                >
                    Todos
                </button>
                <button
                    v-for="category in categories"
                    :key="category.id"
                    class="category-tab"
                    :aria-pressed="form.category === category.slug"
                    @click="selectCategory(category.slug)"
                >
                    {{ category.name }}
                </button>
            </nav>
            <div class="flex items-center justify-between gap-5 lg:justify-end">
                <button
                    class="inline-flex items-center gap-2 text-sm font-medium hover:underline"
                    :aria-expanded="filtersOpen"
                    aria-controls="catalog-filters"
                    @click="filtersOpen = !filtersOpen"
                >
                    <SlidersHorizontal class="size-4" /> Filtros
                    <span
                        v-if="
                            form.brand ||
                            form.min_price ||
                            form.max_price ||
                            form.in_stock
                        "
                        class="size-2 rounded-full bg-[#d7522c]"
                        aria-label="Filtros activos"
                    ></span>
                </button>
                <label class="inline-flex items-center gap-1.5 text-sm">
                    <ArrowDownUp class="size-4" /><span class="sr-only"
                        >Ordenar productos</span
                    >
                    <select
                        v-model="form.sort"
                        class="max-w-40 cursor-pointer bg-background py-1"
                        @change="applyFilters"
                    >
                        <option value="featured">Destacados</option>
                        <option value="newest">Más recientes</option>
                        <option value="price_asc">Precio ascendente</option>
                        <option value="price_desc">Precio descendente</option>
                    </select>
                </label>
            </div>
        </div>

        <form
            v-show="filtersOpen"
            id="catalog-filters"
            class="grid items-end gap-4 border-b border-border bg-muted/40 p-5 sm:grid-cols-2 lg:grid-cols-5"
            @submit.prevent="applyFilters"
        >
            <label class="grid gap-1.5 text-sm font-medium"
                >Marca
                <select
                    v-model="form.brand"
                    class="h-9 rounded-md border bg-background px-2"
                >
                    <option value="">Todas las marcas</option>
                    <option v-for="brand in brands" :key="brand" :value="brand">
                        {{ brand }}
                    </option>
                </select>
            </label>
            <div class="grid gap-1.5">
                <Label for="min-price">Precio mínimo (€)</Label
                ><Input
                    id="min-price"
                    v-model="form.min_price"
                    type="number"
                    step="0.01"
                    min="0"
                    :max="form.max_price || undefined"
                />
            </div>
            <div class="grid gap-1.5">
                <Label for="max-price">Precio máximo (€)</Label
                ><Input
                    id="max-price"
                    v-model="form.max_price"
                    type="number"
                    step="0.01"
                    :min="form.min_price || 0"
                />
            </div>
            <label class="flex h-9 items-center gap-2 text-sm"
                ><input
                    v-model="form.in_stock"
                    type="checkbox"
                    class="size-4 accent-current"
                />
                Solo con stock</label
            >
            <Button type="submit"
                ><Check class="size-4" /> Aplicar filtros</Button
            >
        </form>

        <div
            class="flex min-h-14 flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground"
            aria-live="polite"
        >
            <span
                >{{ products.total }}
                {{ products.total === 1 ? 'producto' : 'productos'
                }}<template v-if="filters.q">
                    para «{{ filters.q }}»</template
                ></span
            >
            <button
                v-if="hasActiveFilters"
                class="flex items-center gap-1 text-foreground hover:underline"
                @click="clearFilters"
            >
                <X class="size-3.5" /> Limpiar filtros
            </button>
        </div>
        <div
            v-if="products.data.length"
            class="grid grid-cols-1 gap-x-6 gap-y-10 min-[480px]:grid-cols-2 lg:grid-cols-3"
        >
            <article
                v-for="product in products.data"
                :key="product.id"
                class="group min-w-0"
            >
                <div class="relative">
                    <Link
                        :href="productsShow(product.slug)"
                        class="block aspect-square overflow-hidden rounded-lg bg-muted"
                    >
                        <img
                            v-if="product.image_src"
                            :src="product.image_src"
                            :alt="product.name"
                            width="512"
                            height="512"
                            class="size-full object-cover transition-transform duration-500 motion-safe:group-hover:scale-[1.025]"
                        />
                        <div
                            v-else
                            class="grid size-full place-items-center text-muted-foreground"
                        >
                            <Package class="size-12" /><span class="sr-only">{{
                                product.name
                            }}</span>
                        </div>
                    </Link>
                    <span
                        v-if="product.stock === 0"
                        class="absolute top-3 left-3 rounded-full bg-background px-3 py-1 text-xs"
                        >Agotado</span
                    >
                    <button
                        v-else
                        :aria-label="'Añadir ' + product.name + ' al carrito'"
                        title="Añadir al carrito"
                        :disabled="pending !== null"
                        class="absolute right-3 bottom-3 grid size-10 place-items-center rounded-full bg-white text-neutral-900 shadow-sm transition hover:bg-neutral-900 hover:text-white focus-visible:ring-2"
                        @click="addToCart(product)"
                    >
                        <Plus class="size-5" />
                    </button>
                </div>
                <div class="mt-4 flex gap-2 text-xs text-muted-foreground">
                    <span>{{ product.category?.name }}</span
                    ><span v-if="product.brand">· {{ product.brand }}</span>
                </div>
                <div class="mt-1 flex items-baseline justify-between gap-3">
                    <h2 class="text-xl font-semibold tracking-tight">
                        <Link
                            :href="productsShow(product.slug)"
                            class="hover:underline"
                            >{{ product.name }}</Link
                        >
                    </h2>
                    <div class="shrink-0 text-right text-base font-semibold">
                        {{ formatPrice(product.price)
                        }}<del
                            v-if="product.compare_at_price"
                            class="block text-xs font-normal text-muted-foreground"
                            >{{ formatPrice(product.compare_at_price) }}</del
                        >
                    </div>
                </div>
            </article>
        </div>
        <div v-else class="flex flex-col items-center gap-3 py-20 text-center">
            <Package class="size-8 text-muted-foreground" />
            <h2 class="text-xl font-semibold">
                {{
                    hasActiveFilters
                        ? 'No hay productos con estos filtros'
                        : 'El catálogo está vacío'
                }}
            </h2>
            <Button
                v-if="hasActiveFilters"
                variant="outline"
                @click="clearFilters"
                >Ver todos los productos</Button
            >
        </div>
        <nav
            v-if="products.last_page > 1"
            aria-label="Páginas de productos"
            class="mt-10 flex flex-wrap justify-center gap-1"
        >
            <template v-for="(link, i) in products.links" :key="i">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    :aria-current="link.active ? 'page' : undefined"
                    :aria-label="
                        i === 0
                            ? 'Página anterior'
                            : i === products.links.length - 1
                              ? 'Página siguiente'
                              : 'Página ' + link.label
                    "
                    class="grid size-9 place-items-center rounded-md text-sm"
                    :class="
                        link.active
                            ? 'bg-primary text-primary-foreground'
                            : 'hover:bg-muted'
                    "
                >
                    <ChevronLeft v-if="i === 0" class="size-4" /><ChevronRight
                        v-else-if="i === products.links.length - 1"
                        class="size-4"
                    /><span v-else>{{ link.label }}</span>
                </Link>
                <span v-else-if="link.label === '...'" class="p-2">…</span>
            </template>
        </nav>
    </div>
</template>
<style scoped>
@reference "../../../css/app.css";
.category-tab {
    @apply rounded-full px-3.5 py-1.5 text-sm font-medium text-muted-foreground transition hover:bg-muted hover:text-foreground;
}
.category-tab[aria-pressed='true'] {
    @apply bg-foreground text-background;
}
</style>
