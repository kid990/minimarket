<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus, RotateCcw } from '@lucide/vue';

interface ReturnRow {
    id: number;
    sale_id: number;
    return_number: string;
    invoice_number: string;
    return_date: string;
    items_count: number;
    total: number;
    reason?: string;
    refund_method?: string | null;
    restock?: boolean;
}

interface Props {
    returns: {
        data: ReturnRow[];
    };
}

defineProps<Props>();

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const formatDate = (date: string) => new Date(date).toLocaleDateString('es-PE');

const refundLabel = (method?: string | null) => {
    const labels: Record<string, string> = {
        efectivo: 'Efectivo',
        yape: 'Yape',
        plin: 'Plin',
        tarjeta: 'Tarjeta',
    };

    return method ? (labels[method] ?? method) : '—';
};
</script>

<template>
    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <!-- Header -->
        <div
            class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Devoluciones
                </h1>
                <p class="mt-1 text-muted-foreground">
                    Registra devoluciones de ventas y repón el inventario
                </p>
            </div>
            <Link
                href="/devoluciones/create"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground transition-colors hover:bg-primary/90"
            >
                <Plus class="h-5 w-5" />
                <span>Nueva Devolución</span>
            </Link>
        </div>

        <!-- Empty State -->
        <div
            v-if="returns.data.length === 0"
            class="rounded-xl border border-border bg-muted/50 p-8 text-center"
        >
            <RotateCcw class="mx-auto h-12 w-12 text-muted-foreground" />
            <h3 class="mt-2 text-lg font-medium text-foreground">
                No hay devoluciones
            </h3>
            <p class="mt-1 text-muted-foreground">
                Registra la primera devolución de una venta
            </p>
            <Link
                href="/devoluciones/create"
                class="mt-4 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground transition-colors hover:bg-primary/90"
            >
                <Plus class="h-4 w-4" />
                <span>Crear Devolución</span>
            </Link>
        </div>

        <!-- Returns Table -->
        <div
            v-else
            class="overflow-hidden rounded-xl border border-border bg-card"
        >
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-border bg-muted/50">
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Devolución
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Factura
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Fecha
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Motivo
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Reembolso
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Stock
                            </th>
                            <th
                                class="px-6 py-3 text-right text-sm font-semibold text-foreground"
                            >
                                Items
                            </th>
                            <th
                                class="px-6 py-3 text-right text-sm font-semibold text-foreground"
                            >
                                Total
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="ret in returns.data"
                            :key="ret.id"
                            class="transition-colors hover:bg-muted/50"
                        >
                            <td
                                class="px-6 py-4 text-sm font-medium text-foreground"
                            >
                                {{ ret.return_number }}
                            </td>
                            <td class="px-6 py-4">
                                <Link
                                    :href="`/ventas/${ret.sale_id}`"
                                    class="text-sm text-primary hover:text-primary/80"
                                >
                                    {{ ret.invoice_number }}
                                </Link>
                            </td>
                            <td class="px-6 py-4 text-sm text-muted-foreground">
                                {{ formatDate(ret.return_date) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-muted-foreground">
                                {{ ret.reason || '—' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-muted-foreground">
                                {{ refundLabel(ret.refund_method) }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                        ret.restock
                                            ? 'bg-success/10 text-success'
                                            : 'bg-muted text-foreground/80',
                                    ]"
                                >
                                    {{
                                        ret.restock
                                            ? 'Reingresó'
                                            : 'No reingresó'
                                    }}
                                </span>
                            </td>
                            <td
                                class="px-6 py-4 text-right text-sm text-foreground"
                            >
                                {{ ret.items_count }}
                            </td>
                            <td
                                class="px-6 py-4 text-right text-sm font-medium text-foreground"
                            >
                                {{ formatCurrency(ret.total) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
