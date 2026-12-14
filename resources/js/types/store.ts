export type Category = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    products_count?: number;
};

export type Product = {
    id: number;
    category_id: number;
    name: string;
    slug: string;
    sku: string;
    brand: string | null;
    description: string;
    price: string | number;
    compare_at_price: string | number | null;
    stock: number;
    image_url: string | null;
    image_src: string | null;
    is_active: boolean;
    is_featured: boolean;
    category?: Category;
    created_at?: string;
};

export type CartItem = {
    id: number;
    product_id: number;
    quantity: number;
    unit_price: number;
    subtotal: number;
    product: Product;
};

export type Cart = {
    id: number;
    total: number;
    total_items: number;
    items: CartItem[];
};

export type OrderItem = {
    id: number;
    order_id: number;
    product_id: number | null;
    product_name: string;
    product_sku: string | null;
    unit_price: string | number;
    quantity: number;
    subtotal: string | number;
    product?: Product | null;
};

export type Order = {
    id: number;
    order_number: string;
    user_id: number;
    total: string | number;
    shipping_status:
        | 'pending'
        | 'processing'
        | 'shipped'
        | 'delivered'
        | 'cancelled';
    shipping_name: string;
    shipping_email: string;
    shipping_phone: string | null;
    shipping_address: string;
    shipping_city: string;
    shipping_postal_code: string;
    notes: string | null;
    placed_at: string | null;
    shipped_at: string | null;
    delivered_at: string | null;
    created_at: string;
    items?: OrderItem[];
};

export type PaginatedData<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
};
