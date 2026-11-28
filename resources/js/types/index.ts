/**
 * Tipos TypeScript compartidos entre el backend y frontend
 */

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    role: 'superadmin' | 'admin' | 'cajero';
    tenant_id: number | null;
    email_verified_at?: string | null;
}

export interface Tenant {
    id: number;
    name: string;
    email: string;
    phone?: string;
    address?: string;
    logo_url?: string;
    logo_thumbnail_url?: string;
    is_active: boolean;
    max_cashiers: number;
}

export interface Category {
    id: number;
    name: string;
    description?: string;
    tenant_id: number;
    product_count?: number;
}

export interface Customer {
    id: number;
    full_name: string;
    email?: string | null;
    phone?: string | null;
    address?: string | null;
    identification_number?: string | null;
    type?: 'individual' | 'business';
    is_active?: boolean;
    tenant_id?: number;
    created_at?: string;
    updated_at?: string;
}

export interface Supplier {
    id: number;
    name: string;
    email: string;
    phone?: string;
    contact_person?: string;
    address?: string;
    tax_id?: string;
    payment_terms?: string;
    is_active: boolean;
    tenant_id: number;
    created_at?: string;
    updated_at?: string;
}

export interface Product {
    id: number;
    name: string;
    description?: string;
    sku?: string;
    barcode?: string | null;
    price: number;
    cost?: number;
    stock: number;
    min_stock?: number;
    image_path?: string;
    image_thumbnail_path?: string;
    image_url?: string;
    thumbnail_url?: string;
    is_active: boolean;
    category?: Category;
    category_id: number;
    tenant_id: number;
    created_at?: string;
    updated_at?: string;
}

export interface PurchaseItem {
    id: number;
    product_id?: number;
    product: Product;
    quantity: number;
    unit_price: number;
    total: number;
    received_quantity: number;
}

export interface Purchase {
    id: number;
    purchase_order_number: string;
    supplier: Supplier;
    supplier_id: number;
    status: 'draft' | 'pending' | 'received' | 'cancelled';
    status_color?: string;
    order_date: string;
    expected_delivery_date?: string;
    actual_delivery_date?: string;
    subtotal: number;
    tax: number;
    total: number;
    notes?: string;
    reference_number?: string;
    inventario_procesado?: boolean;
    items?: PurchaseItem[];
    tenant_id: number;
    created_at?: string;
    updated_at?: string;
}

export interface SaleItem {
    id: number;
    product_id?: number;
    product: Product;
    quantity: number;
    unit_price: number;
    total: number;
}

export interface Sale {
    id: number;
    invoice_number: string;
    customer: Customer;
    customer_id: number;
    status: 'draft' | 'pending' | 'paid' | 'cancelled';
    status_color?: string;
    document_type?: 'factura' | 'boleta' | null;
    customer_document?: string | null;
    customer_name?: string | null;
    customer_address?: string | null;
    payment_method?: 'efectivo' | 'yape' | 'plin' | 'tarjeta' | null;
    payment_method_label?: string | null;
    change?: number;
    items_count?: number;
    product_images?: { name: string; image_url: string }[];
    metodo_pago?: 'efectivo' | 'yape' | 'plin' | 'tarjeta' | null;
    vuelto?: number;
    document_series?: string | null;
    document_number?: number | null;
    document_label?: string | null;
    electronic_number?: string | null;
    sunat_status?:
        | 'pending'
        | 'accepted'
        | 'generated'
        | 'rejected'
        | 'error'
        | null;
    sunat_status_label?: string | null;
    sunat_status_color?: string | null;
    sunat_code?: string | null;
    sunat_description?: string | null;
    sunat_pdf_url?: string | null;
    sunat_xml_url?: string | null;
    sunat_cdr_url?: string | null;
    sunat_emitted_at?: string | null;
    can_emit?: boolean;
    nubefact_configured?: boolean;
    invoice_date: string;
    due_date?: string;
    payment_date?: string;
    subtotal: number;
    tax: number;
    total: number;
    amount_paid: number;
    notes?: string;
    reference_number?: string;
    items?: SaleItem[];
    tenant_id: number;
    created_at?: string;
    updated_at?: string;
}

export interface PaginatedResponse<T> {
    data: T[];
    current_page: number;
    first_page_url: string;
    from: number | null;
    last_page: number;
    last_page_url: string;
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number | null;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

export interface PaginationMeta {
    current_page: number;
    from: number;
    last_page: number;
    per_page: number;
    to: number;
    total: number;
    path: string;
}

export type { BreadcrumbItem, NavItem } from './navigation';
export type {
    Appearance,
    ResolvedAppearance,
    AppVariant,
    FlashToast,
} from './ui';
export type { TwoFactorConfigContent } from './auth';

export interface PageProps {
    [key: string]: unknown;
    auth: {
        user: User;
        tenant: Tenant | null;
    };
    flash?: {
        success?: string;
        error?: string;
    };
}

export interface ValidationError {
    [key: string]: string[];
}
