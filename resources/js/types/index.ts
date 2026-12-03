export interface AuthUser {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: 'customer' | 'staff' | 'admin';
    is_staff_or_admin: boolean;
    loyalty_points: number;
}

export interface NavCategory {
    id: number;
    name: string;
    slug: string;
    icon: string;
    products_count?: number;
    description?: string | null;
}

export interface BrandItem {
    id: number;
    name: string;
    slug: string;
    country?: string | null;
    warranty_support_info?: string | null;
    is_official?: boolean;
    products_count?: number;
}

export interface ProductHighlight {
    key: string;
    value: string;
}

export interface ProductCardItem {
    id: number;
    name: string;
    slug: string;
    short_description: string;
    category: { id: number; name: string; slug: string };
    brand: { id: number; name: string; slug: string; is_official: boolean };
    image_url: string;
    default_variant_id: number | null;
    default_variant_name: string | null;
    price: number;
    original_price: number | null;
    discount_percent: number;
    is_flash_sale: boolean;
    is_featured: boolean;
    warranty_months: number;
    rating_avg: number;
    review_count: number;
    sold_count: number;
    total_stock: number;
    highlights: ProductHighlight[];
}

export interface CartItemData {
    id: number;
    product_variant_id: number;
    product_id: number;
    product_name: string;
    product_slug: string;
    brand_name: string;
    category_name: string;
    variant_name: string;
    sku: string;
    image_url: string;
    unit_price: number;
    original_price: number;
    compare_at_price: number | null;
    is_flash_sale: boolean;
    quantity: number;
    line_total: number;
    available_stock: number;
    is_selected: boolean;
    weight_grams: number;
    warranty_months: number;
}

export interface CartPayload {
    id: number;
    items: CartItemData[];
    total_count: number;
    selected_count: number;
    subtotal: number;
    selected_subtotal: number;
    discount_amount: number;
    estimated_total: number;
    selected_weight_grams: number;
    voucher: {
        id: number;
        code: string;
        name: string;
        discount_type: string;
        discount_value: number;
        min_purchase_amount: number;
    } | null;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

export interface SharedPageProps {
    appName: string;
    auth: {
        user: AuthUser | null;
    };
    cartSummary: {
        count: number;
        subtotal: number;
    };
    wishlistIds: number[];
    compareIds: number[];
    navCategories: NavCategory[];
    flash: {
        success: string | null;
        error: string | null;
        info: string | null;
    };
    [key: string]: unknown;
}
