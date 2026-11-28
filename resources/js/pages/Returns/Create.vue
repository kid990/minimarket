<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { toast } from 'vue-sonner';

interface ReturnableItem {
    product_id: number;
    product_name: string;
    quantity: number;
    returned_quantity: number;
    available_quantity: number;
    unit_price: number;
}

interface ReturnableSale {
    id: number;
    invoice_number: string;
    invoice_date: string;
    customer: string;
    payment_method: string | null;
    payment_method_label: string | null;
    total: number;
    items: ReturnableItem[];
}

interface Props {
    sales: ReturnableSale[];
}

const props = defineProps<Props>();

const form = reactive({
    sale_id: '' as number | '',
    return_date: new Date().toISOString().split('T')[0],
    reason: '',
    metodo_reembolso: 'efectivo',
    reingresa_stock: true,
    notes: '',
});

const quantities = reactive<Record<string, number>>({});
const errors = reactive<Record<string, string>>({});
const saleQuery = ref('');
const processing = ref(false);

const filteredSales = computed(() => {
    const query = saleQuery.value.trim().toLowerCase();

    if (!query) {
        return props.sales;
    }

    return props.sales.filter(
        (sale) =>
            sale.invoice_number.toLowerCase().includes(query) ||
            sale.customer.toLowerCase().includes(query),
    );
});

const selectedSale = computed(() =>
    props.sales.find((sale) => sale.id === Number(form.sale_id)),
);

const selectSale = () => {
    Object.keys(quantities).forEach((key) => delete quantities[key]);
    selectedSale.value?.items.forEach((item) => {
        quantities[item.product_id] = 0;
    });

    if (selectedSale.value?.payment_method) {
        form.metodo_reembolso = selectedSale.value.payment_method;
    } else {
        form.metodo_reembolso = 'efectivo';
    }
};

const devolverTodo = () => {
    selectedSale.value?.items.forEach((item) => {
        quantities[item.product_id] = item.available_quantity;
    });
};

const limpiar = () => {
    selectedSale.value?.items.forEach((item) => {
        quantities[item.product_id] = 0;
    });
};

const lineTotal = (item: ReturnableItem) =>
    (quantities[item.product_id] || 0) * item.unit_price;

const total = computed(() =>
    (selectedSale.value?.items ?? []).reduce(
        (sum, item) => sum + lineTotal(item),
        0,
    ),
);

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const handleSubmit = () => {
    Object.keys(errors).forEach((key) => delete errors[key]);

    const items = (selectedSale.value?.items ?? [])
        .filter((item) => (quantities[item.product_id] || 0) > 0)
        .map((item) => ({
            product_id: item.product_id,
            quantity: quantities[item.product_id],
        }));

    if (items.length === 0) {
        toast.error('Selecciona al menos un producto a devolver.');
        return;
    }

    processing.value = true;

    router.post(
        '/devoluciones',
        {
            sale_id: form.sale_id,
            return_date: form.return_date,
            reason: form.reason,
            metodo_reembolso: form.metodo_reembolso,
            reingresa_stock: form.reingresa_stock,
            notes: form.notes,
            items,
        },
        {
            onError: (err) => {
                if (typeof err === 'object') {
                    Object.assign(errors, err);
                }
                toast.error('Error al registrar la devolución');
            },
            onSuccess: () => {
                toast.success('Devolución registrada exitosamente');
            },
            onFinish: () => {
                processing.value = false;
            },
        },
    );
};

const getFieldError = (field: string) => errors[field] ?? null;
</script>

<template>
    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <!-- Header -->
        <div class="flex items-center gap-4">
            <Link
                href="/devoluciones"
                class="inline-flex items-center justify-center rounded-lg p-2 text-muted-foreground transition-colors hover:bg-muted"
            >
                <ArrowLeft class="h-5 w-5" />
            </Link>
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Nueva Devolución
                </h1>
                <p class="mt-1 text-muted-foreground">
                    Selecciona la venta y los productos a devolver
                </p>
            </div>
        </div>

        <div class="rounded-xl border border-border bg-card p-6">
            <form @submit.prevent="handleSubmit" class="space-y-6">
                <!-- Venta -->
                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Venta *
                        </label>
                        <input
                            v-model="saleQuery"
                            type="text"
                            placeholder="Buscar por comprobante o cliente..."
                            class="mt-1 block w-full rounded-lg border border-input px-4 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                        />
                        <select
                            v-model="form.sale_id"
                            @change="selectSale"
                            :class="[
                                'mt-2 block w-full rounded-lg border px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                getFieldError('sale_id')
                                    ? 'border-danger/30'
                                    : 'border-input',
                            ]"
                        >
                            <option value="">Selecciona una venta</option>
                            <option
                                v-for="sale in filteredSales"
                                :key="sale.id"
                                :value="sale.id"
                            >
                                {{ sale.invoice_number }} · {{ sale.customer }}
                            </option>
                        </select>
                        <p
                            v-if="getFieldError('sale_id')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('sale_id') }}
                        </p>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Fecha de devolución *
                        </label>
                        <input
                            v-model="form.return_date"
                            type="date"
                            :class="[
                                'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                getFieldError('return_date')
                                    ? 'border-danger/30'
                                    : 'border-input',
                            ]"
                        />
                        <p
                            v-if="getFieldError('return_date')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('return_date') }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="selectedSale"
                    class="grid gap-4 rounded-xl border border-border bg-muted/30 p-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div>
                        <p class="text-xs text-muted-foreground">Comprobante</p>
                        <p class="mt-1 text-sm font-medium text-foreground">
                            {{ selectedSale.invoice_number }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Fecha</p>
                        <p class="mt-1 text-sm font-medium text-foreground">
                            {{ selectedSale.invoice_date }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Cliente</p>
                        <p class="mt-1 text-sm font-medium text-foreground">
                            {{ selectedSale.customer }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            Pago original
                        </p>
                        <p class="mt-1 text-sm font-medium text-foreground">
                            {{ selectedSale.payment_method_label || '—' }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ formatCurrency(selectedSale.total) }}
                        </p>
                    </div>
                </div>

                <!-- Motivo -->
                <div>
                    <label class="block text-sm font-medium text-foreground/80">
                        Motivo
                    </label>
                    <select
                        v-model="form.reason"
                        class="mt-1 block w-full rounded-lg border border-input px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                    >
                        <option value="">Selecciona un motivo</option>
                        <option value="Producto defectuoso">
                            Producto defectuoso
                        </option>
                        <option value="Producto equivocado">
                            Producto equivocado
                        </option>
                        <option value="Cliente insatisfecho">
                            Cliente insatisfecho
                        </option>
                        <option value="Otro">Otro</option>
                    </select>
                    <p
                        v-if="getFieldError('reason')"
                        class="mt-1 text-sm text-danger"
                    >
                        {{ getFieldError('reason') }}
                    </p>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Método de reembolso
                        </label>
                        <select
                            v-model="form.metodo_reembolso"
                            class="mt-1 block w-full rounded-lg border border-input px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                        >
                            <option value="efectivo">Efectivo</option>
                            <option value="yape">Yape</option>
                            <option value="plin">Plin</option>
                            <option value="tarjeta">Tarjeta</option>
                        </select>
                        <p
                            v-if="getFieldError('metodo_reembolso')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('metodo_reembolso') }}
                        </p>
                    </div>

                    <label
                        class="flex items-center gap-2 self-end rounded-lg border border-input px-4 py-2 text-sm text-foreground/80"
                    >
                        <input
                            v-model="form.reingresa_stock"
                            type="checkbox"
                            class="rounded border-input"
                        />
                        Reingresa el producto al stock
                    </label>
                </div>

                <!-- Items -->
                <div v-if="selectedSale" class="space-y-3">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h2 class="text-sm font-medium text-foreground/80">
                            Productos de la factura
                            {{ selectedSale.invoice_number }}
                        </h2>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                @click="devolverTodo"
                                class="rounded-lg border border-input px-3 py-1.5 text-sm text-foreground/80 hover:bg-muted/50"
                            >
                                Devolver todo
                            </button>
                            <button
                                type="button"
                                @click="limpiar"
                                class="rounded-lg border border-input px-3 py-1.5 text-sm text-foreground/80 hover:bg-muted/50"
                            >
                                Limpiar
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="selectedSale.items.length === 0"
                        class="rounded-xl border border-border bg-muted/50 p-4 text-sm text-muted-foreground"
                    >
                        Esta venta no tiene productos disponibles para devolver.
                    </div>

                    <div
                        v-for="item in selectedSale.items"
                        :key="item.product_id"
                        class="grid gap-3 rounded-xl border border-border p-3 md:grid-cols-[1fr_120px_140px_140px] md:items-center"
                    >
                        <div>
                            <div class="text-sm font-medium text-foreground">
                                {{ item.product_name }}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                Vendidos: {{ item.quantity }} · Devueltos:
                                {{ item.returned_quantity }} · Disponibles:
                                {{ item.available_quantity }}
                            </div>
                        </div>

                        <input
                            v-model.number="quantities[item.product_id]"
                            type="number"
                            min="0"
                            :max="item.available_quantity"
                            class="block w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                        />

                        <div
                            class="text-sm text-muted-foreground md:text-right"
                        >
                            {{ formatCurrency(item.unit_price) }} c/u
                        </div>

                        <div
                            class="text-sm font-medium text-foreground md:text-right"
                        >
                            {{ formatCurrency(lineTotal(item)) }}
                        </div>
                    </div>

                    <p
                        v-if="getFieldError('items')"
                        class="text-sm text-danger"
                    >
                        {{ getFieldError('items') }}
                    </p>
                    <p
                        v-for="(message, key) in errors"
                        :key="key"
                        v-show="key.startsWith('items.')"
                        class="text-sm text-danger"
                    >
                        {{ message }}
                    </p>

                    <div class="flex justify-end border-t border-border pt-4">
                        <div class="text-right">
                            <div class="text-sm text-muted-foreground">
                                Total a devolver
                            </div>
                            <div class="text-xl font-semibold text-foreground">
                                {{ formatCurrency(total) }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notas -->
                <div>
                    <label class="block text-sm font-medium text-foreground/80">
                        Notas
                    </label>
                    <textarea
                        v-model="form.notes"
                        rows="3"
                        placeholder="Detalles adicionales de la devolución..."
                        class="mt-1 block w-full rounded-lg border border-input px-4 py-2 text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                    ></textarea>
                </div>

                <!-- Buttons -->
                <div class="flex gap-3 pt-2">
                    <button
                        type="submit"
                        :disabled="processing"
                        class="flex-1 rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground transition-colors hover:bg-primary/90 disabled:opacity-50"
                    >
                        {{
                            processing
                                ? 'Registrando...'
                                : 'Registrar Devolución'
                        }}
                    </button>
                    <Link
                        href="/devoluciones"
                        class="flex-1 rounded-lg border border-input bg-card px-4 py-2 text-center font-medium text-foreground/80 transition-colors hover:bg-muted/50"
                    >
                        Cancelar
                    </Link>
                </div>
            </form>
        </div>
    </div>
</template>
