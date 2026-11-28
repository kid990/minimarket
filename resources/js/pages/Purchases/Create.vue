<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, ScanBarcode, Trash2 } from '@lucide/vue';
import { toast } from 'vue-sonner';
import type { Supplier, Product } from '@/types';

interface Props {
    suppliers: Supplier[];
    products: Product[];
}

interface PurchaseItemRow {
    product_id: number | '';
    quantity: number;
    unit_price: number;
    received_quantity: number;
}

const props = defineProps<Props>();

const form = reactive({
    supplier_id: '',
    purchase_order_number: '',
    status: 'draft',
    order_date: new Date().toISOString().split('T')[0],
    expected_delivery_date: '',
    notes: '',
    reference_number: '',
});

const items = ref<PurchaseItemRow[]>([]);
const scanCode = ref('');
const selectedProductId = ref<number | ''>('');
const scanError = ref('');
const errors = reactive<Record<string, string>>({});

const productById = computed(() => {
    const map = new Map<number, Product>();
    props.products.forEach((product) => map.set(product.id, product));
    return map;
});

const totalItems = computed(() =>
    items.value.reduce(
        (sum, item) =>
            sum + Number(item.quantity || 0) * Number(item.unit_price || 0),
        0,
    ),
);

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const productName = (id: number | '') =>
    id ? (productById.value.get(Number(id))?.name ?? '—') : '—';

const productSku = (id: number | '') =>
    id ? (productById.value.get(Number(id))?.sku ?? '—') : '—';

const addItem = (productId: number) => {
    const product = productById.value.get(productId);

    if (!product) {
        return;
    }

    const existing = items.value.find((item) => item.product_id === productId);

    if (existing) {
        existing.quantity += 1;
        existing.received_quantity += 1;
        return;
    }

    items.value.push({
        product_id: productId,
        quantity: 1,
        unit_price: Number(product.cost ?? product.price),
        received_quantity: 1,
    });
};

const addSelectedProduct = () => {
    if (!selectedProductId.value) {
        return;
    }

    addItem(Number(selectedProductId.value));
    selectedProductId.value = '';
};

const addByCode = () => {
    const code = scanCode.value.trim();

    if (code === '') {
        return;
    }

    const product = props.products.find(
        (item) => (item.barcode && item.barcode === code) || item.sku === code,
    );

    if (!product) {
        scanError.value = `Producto no encontrado: ${code}`;
        return;
    }

    addItem(product.id);
    scanCode.value = '';
    scanError.value = '';
};

const removeItem = (index: number) => {
    items.value.splice(index, 1);
};

const handleSubmit = () => {
    Object.keys(errors).forEach((key) => {
        delete errors[key];
    });

    if (items.value.length === 0) {
        toast.error('Agrega al menos un producto a la compra.');
        return;
    }

    const payload = {
        ...form,
        items: items.value.map((item) => ({
            product_id: Number(item.product_id),
            quantity: Number(item.quantity),
            unit_price: Number(item.unit_price),
            received_quantity:
                form.status === 'received'
                    ? Number(item.received_quantity || item.quantity)
                    : 0,
        })),
    };

    router.post('/compras', payload, {
        onError: (err) => {
            if (typeof err === 'object') {
                Object.assign(errors, err);
            }
            toast.error('Error al crear la orden de compra');
        },
        onSuccess: () => {
            toast.success('Orden de compra creada exitosamente');
        },
    });
};

const getFieldError = (field: string) => {
    return errors[field] ? errors[field][0] : null;
};
</script>

<template>
    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <!-- Header -->
        <div class="flex items-center gap-4">
            <Link
                href="/compras"
                class="inline-flex items-center justify-center rounded-lg p-2 text-muted-foreground transition-colors hover:bg-muted"
            >
                <ArrowLeft class="h-5 w-5" />
            </Link>
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Nueva Orden de Compra
                </h1>
                <p class="mt-1 text-muted-foreground">
                    Crea una nueva orden de compra para tu proveedor
                </p>
            </div>
        </div>

        <!-- Form -->
        <div class="rounded-xl border border-border bg-card p-6">
            <form @submit.prevent="handleSubmit" class="space-y-6">
                <!-- Proveedor -->
                <div>
                    <label class="block text-sm font-medium text-foreground/80">
                        Proveedor *
                    </label>
                    <select
                        v-model="form.supplier_id"
                        :class="[
                            'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                            getFieldError('supplier_id')
                                ? 'border-danger/30'
                                : 'border-input',
                        ]"
                    >
                        <option value="">Selecciona un proveedor</option>
                        <option
                            v-for="supplier in suppliers"
                            :key="supplier.id"
                            :value="supplier.id"
                        >
                            {{ supplier.name }}
                        </option>
                    </select>
                    <p
                        v-if="getFieldError('supplier_id')"
                        class="mt-1 text-sm text-danger"
                    >
                        {{ getFieldError('supplier_id') }}
                    </p>
                </div>

                <!-- Número de Orden -->
                <div>
                    <label class="block text-sm font-medium text-foreground/80">
                        Número de Orden *
                    </label>
                    <input
                        v-model="form.purchase_order_number"
                        type="text"
                        placeholder="ej. PO-2024-001"
                        :class="[
                            'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                            getFieldError('purchase_order_number')
                                ? 'border-danger/30'
                                : 'border-input',
                        ]"
                    />
                    <p
                        v-if="getFieldError('purchase_order_number')"
                        class="mt-1 text-sm text-danger"
                    >
                        {{ getFieldError('purchase_order_number') }}
                    </p>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <!-- Estado -->
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Estado *
                        </label>
                        <select
                            v-model="form.status"
                            :class="[
                                'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                getFieldError('status')
                                    ? 'border-danger/30'
                                    : 'border-input',
                            ]"
                        >
                            <option value="draft">Borrador</option>
                            <option value="pending">Pendiente</option>
                            <option value="received">Recibida</option>
                            <option value="cancelled">Cancelada</option>
                        </select>
                        <p
                            v-if="getFieldError('status')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('status') }}
                        </p>
                    </div>

                    <!-- Fecha de Orden -->
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Fecha de Orden *
                        </label>
                        <input
                            v-model="form.order_date"
                            type="date"
                            :class="[
                                'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                getFieldError('order_date')
                                    ? 'border-danger/30'
                                    : 'border-input',
                            ]"
                        />
                        <p
                            v-if="getFieldError('order_date')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('order_date') }}
                        </p>
                    </div>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <!-- Fecha de Entrega Esperada -->
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Fecha de Entrega Esperada
                        </label>
                        <input
                            v-model="form.expected_delivery_date"
                            type="date"
                            :class="[
                                'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                getFieldError('expected_delivery_date')
                                    ? 'border-danger/30'
                                    : 'border-input',
                            ]"
                        />
                        <p
                            v-if="getFieldError('expected_delivery_date')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('expected_delivery_date') }}
                        </p>
                    </div>

                    <!-- Número de Referencia -->
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Número de Referencia
                        </label>
                        <input
                            v-model="form.reference_number"
                            type="text"
                            placeholder="ej. INV-2024-001"
                            :class="[
                                'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                getFieldError('reference_number')
                                    ? 'border-danger/30'
                                    : 'border-input',
                            ]"
                        />
                        <p
                            v-if="getFieldError('reference_number')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('reference_number') }}
                        </p>
                    </div>
                </div>

                <!-- Productos -->
                <div class="space-y-3 rounded-xl border border-border p-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-foreground">
                            Productos
                        </h2>
                        <span class="text-sm text-muted-foreground">
                            Total: {{ formatCurrency(totalItems) }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row">
                        <div class="relative flex-1">
                            <ScanBarcode
                                class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <input
                                v-model="scanCode"
                                type="text"
                                placeholder="Escanear código de barras"
                                class="w-full rounded-lg border border-input px-3 py-2 pl-9 text-sm text-foreground"
                                @keydown.enter.prevent="addByCode"
                            />
                        </div>
                        <div class="flex flex-1 gap-2">
                            <select
                                v-model="selectedProductId"
                                class="w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground"
                            >
                                <option value="">Selecciona un producto</option>
                                <option
                                    v-for="product in products"
                                    :key="product.id"
                                    :value="product.id"
                                >
                                    {{ product.name }} ({{ product.sku }})
                                </option>
                            </select>
                            <button
                                type="button"
                                class="shrink-0 rounded-lg border border-input px-3 text-sm text-foreground/80 hover:bg-muted/50"
                                @click="addSelectedProduct"
                            >
                                Agregar
                            </button>
                        </div>
                    </div>
                    <p v-if="scanError" class="text-xs text-danger">
                        {{ scanError }}
                    </p>

                    <p
                        v-if="items.length === 0"
                        class="py-4 text-center text-sm text-muted-foreground"
                    >
                        Escanea o selecciona al menos un producto.
                    </p>

                    <div v-else class="space-y-2">
                        <div
                            v-for="(item, index) in items"
                            :key="index"
                            class="grid gap-2 rounded-lg border border-border p-2 md:grid-cols-[1fr_90px_120px_110px_40px] md:items-center"
                        >
                            <div>
                                <div
                                    class="text-sm font-medium text-foreground"
                                >
                                    {{ productName(item.product_id) }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ productSku(item.product_id) }}
                                </div>
                            </div>
                            <input
                                v-model.number="item.quantity"
                                type="number"
                                min="1"
                                placeholder="Cantidad"
                                class="rounded-lg border border-input px-2 py-1.5 text-sm text-foreground"
                            />
                            <input
                                v-model.number="item.unit_price"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="Costo"
                                class="rounded-lg border border-input px-2 py-1.5 text-sm text-foreground"
                            />
                            <input
                                v-model.number="item.received_quantity"
                                type="number"
                                min="0"
                                placeholder="Recibido"
                                class="rounded-lg border border-input px-2 py-1.5 text-sm text-foreground"
                            />
                            <button
                                type="button"
                                class="inline-flex items-center justify-center rounded p-1.5 text-danger hover:bg-danger/10"
                                @click="removeItem(index)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                    <p v-if="errors.items" class="text-sm text-danger">
                        {{ getFieldError('items') }}
                    </p>
                </div>

                <!-- Notas -->
                <div>
                    <label class="block text-sm font-medium text-foreground/80">
                        Notas
                    </label>
                    <textarea
                        v-model="form.notes"
                        rows="4"
                        placeholder="Notas adicionales sobre esta orden de compra..."
                        :class="[
                            'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                            getFieldError('notes')
                                ? 'border-danger/30'
                                : 'border-input',
                        ]"
                    ></textarea>
                    <p
                        v-if="getFieldError('notes')"
                        class="mt-1 text-sm text-danger"
                    >
                        {{ getFieldError('notes') }}
                    </p>
                </div>

                <!-- Buttons -->
                <div class="flex gap-3 pt-6">
                    <button
                        type="submit"
                        class="flex-1 rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        Crear Orden de Compra
                    </button>
                    <Link
                        href="/compras"
                        class="flex-1 rounded-lg border border-input bg-card px-4 py-2 text-center font-medium text-foreground/80 transition-colors hover:bg-muted/50"
                    >
                        Cancelar
                    </Link>
                </div>
            </form>
        </div>
    </div>
</template>
