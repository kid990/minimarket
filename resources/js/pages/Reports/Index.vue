<script setup lang="ts">
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';

interface Kpis {
    total_sales: number;
    sales_count: number;
    average_ticket: number;
    total_tax: number;
    low_stock_count: number;
}

interface DayPoint {
    date: string;
    total: number;
}

interface TopProduct {
    name: string;
    quantity: number;
    total: number;
}

interface PaymentMethod {
    method: string;
    total: number;
    count: number;
}

interface SaleRow {
    id: number;
    invoice_number: string;
    invoice_date: string;
    customer: string;
    status: string;
    subtotal: number;
    tax: number;
    total: number;
    amount_paid: number;
}

interface Props {
    from: string;
    to: string;
    kpis: Kpis;
    series: DayPoint[];
    topProducts: TopProduct[];
    paymentMethods: PaymentMethod[];
    sales: SaleRow[];
}

const props = defineProps<Props>();

const from = ref(props.from);
const to = ref(props.to);
const errors = ref<Record<string, string>>({});

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const formatDate = (date: string) => new Date(date).toLocaleDateString('es-PE');

const methodLabel = (method: string): string =>
    ({
        efectivo: 'Efectivo',
        yape: 'Yape',
        plin: 'Plin',
        tarjeta: 'Tarjeta',
    })[method] ?? method;

const maxDaily = computed(() =>
    Math.max(...props.series.map((point) => point.total), 1),
);

const barHeight = (value: number) =>
    Math.max(2, Math.round((value / maxDaily.value) * 100));

const applyFilter = () => {
    errors.value = {};
    router.get(
        '/reportes',
        { from: from.value, to: to.value },
        {
            preserveState: true,
            preserveScroll: true,
            onError: (err) => {
                errors.value = err as Record<string, string>;
            },
        },
    );
};

const exportUrl = computed(
    () => `/reportes/export?from=${from.value}&to=${to.value}`,
);

const getStatusLabel = (status: string) => {
    const labels: Record<string, string> = {
        draft: 'Borrador',
        pending: 'Pendiente',
        paid: 'Pagada',
        cancelled: 'Cancelada',
    };
    return labels[status] || status;
};
</script>

<template>
    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <div
            class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Reportes
                </h1>
                <p class="mt-1 text-muted-foreground">
                    Ventas del {{ formatDate(props.from) }} al
                    {{ formatDate(props.to) }}
                </p>
            </div>
            <a
                :href="exportUrl"
                class="inline-flex items-center gap-2 rounded-lg bg-success px-4 py-2 text-success-foreground transition-colors hover:bg-success/90"
            >
                <Download class="h-4 w-4" />
                <span>Exportar CSV</span>
            </a>
        </div>

        <!-- Filtro -->
        <div class="rounded-xl border border-border bg-card p-4">
            <div class="flex flex-col gap-3 md:flex-row md:items-end">
                <div>
                    <label class="block text-sm font-medium text-foreground/80"
                        >Desde</label
                    >
                    <input
                        v-model="from"
                        type="date"
                        class="mt-1 rounded-lg border border-input px-3 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                    />
                </div>
                <div>
                    <label class="block text-sm font-medium text-foreground/80"
                        >Hasta</label
                    >
                    <input
                        v-model="to"
                        type="date"
                        class="mt-1 rounded-lg border border-input px-3 py-2 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                    />
                </div>
                <button
                    type="button"
                    @click="applyFilter"
                    class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                >
                    Aplicar
                </button>
                <p v-if="errors.from" class="text-sm text-danger">
                    {{ errors.from }}
                </p>
                <p v-if="errors.to" class="text-sm text-danger">
                    {{ errors.to }}
                </p>
            </div>
        </div>

        <!-- KPIs -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-border bg-card p-5">
                <div class="text-sm text-muted-foreground">Ventas totales</div>
                <div class="mt-1 text-2xl font-semibold text-foreground">
                    {{ formatCurrency(kpis.total_sales) }}
                </div>
            </div>
            <div class="rounded-xl border border-border bg-card p-5">
                <div class="text-sm text-muted-foreground">N° de ventas</div>
                <div class="mt-1 text-2xl font-semibold text-foreground">
                    {{ kpis.sales_count }}
                </div>
            </div>
            <div class="rounded-xl border border-border bg-card p-5">
                <div class="text-sm text-muted-foreground">Ticket promedio</div>
                <div class="mt-1 text-2xl font-semibold text-foreground">
                    {{ formatCurrency(kpis.average_ticket) }}
                </div>
            </div>
            <div class="rounded-xl border border-border bg-card p-5">
                <div class="text-sm text-muted-foreground">Impuestos</div>
                <div class="mt-1 text-2xl font-semibold text-foreground">
                    {{ formatCurrency(kpis.total_tax) }}
                </div>
            </div>
        </div>

        <!-- Gráfica diaria -->
        <div class="rounded-xl border border-border bg-card p-5">
            <h2 class="font-semibold text-foreground">Ventas por día</h2>
            <div
                v-if="series.length"
                class="mt-4 flex h-48 items-end gap-1 overflow-x-auto"
            >
                <div
                    v-for="point in series"
                    :key="point.date"
                    class="group flex min-w-[10px] flex-1 flex-col items-center justify-end"
                    :title="`${formatDate(point.date)}: ${formatCurrency(point.total)}`"
                >
                    <div
                        class="w-full rounded-t bg-primary transition group-hover:bg-primary/90"
                        :style="{ height: `${barHeight(point.total)}%` }"
                    ></div>
                </div>
            </div>
            <p v-else class="mt-4 text-sm text-muted-foreground">
                No hay ventas en el periodo seleccionado.
            </p>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Top productos -->
            <div class="rounded-xl border border-border bg-card">
                <div class="border-b border-border px-4 py-3">
                    <h2 class="font-semibold text-foreground">
                        Productos más vendidos
                    </h2>
                </div>
                <p
                    v-if="topProducts.length === 0"
                    class="p-6 text-sm text-muted-foreground"
                >
                    Sin datos en el periodo.
                </p>
                <div v-else class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-border bg-muted/50">
                                <th
                                    class="px-4 py-2 text-left text-xs font-semibold text-muted-foreground uppercase"
                                >
                                    Producto
                                </th>
                                <th
                                    class="px-4 py-2 text-right text-xs font-semibold text-muted-foreground uppercase"
                                >
                                    Cantidad
                                </th>
                                <th
                                    class="px-4 py-2 text-right text-xs font-semibold text-muted-foreground uppercase"
                                >
                                    Importe
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="product in topProducts"
                                :key="product.name"
                            >
                                <td
                                    class="px-4 py-3 text-sm text-foreground/80"
                                >
                                    {{ product.name }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right text-sm text-foreground"
                                >
                                    {{ product.quantity }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right text-sm font-medium text-foreground"
                                >
                                    {{ formatCurrency(product.total) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Ventas del periodo -->
            <div class="rounded-xl border border-border bg-card">
                <div class="border-b border-border px-4 py-3">
                    <h2 class="font-semibold text-foreground">
                        Ventas del periodo
                    </h2>
                </div>
                <p
                    v-if="sales.length === 0"
                    class="p-6 text-sm text-muted-foreground"
                >
                    Sin ventas en el periodo.
                </p>
                <div v-else class="max-h-96 overflow-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-border bg-muted/50">
                                <th
                                    class="px-4 py-2 text-left text-xs font-semibold text-muted-foreground uppercase"
                                >
                                    Factura
                                </th>
                                <th
                                    class="px-4 py-2 text-left text-xs font-semibold text-muted-foreground uppercase"
                                >
                                    Cliente
                                </th>
                                <th
                                    class="px-4 py-2 text-left text-xs font-semibold text-muted-foreground uppercase"
                                >
                                    Estado
                                </th>
                                <th
                                    class="px-4 py-2 text-right text-xs font-semibold text-muted-foreground uppercase"
                                >
                                    Total
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-for="sale in sales" :key="sale.id">
                                <td class="px-4 py-3 text-sm">
                                    <a
                                        :href="`/ventas/${sale.id}`"
                                        class="font-medium text-primary hover:text-primary/80"
                                    >
                                        {{ sale.invoice_number }}
                                    </a>
                                    <div class="text-xs text-muted-foreground">
                                        {{ formatDate(sale.invoice_date) }}
                                    </div>
                                </td>
                                <td
                                    class="px-4 py-3 text-sm text-foreground/80"
                                >
                                    {{ sale.customer }}
                                </td>
                                <td
                                    class="px-4 py-3 text-sm text-muted-foreground"
                                >
                                    {{ getStatusLabel(sale.status) }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right text-sm font-medium text-foreground"
                                >
                                    {{ formatCurrency(sale.total) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-border bg-card">
            <div class="border-b border-border px-4 py-3">
                <h2 class="font-semibold text-foreground">
                    Ventas por método de pago
                </h2>
            </div>
            <p
                v-if="paymentMethods.length === 0"
                class="p-6 text-sm text-muted-foreground"
            >
                Sin datos en el periodo.
            </p>
            <div v-else class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-border bg-muted/50">
                            <th
                                class="px-4 py-2 text-left text-xs font-semibold text-muted-foreground uppercase"
                            >
                                Método
                            </th>
                            <th
                                class="px-4 py-2 text-right text-xs font-semibold text-muted-foreground uppercase"
                            >
                                Cantidad
                            </th>
                            <th
                                class="px-4 py-2 text-right text-xs font-semibold text-muted-foreground uppercase"
                            >
                                Total
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="payment in paymentMethods"
                            :key="payment.method"
                        >
                            <td class="px-4 py-3 text-sm text-foreground/80">
                                {{ methodLabel(payment.method) }}
                            </td>
                            <td
                                class="px-4 py-3 text-right text-sm text-foreground"
                            >
                                {{ payment.count }}
                            </td>
                            <td
                                class="px-4 py-3 text-right text-sm font-medium text-foreground"
                            >
                                {{ formatCurrency(payment.total) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
