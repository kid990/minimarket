<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Plus, Trash2 } from '@lucide/vue';
import { toast } from 'vue-sonner';
import type { Product, Sale } from '@/types';

interface Props {
    sale: Sale;
    products: Product[];
    igv_percentage: number;
    boleta_document_required_from: number;
}

interface SaleItemRow {
    product_id: number | '';
    quantity: number;
}

const props = defineProps<Props>();

const form = reactive({
    customer_document: props.sale.customer_document || '',
    customer_name: props.sale.customer_name || '',
    customer_address: props.sale.customer_address || '',
    invoice_number: props.sale.invoice_number,
    status: props.sale.status,
    metodo_pago: props.sale.metodo_pago || 'efectivo',
    document_type: props.sale.document_type ?? null,
    invoice_date: props.sale.invoice_date,
    due_date: props.sale.due_date || '',
    amount_paid: props.sale.amount_paid ?? '',
    notes: props.sale.notes || '',
    reference_number: props.sale.reference_number || '',
});

const items = ref<SaleItemRow[]>(
    props.sale.items?.length
        ? props.sale.items.map((item) => ({
              product_id: item.product_id ?? item.product?.id ?? '',
              quantity: item.quantity,
          }))
        : [{ product_id: '', quantity: 1 }],
);

const errors = reactive<Record<string, string>>({});

const productById = computed(() => {
    const map = new Map<number, Product>();
    props.products.forEach((product) => map.set(product.id, product));
    return map;
});

const lineTotal = (item: SaleItemRow) => {
    if (!item.product_id) return 0;
    const product = productById.value.get(Number(item.product_id));
    return product ? Number(product.price) * Number(item.quantity || 0) : 0;
};

const total = computed(() =>
    items.value.reduce((sum, item) => sum + lineTotal(item), 0),
);
const subtotal = computed(() => total.value / (1 + props.igv_percentage / 100));
const tax = computed(() => total.value - subtotal.value);
const vuelto = computed(() =>
    form.metodo_pago === 'efectivo'
        ? Math.max(0, Number(form.amount_paid || 0) - total.value)
        : 0,
);

const addItem = () => {
    items.value.push({ product_id: '', quantity: 1 });
};

const removeItem = (index: number) => {
    if (items.value.length === 1) {
        items.value[0] = { product_id: '', quantity: 1 };
        return;
    }
    items.value.splice(index, 1);
};

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const handleSubmit = () => {
    // Clear errors
    Object.keys(errors).forEach((key) => {
        delete errors[key];
    });

    const payload = {
        ...form,
        items: items.value.map((item) => ({
            product_id: Number(item.product_id),
            quantity: Number(item.quantity),
        })),
    };

    router.patch(`/ventas/${props.sale.id}`, payload, {
        onError: (err) => {
            if (typeof err === 'object') {
                Object.assign(errors, err);
            }
            toast.error('Error al actualizar la factura');
        },
        onSuccess: (page) => {
            const flash = page.props.flash as
                | { success?: string; error?: string }
                | undefined;

            if (flash?.error) {
                toast.error(flash.error);
            } else {
                toast.success(
                    flash?.success ?? 'Venta actualizada exitosamente',
                );
            }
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
                href="/ventas"
                class="inline-flex items-center justify-center rounded-lg p-2 text-muted-foreground transition-colors hover:bg-muted"
            >
                <ArrowLeft class="h-5 w-5" />
            </Link>
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Editar Factura
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{ sale.invoice_number }}
                </p>
            </div>
        </div>

        <!-- Form -->
        <div class="rounded-xl border border-border bg-card p-6">
            <form @submit.prevent="handleSubmit" class="space-y-6">
                <!-- Cliente -->
                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            DNI / RUC
                        </label>
                        <input
                            v-model="form.customer_document"
                            type="text"
                            inputmode="numeric"
                            placeholder="Opcional"
                            :class="[
                                'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                getFieldError('customer_document')
                                    ? 'border-danger/30'
                                    : 'border-input',
                            ]"
                        />
                        <p
                            v-if="getFieldError('customer_document')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('customer_document') }}
                        </p>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Nombre / Razón social
                        </label>
                        <input
                            v-model="form.customer_name"
                            type="text"
                            placeholder="Opcional"
                            :class="[
                                'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                getFieldError('customer_name')
                                    ? 'border-danger/30'
                                    : 'border-input',
                            ]"
                        />
                        <p
                            v-if="getFieldError('customer_name')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('customer_name') }}
                        </p>
                    </div>
                </div>
                <p class="text-sm text-muted-foreground">
                    Sin documento se registra como Consumidor final.
                </p>

                <!-- Número de Factura -->
                <div>
                    <label class="block text-sm font-medium text-foreground/80">
                        Número de Factura *
                    </label>
                    <input
                        v-model="form.invoice_number"
                        type="text"
                        :class="[
                            'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                            getFieldError('invoice_number')
                                ? 'border-danger/30'
                                : 'border-input',
                        ]"
                    />
                    <p
                        v-if="getFieldError('invoice_number')"
                        class="mt-1 text-sm text-danger"
                    >
                        {{ getFieldError('invoice_number') }}
                    </p>
                </div>

                <div class="grid gap-6 md:grid-cols-3">
                    <!-- Comprobante -->
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Comprobante electrónico
                        </label>
                        <select
                            v-model="form.document_type"
                            :disabled="sale.sunat_status === 'accepted'"
                            class="mt-1 block w-full rounded-lg border border-input px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <option :value="null">Sin comprobante</option>
                            <option value="boleta">Boleta</option>
                            <option value="factura">Factura</option>
                        </select>
                        <p
                            v-if="sale.sunat_status === 'accepted'"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            El comprobante ya fue aceptado por SUNAT.
                        </p>
                        <p v-else class="mt-1 text-xs text-muted-foreground">
                            Para factura el cliente necesita RUC de 11 dígitos.
                        </p>
                    </div>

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
                            <option value="paid">Pagada</option>
                            <option value="cancelled">Cancelada</option>
                        </select>
                        <p
                            v-if="getFieldError('status')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('status') }}
                        </p>
                    </div>

                    <!-- Fecha de Factura -->
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Fecha de Factura *
                        </label>
                        <input
                            v-model="form.invoice_date"
                            type="date"
                            :class="[
                                'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                getFieldError('invoice_date')
                                    ? 'border-danger/30'
                                    : 'border-input',
                            ]"
                        />
                        <p
                            v-if="getFieldError('invoice_date')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('invoice_date') }}
                        </p>
                    </div>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <!-- Fecha de Vencimiento -->
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Fecha de Vencimiento
                        </label>
                        <input
                            v-model="form.due_date"
                            type="date"
                            :class="[
                                'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                getFieldError('due_date')
                                    ? 'border-danger/30'
                                    : 'border-input',
                            ]"
                        />
                        <p
                            v-if="getFieldError('due_date')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('due_date') }}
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
                            placeholder="ej. REF-2024-001"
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
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Productos *
                        </label>
                        <button
                            type="button"
                            @click="addItem"
                            class="inline-flex items-center gap-1 rounded-lg border border-input px-3 py-1.5 text-sm font-medium text-foreground/80 transition-colors hover:bg-muted/50"
                        >
                            <Plus class="h-4 w-4" />
                            Agregar producto
                        </button>
                    </div>

                    <div
                        v-for="(item, index) in items"
                        :key="index"
                        class="grid gap-3 rounded-xl border border-border p-3 md:grid-cols-[1fr_120px_140px_40px] md:items-center"
                    >
                        <div>
                            <select
                                v-model="item.product_id"
                                :class="[
                                    'block w-full rounded-lg border px-3 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                    getFieldError(`items.${index}.product_id`)
                                        ? 'border-danger/30'
                                        : 'border-input',
                                ]"
                            >
                                <option value="">Selecciona un producto</option>
                                <option
                                    v-for="product in products"
                                    :key="product.id"
                                    :value="product.id"
                                >
                                    {{ product.name }}
                                    ({{ product.sku }})
                                </option>
                            </select>
                            <p
                                v-if="
                                    getFieldError(`items.${index}.product_id`)
                                "
                                class="mt-1 text-sm text-danger"
                            >
                                {{ getFieldError(`items.${index}.product_id`) }}
                            </p>
                        </div>

                        <div>
                            <input
                                v-model.number="item.quantity"
                                type="number"
                                min="1"
                                placeholder="Cantidad"
                                :class="[
                                    'block w-full rounded-lg border px-3 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                    getFieldError(`items.${index}.quantity`)
                                        ? 'border-danger/30'
                                        : 'border-input',
                                ]"
                            />
                            <p
                                v-if="getFieldError(`items.${index}.quantity`)"
                                class="mt-1 text-sm text-danger"
                            >
                                {{ getFieldError(`items.${index}.quantity`) }}
                            </p>
                        </div>

                        <div
                            class="text-sm font-medium text-foreground md:text-right"
                        >
                            {{ formatCurrency(lineTotal(item)) }}
                        </div>

                        <button
                            type="button"
                            @click="removeItem(index)"
                            class="inline-flex items-center justify-center rounded p-2 text-danger transition-colors hover:bg-danger/10"
                            aria-label="Quitar producto"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                    <p
                        v-if="getFieldError('items')"
                        class="text-sm text-danger"
                    >
                        {{ getFieldError('items') }}
                    </p>
                </div>

                <!-- Totales -->
                <div
                    class="ml-auto w-full max-w-xs space-y-1 border-t border-border pt-4 text-sm"
                >
                    <div class="flex justify-between text-muted-foreground">
                        <span>Subtotal</span>
                        <span>{{ formatCurrency(subtotal) }}</span>
                    </div>
                    <div class="flex justify-between text-muted-foreground">
                        <span>IGV incluido ({{ props.igv_percentage }}%)</span>
                        <span>{{ formatCurrency(tax) }}</span>
                    </div>
                    <div
                        class="flex justify-between text-base font-semibold text-foreground"
                    >
                        <span>Total</span>
                        <span>{{ formatCurrency(total) }}</span>
                    </div>
                </div>

                <!-- Método de pago -->
                <div>
                    <label class="block text-sm font-medium text-foreground/80">
                        Método de pago
                    </label>
                    <select
                        v-model="form.metodo_pago"
                        class="mt-1 block w-full rounded-lg border border-input px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                    >
                        <option value="efectivo">Efectivo</option>
                        <option value="yape">Yape</option>
                        <option value="plin">Plin</option>
                        <option value="tarjeta">Tarjeta</option>
                    </select>
                </div>

                <!-- Monto Pagado -->
                <div>
                    <label class="block text-sm font-medium text-foreground/80">
                        Monto Pagado
                    </label>
                    <input
                        v-model="form.amount_paid"
                        type="number"
                        step="0.01"
                        min="0"
                        placeholder="0.00"
                        :class="[
                            'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                            getFieldError('amount_paid')
                                ? 'border-danger/30'
                                : 'border-input',
                        ]"
                    />
                    <p
                        v-if="getFieldError('amount_paid')"
                        class="mt-1 text-sm text-danger"
                    >
                        {{ getFieldError('amount_paid') }}
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Vuelto: {{ formatCurrency(vuelto) }}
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
                        placeholder="Notas adicionales..."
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
                        Guardar Cambios
                    </button>
                    <Link
                        href="/ventas"
                        class="flex-1 rounded-lg border border-input bg-card px-4 py-2 text-center font-medium text-foreground/80 transition-colors hover:bg-muted/50"
                    >
                        Cancelar
                    </Link>
                </div>
            </form>
        </div>
    </div>
</template>
