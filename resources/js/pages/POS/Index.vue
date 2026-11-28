<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    Loader2,
    Minus,
    Package,
    Plus,
    ScanBarcode,
    Search,
    ShoppingCart,
    Trash2,
    UserRound,
    Wallet,
    X,
    XCircle,
} from '@lucide/vue';
import { toast } from 'vue-sonner';
import ProductThumb from '@/components/ProductThumb.vue';
import { useCart } from '@/composables/useCart';
import type { Product } from '@/types';

interface CategoryOption {
    id: number;
    name: string;
}

interface DocumentoResult {
    tipo: 'dni' | 'ruc';
    numero: string;
    nombre: string;
    direccion?: string | null;
    estado?: string | null;
    condicion?: string | null;
}

interface Props {
    products: Product[];
    categories: CategoryOption[];
    igv_percentage: number;
    boleta_document_required_from: number;
    metodos_pago: Array<'efectivo' | 'yape' | 'plin' | 'tarjeta'>;
    sesion_caja: {
        id: number;
        monto_inicial: number;
        abierta_en: string | null;
    } | null;
}

const props = defineProps<Props>();

const cart = useCart();
const search = ref('');
const scanCode = ref('');
const scanInput = ref<HTMLInputElement | null>(null);
const selectedCategory = ref<number | null>(null);
const cartOpen = ref(false);
const documentType = ref<'none' | 'boleta' | 'factura'>('boleta');
const metodoPago = ref<'efectivo' | 'yape' | 'plin' | 'tarjeta'>('efectivo');
const amountPaid = ref<number | ''>('');
const processing = ref(false);
const errors = ref<Record<string, string>>({});

const customerDocument = ref('');
const customerDocumentInput = ref<HTMLInputElement | null>(null);
const customerName = ref('');
const customerAddress = ref('');
const lookupLoading = ref(false);
const lookupError = ref('');
const lookupResult = ref<DocumentoResult | null>(null);
let lookupTimer: ReturnType<typeof setTimeout> | undefined;
let lastLookedUp = '';

const filteredProducts = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.products.filter((product) => {
        const matchesSearch =
            !query ||
            product.name.toLowerCase().includes(query) ||
            (product.sku ?? '').toLowerCase().includes(query);
        const matchesCategory =
            !selectedCategory.value ||
            product.category_id === selectedCategory.value;

        return matchesSearch && matchesCategory;
    });
});

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const addToCart = (product: Product) => {
    if (cart.quantityOf(product.id) + 1 > product.stock) {
        toast.error(`Sin stock suficiente de ${product.name}`);
        return;
    }

    cart.addItem(product);
};

const onScan = () => {
    const code = scanCode.value.trim();

    if (code === '') {
        return;
    }

    const product = props.products.find(
        (item) => (item.barcode && item.barcode === code) || item.sku === code,
    );

    if (!product) {
        toast.error(`Producto no encontrado: ${code}`);
        search.value = code;
        scanCode.value = '';
        return;
    }

    if (product.stock <= 0) {
        toast.error(`${product.name} está agotado`);
        scanCode.value = '';
        return;
    }

    addToCart(product);
    scanCode.value = '';
    void nextTick(() => scanInput.value?.focus());
};

const decrease = (productId: number, quantity: number) => {
    cart.updateQuantity(productId, quantity - 1);
};

const increase = (productId: number, quantity: number, stock: number) => {
    if (quantity + 1 > stock) {
        toast.error('No hay más unidades disponibles');
        return;
    }

    cart.updateQuantity(productId, quantity + 1);
};

const fillExactAmount = () => {
    amountPaid.value = Number(cart.total.value.toFixed(2));
};

const subtotal = computed(
    () => cart.total.value / (1 + props.igv_percentage / 100),
);
const igv = computed(() => cart.total.value - subtotal.value);
const total = computed(() => cart.total.value);

const sesionAbierta = computed(() => props.sesion_caja !== null);

const vuelto = computed(() =>
    metodoPago.value === 'efectivo'
        ? Math.max(0, Number(amountPaid.value || 0) - total.value)
        : 0,
);

const metodoPagoLabel = (metodo: string): string =>
    ({
        efectivo: 'Efectivo',
        yape: 'Yape',
        plin: 'Plin',
        tarjeta: 'Tarjeta',
    })[metodo] ?? metodo;

const rucInvalido = computed(
    () =>
        documentType.value === 'factura' &&
        lookupResult.value?.tipo === 'ruc' &&
        (lookupResult.value.estado !== 'ACTIVO' ||
            lookupResult.value.condicion !== 'HABIDO'),
);

const csrfToken = (): string =>
    document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
        ?.content ?? '';

const lookupDocumento = async (numero?: string) => {
    const digits = (numero ?? customerDocument.value).replace(/\D/g, '');

    if (![8, 11].includes(digits.length)) {
        return;
    }

    if (digits === lastLookedUp && lookupResult.value) {
        return;
    }

    lookupLoading.value = true;
    lookupError.value = '';

    try {
        const response = await fetch('/documento/consultar', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            credentials: 'same-origin',
            body: JSON.stringify({ numero: digits }),
        });

        const data = await response.json().catch(() => ({}));

        if (customerDocument.value.replace(/\D/g, '') !== digits) {
            return;
        }

        if (!response.ok) {
            lookupError.value =
                data.message ?? 'No se pudo consultar el documento.';
            lookupResult.value = null;
            return;
        }

        lastLookedUp = digits;
        lookupResult.value = data as DocumentoResult;
        customerName.value = data.nombre ?? '';
        customerAddress.value = data.direccion ?? '';
    } catch {
        if (customerDocument.value.replace(/\D/g, '') === digits) {
            lookupError.value =
                'No se pudo consultar el documento. Intenta nuevamente.';
        }
    } finally {
        lookupLoading.value = false;
    }
};

const clearCustomerDocument = () => {
    customerDocument.value = '';
    customerName.value = '';
    customerAddress.value = '';
    lookupResult.value = null;
    lookupError.value = '';
    lastLookedUp = '';
    void nextTick(() => customerDocumentInput.value?.focus());
};

const resetCustomer = () => {
    clearCustomerDocument();
    lastLookedUp = '';
};

watch(documentType, (tipo) => {
    if (tipo === 'none') {
        resetCustomer();
    }
});

watch(customerDocument, (value) => {
    const digits = value.replace(/\D/g, '').slice(0, 11);

    if (digits !== value) {
        customerDocument.value = digits;
        return;
    }

    lookupResult.value = null;
    lookupError.value = '';
    customerName.value = '';
    customerAddress.value = '';
    lastLookedUp = '';

    if (lookupTimer) {
        clearTimeout(lookupTimer);
    }

    if (digits.length === 8 || digits.length === 11) {
        lookupTimer = setTimeout(() => {
            void lookupDocumento(digits);
        }, 450);
    }
});

watch(cartOpen, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
});

const closeCart = () => {
    cartOpen.value = false;
    void nextTick(() => scanInput.value?.focus());
};

const handleGlobalKey = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        closeCart();
    }

    if (event.key === 'F2') {
        event.preventDefault();
        scanInput.value?.focus();
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleGlobalKey);
    void nextTick(() => scanInput.value?.focus());
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleGlobalKey);
    document.body.style.overflow = '';

    if (lookupTimer) {
        clearTimeout(lookupTimer);
    }
});

const checkout = () => {
    if (cart.items.value.length === 0) {
        toast.error('El carrito está vacío');
        return;
    }

    if (!sesionAbierta.value) {
        toast.error('Abre la caja antes de vender');
        return;
    }

    const digits = customerDocument.value.replace(/\D/g, '');

    if (documentType.value === 'factura') {
        if (digits.length !== 11) {
            toast.error('Para factura ingresa RUC de 11 dígitos');
            return;
        }

        if (customerName.value.trim() === '') {
            toast.error('Para factura ingresa la razón social');
            return;
        }

        if (rucInvalido.value) {
            toast.error('El RUC no está activo/habido; no se puede facturar');
            return;
        }
    }

    let amountPaidValue = Number(total.value.toFixed(2));

    if (metodoPago.value === 'efectivo') {
        amountPaidValue =
            amountPaid.value === ''
                ? Number(total.value.toFixed(2))
                : Number(amountPaid.value);

        if (amountPaidValue < total.value) {
            toast.error('El monto recibido es menor al total');
            return;
        }
    }

    processing.value = true;
    errors.value = {};

    router.post(
        '/punto-de-venta/checkout',
        {
            customer_document: digits || null,
            customer_name: customerName.value || null,
            customer_address: customerAddress.value || null,
            document_type: documentType.value,
            metodo_pago: metodoPago.value,
            amount_paid: amountPaidValue,
            items: cart.items.value.map((item) => ({
                product_id: item.product.id,
                quantity: item.quantity,
            })),
        },
        {
            onError: (err) => {
                errors.value = err as Record<string, string>;
                toast.error('No se pudo registrar la venta');
            },
            onSuccess: (page) => {
                cart.clear();
                amountPaid.value = '';
                metodoPago.value = 'efectivo';
                documentType.value = 'boleta';
                resetCustomer();
                cartOpen.value = false;

                const flash = page.props.flash as
                    | { success?: string; error?: string }
                    | undefined;

                if (flash?.error) {
                    toast.error(flash.error);
                } else {
                    toast.success(
                        flash?.success ?? 'Venta registrada exitosamente',
                    );
                }
            },
            onFinish: () => {
                processing.value = false;
            },
        },
    );
};
</script>

<template>
    <div class="flex h-full flex-1 flex-col">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 pb-28">
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Punto de Venta
                </h1>
                <p class="mt-1 text-muted-foreground">
                    Agrega productos al carrito y cobra la venta
                </p>
            </div>

            <div
                v-if="!sesionAbierta"
                class="flex flex-col gap-3 rounded-lg border border-warning/30 bg-warning/10 p-4 text-sm text-warning sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-center gap-2">
                    <Wallet class="h-5 w-5" />
                    <span
                        >La caja está cerrada. Ábrela para registrar
                        ventas.</span
                    >
                </div>
                <Link
                    href="/caja"
                    class="inline-flex items-center justify-center rounded-lg bg-warning px-3 py-1.5 font-medium text-warning-foreground hover:bg-warning/90"
                >
                    Abrir caja
                </Link>
            </div>
            <div
                v-else
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                <Wallet class="h-4 w-4 text-success" />
                Caja abierta · Efectivo inicial
                {{ formatCurrency(props.sesion_caja?.monto_inicial ?? 0) }}
            </div>

            <div class="flex flex-col gap-3 md:flex-row">
                <div class="relative flex-1">
                    <ScanBarcode
                        class="absolute top-1/2 left-3 h-5 w-5 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        ref="scanInput"
                        v-model="scanCode"
                        type="text"
                        inputmode="numeric"
                        placeholder="Escanear código de barras (F2)"
                        class="w-full rounded-lg border border-input bg-card py-2 pr-4 pl-10 text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                        @keydown.enter.prevent="onScan"
                    />
                </div>
                <div class="relative flex-1">
                    <Search
                        class="absolute top-1/2 left-3 h-5 w-5 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Buscar por nombre o SKU..."
                        class="w-full rounded-lg border border-input bg-card py-2 pr-4 pl-10 text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                    />
                </div>
                <select
                    v-model="selectedCategory"
                    class="rounded-lg border border-input bg-card px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                >
                    <option :value="null">Todas las categorías</option>
                    <option
                        v-for="category in categories"
                        :key="category.id"
                        :value="category.id"
                    >
                        {{ category.name }}
                    </option>
                </select>
            </div>

            <div
                v-if="filteredProducts.length === 0"
                class="rounded-xl border border-border bg-muted/50 p-8 text-center text-muted-foreground"
            >
                No hay productos que coincidan con la búsqueda
            </div>

            <div
                v-else
                class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5"
            >
                <button
                    v-for="product in filteredProducts"
                    :key="product.id"
                    type="button"
                    :disabled="product.stock <= 0"
                    @click="addToCart(product)"
                    class="flex flex-col overflow-hidden rounded-xl border border-border bg-card text-left transition hover:border-primary/40 hover:shadow disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <div
                        class="relative flex aspect-[4/5] w-full items-center justify-center overflow-hidden bg-card"
                    >
                        <img
                            v-if="product.thumbnail_url || product.image_url"
                            :src="product.thumbnail_url || product.image_url"
                            :alt="product.name"
                            loading="lazy"
                            class="h-full w-full object-contain p-2"
                        />
                        <Package v-else class="h-8 w-8 text-muted-foreground" />
                        <span
                            v-if="product.stock <= 0"
                            class="absolute top-0 right-0 flex items-center gap-1 bg-danger px-3 py-1 text-sm text-danger-foreground"
                        >
                            <XCircle class="h-4 w-4" />
                            Agotado
                        </span>
                    </div>
                    <div class="flex flex-1 flex-col gap-1 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="truncate text-sm font-medium text-foreground"
                            >
                                {{ product.name }}
                            </span>
                            <span
                                :class="[
                                    'shrink-0 rounded-full px-2 py-0.5 text-xs font-medium',
                                    product.stock <= 0
                                        ? 'bg-danger/10 text-danger'
                                        : product.min_stock &&
                                            product.stock <= product.min_stock
                                          ? 'bg-warning/10 text-warning'
                                          : 'bg-success/10 text-success',
                                ]"
                            >
                                {{ product.stock }}
                            </span>
                        </div>
                        <div class="text-xs text-muted-foreground">
                            {{ product.category?.name || 'Sin categoría' }}
                        </div>
                        <div
                            class="mt-auto pt-2 font-mono text-base font-bold text-foreground"
                        >
                            {{ formatCurrency(Number(product.price)) }}
                        </div>
                    </div>
                </button>
            </div>
        </div>

        <button
            type="button"
            class="fixed right-6 bottom-6 z-30 flex items-center gap-3 rounded-full bg-primary px-5 py-3.5 text-primary-foreground shadow-xl transition hover:bg-primary/90"
            @click="cartOpen = true"
        >
            <ShoppingCart class="h-5 w-5" />
            <span class="font-medium">Carrito</span>
            <span class="rounded-full bg-white/20 px-2 py-0.5 text-sm">
                {{ cart.itemCount.value }}
            </span>
            <span class="font-mono text-sm">{{ formatCurrency(total) }}</span>
        </button>

        <template v-if="cartOpen">
            <div
                class="fixed inset-0 z-40 bg-black/50"
                @click="closeCart"
            ></div>

            <aside
                class="fixed inset-x-0 bottom-0 z-50 flex max-h-[80vh] flex-col overflow-hidden rounded-t-2xl border border-border bg-card shadow-2xl sm:inset-x-auto sm:right-6 sm:bottom-24 sm:max-h-[70vh] sm:w-[430px] sm:rounded-2xl"
            >
                <div
                    class="flex items-center gap-2 border-b border-border px-4 py-3"
                >
                    <ShoppingCart class="h-5 w-5 text-muted-foreground" />
                    <h2 class="font-semibold text-foreground">Carrito</h2>
                    <span
                        class="ml-auto rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
                    >
                        {{ cart.itemCount.value }} items
                    </span>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-muted-foreground hover:bg-muted"
                        aria-label="Cerrar carrito"
                        @click="closeCart"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4">
                    <p
                        v-if="cart.items.value.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        Agrega productos para comenzar
                    </p>

                    <div v-else class="space-y-3">
                        <div
                            v-for="item in cart.items.value"
                            :key="item.product.id"
                            class="flex items-center gap-2"
                        >
                            <ProductThumb
                                :src="
                                    item.product.thumbnail_url ||
                                    item.product.image_url
                                "
                                :alt="item.product.name"
                                size="sm"
                            />
                            <div class="min-w-0 flex-1">
                                <div
                                    class="truncate text-sm font-medium text-foreground"
                                >
                                    {{ item.product.name }}
                                </div>
                                <div
                                    class="font-mono text-xs text-muted-foreground"
                                >
                                    {{
                                        formatCurrency(
                                            Number(item.product.price),
                                        )
                                    }}
                                </div>
                            </div>

                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    class="rounded p-1 text-muted-foreground hover:bg-muted"
                                    @click="
                                        decrease(item.product.id, item.quantity)
                                    "
                                >
                                    <Minus class="h-4 w-4" />
                                </button>
                                <span class="w-6 text-center text-sm">
                                    {{ item.quantity }}
                                </span>
                                <button
                                    type="button"
                                    class="rounded p-1 text-muted-foreground hover:bg-muted"
                                    @click="
                                        increase(
                                            item.product.id,
                                            item.quantity,
                                            item.product.stock,
                                        )
                                    "
                                >
                                    <Plus class="h-4 w-4" />
                                </button>
                            </div>

                            <div
                                class="w-20 text-right font-mono text-sm font-medium text-foreground"
                            >
                                {{
                                    formatCurrency(
                                        item.quantity *
                                            Number(item.product.price),
                                    )
                                }}
                            </div>

                            <button
                                type="button"
                                class="rounded p-1 text-danger hover:bg-danger/10"
                                @click="cart.removeItem(item.product.id)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Comprobante
                        </label>
                        <select
                            v-model="documentType"
                            class="mt-1 block w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                        >
                            <option value="boleta">Boleta electrónica</option>
                            <option value="factura">Factura electrónica</option>
                            <option value="none">Sin comprobante</option>
                        </select>
                        <p
                            v-if="documentType === 'factura'"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            Para factura se requiere RUC; la razón social se
                            completa automáticamente.
                        </p>
                        <p
                            v-if="errors.document_type"
                            class="mt-1 text-xs text-danger"
                        >
                            {{ errors.document_type }}
                        </p>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Método de pago
                        </label>
                        <select
                            v-model="metodoPago"
                            class="mt-1 block w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                        >
                            <option
                                v-for="metodo in props.metodos_pago"
                                :key="metodo"
                                :value="metodo"
                            >
                                {{ metodoPagoLabel(metodo) }}
                            </option>
                        </select>
                    </div>

                    <div
                        v-if="documentType !== 'none'"
                        class="space-y-3 rounded-xl border border-border p-3"
                    >
                        <div class="flex items-center gap-2">
                            <UserRound class="h-4 w-4 text-muted-foreground" />
                            <span class="text-sm font-medium text-foreground">
                                Cliente
                            </span>
                            <span class="ml-auto text-xs text-muted-foreground">
                                {{
                                    documentType === 'factura'
                                        ? 'Obligatorio'
                                        : 'Opcional'
                                }}
                            </span>
                        </div>

                        <div class="relative">
                            <input
                                ref="customerDocumentInput"
                                v-model="customerDocument"
                                type="text"
                                inputmode="numeric"
                                placeholder="DNI (8) o RUC (11)"
                                class="block w-full rounded-lg border border-input px-3 py-2 pr-10 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                            />
                            <button
                                v-if="customerDocument"
                                type="button"
                                class="absolute top-1/2 right-2 -translate-y-1/2 rounded p-1 text-muted-foreground hover:bg-muted"
                                aria-label="Limpiar documento"
                                @click="clearCustomerDocument"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <div
                            v-if="lookupLoading"
                            class="flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            <Loader2 class="h-4 w-4 animate-spin" />
                            Consultando DNI/RUC...
                        </div>

                        <p v-else-if="lookupError" class="text-xs text-danger">
                            {{ lookupError }}
                            <button
                                type="button"
                                class="underline"
                                @click="lookupDocumento()"
                            >
                                Reintentar
                            </button>
                        </p>

                        <div
                            v-else-if="lookupResult"
                            class="rounded-lg bg-success/10 p-3 text-xs text-success"
                        >
                            <div class="flex items-start gap-2">
                                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" />
                                <div class="min-w-0">
                                    <p class="text-sm font-medium">
                                        {{ lookupResult.nombre }}
                                    </p>
                                    <p>
                                        {{ lookupResult.tipo.toUpperCase() }}
                                        {{ lookupResult.numero }}
                                    </p>
                                    <p v-if="lookupResult.direccion">
                                        {{ lookupResult.direccion }}
                                    </p>
                                    <p v-if="lookupResult.tipo === 'ruc'">
                                        Estado: {{ lookupResult.estado }} ·
                                        Condición: {{ lookupResult.condicion }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="
                                !lookupResult &&
                                (documentType === 'factura' ||
                                    customerDocument.length > 0 ||
                                    lookupError)
                            "
                        >
                            <label
                                class="block text-sm font-medium text-foreground/80"
                            >
                                Nombre / Razón social
                            </label>
                            <input
                                v-model="customerName"
                                type="text"
                                :placeholder="
                                    documentType === 'factura'
                                        ? 'Razón social'
                                        : 'Opcional'
                                "
                                class="mt-1 block w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                            />
                        </div>

                        <p
                            v-if="rucInvalido"
                            class="flex items-center gap-1 text-xs text-danger"
                        >
                            <AlertTriangle class="h-3.5 w-3.5" />
                            El RUC no está ACTIVO/HABIDO. No se puede facturar.
                        </p>

                        <p
                            v-if="errors.customer_document"
                            class="text-xs text-danger"
                        >
                            {{ errors.customer_document }}
                        </p>
                        <p
                            v-if="errors.customer_name"
                            class="text-xs text-danger"
                        >
                            {{ errors.customer_name }}
                        </p>

                        <p class="text-xs text-muted-foreground">
                            {{
                                documentType === 'factura'
                                    ? 'La razón social se completa automáticamente al consultar el RUC.'
                                    : 'Sin documento se usa Consumidor final.'
                            }}
                        </p>
                    </div>

                    <div class="space-y-1 border-t border-border pt-3 text-sm">
                        <div
                            class="flex items-center justify-between text-muted-foreground"
                        >
                            <span>Subtotal</span>
                            <span class="font-mono">{{
                                formatCurrency(subtotal)
                            }}</span>
                        </div>
                        <div
                            class="flex items-center justify-between text-muted-foreground"
                        >
                            <span
                                >IGV incluido ({{
                                    props.igv_percentage
                                }}%)</span
                            >
                            <span class="font-mono">{{
                                formatCurrency(igv)
                            }}</span>
                        </div>
                        <div
                            class="flex items-center justify-between text-3xl font-bold text-foreground"
                        >
                            <span>Total</span>
                            <span class="font-mono">{{
                                formatCurrency(total)
                            }}</span>
                        </div>
                    </div>

                    <div v-if="metodoPago === 'efectivo'">
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Monto recibido
                        </label>
                        <div class="mt-1 flex gap-2">
                            <input
                                v-model.number="amountPaid"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                                class="block w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                            />
                            <button
                                type="button"
                                class="shrink-0 rounded-lg border border-input px-3 text-sm text-foreground/80 hover:bg-muted/50"
                                @click="fillExactAmount"
                            >
                                Exacto
                            </button>
                        </div>
                        <div
                            class="mt-2 flex items-center justify-between text-sm"
                        >
                            <span class="text-muted-foreground">Vuelto</span>
                            <span
                                class="font-mono font-semibold text-foreground"
                            >
                                {{ formatCurrency(vuelto) }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-else
                        class="rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground"
                    >
                        Pago exacto con
                        <strong>{{ metodoPagoLabel(metodoPago) }}</strong>:
                        {{ formatCurrency(total) }}
                    </div>

                    <p v-if="!sesionAbierta" class="text-xs text-danger">
                        Abre la caja para poder cobrar.
                    </p>
                    <p v-if="errors.caja" class="text-xs text-danger">
                        {{ errors.caja }}
                    </p>
                </div>

                <div class="border-t border-border p-4">
                    <button
                        type="button"
                        :disabled="
                            processing ||
                            cart.items.value.length === 0 ||
                            !sesionAbierta
                        "
                        class="min-h-12 w-full rounded-lg bg-success px-4 py-3 text-base font-semibold text-success-foreground transition hover:bg-success/90 disabled:opacity-50"
                        @click="checkout"
                    >
                        Cobrar {{ formatCurrency(total) }}
                    </button>
                </div>
            </aside>
        </template>
    </div>
</template>
