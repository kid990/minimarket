<script setup lang="ts">
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Search, Plus, AlertCircle, Edit2, Trash2 } from '@lucide/vue';
import { toast } from 'vue-sonner';
import Button from '@/components/Button.vue';
import type { Sale, PaginationMeta, PageProps } from '@/types';

interface Props {
    sales: {
        data: Sale[];
        meta: PaginationMeta;
    };
}

const props = defineProps<Props>();
const page = usePage<PageProps>();
const searchQuery = ref('');

const filteredSales = computed(() => {
    if (!searchQuery.value) return props.sales.data;

    const query = searchQuery.value.toLowerCase();
    return props.sales.data.filter(
        (sale) =>
            sale.invoice_number.toLowerCase().includes(query) ||
            sale.customer.full_name.toLowerCase().includes(query),
    );
});

const isAdmin = computed(() => page.props.auth.user?.role === 'admin');

const handleVoid = (saleId: number) => {
    if (confirm('¿Anular esta venta? Se repondrá el stock de los productos.')) {
        router.delete(`/ventas/${saleId}`, {
            onSuccess: () => {
                toast.success('Venta anulada correctamente');
            },
            onError: () => {
                toast.error('No se pudo anular la venta');
            },
        });
    }
};

const getStatusLabel = (status: string) => {
    const labels: Record<string, string> = {
        draft: 'Borrador',
        pending: 'Pendiente',
        paid: 'Pagada',
        cancelled: 'Cancelada',
    };
    return labels[status] || status;
};

const getStatusBadgeClass = (status: string) => {
    const classes: Record<string, string> = {
        draft: 'bg-muted/50 text-foreground/80',
        pending: 'bg-warning/10 text-warning',
        paid: 'bg-success/10 text-success',
        cancelled: 'bg-danger/10 text-danger',
    };
    return classes[status] || 'bg-muted/50 text-foreground/80';
};

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('es-PE');
};

const getSunatBadgeClass = (status?: string | null) => {
    const classes: Record<string, string> = {
        accepted: 'bg-success/10 text-success',
        pending: 'bg-warning/10 text-warning',
        rejected: 'bg-danger/10 text-danger',
        error: 'bg-danger/10 text-danger',
    };
    return classes[status ?? ''] || 'bg-muted/50 text-foreground/80';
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
                    Ventas
                </h1>
                <p class="mt-1 text-muted-foreground">
                    Gestiona tus ventas y comprobantes
                </p>
            </div>
            <Link
                href="/punto-de-venta"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground transition-colors hover:bg-primary/90"
            >
                <Plus class="h-5 w-5" />
                <span>Nueva Venta</span>
            </Link>
        </div>

        <!-- Search Bar -->
        <div class="relative">
            <Search
                class="absolute top-1/2 left-3 h-5 w-5 -translate-y-1/2 text-muted-foreground"
            />
            <input
                v-model="searchQuery"
                type="text"
                placeholder="Buscar por comprobante o cliente..."
                class="w-full rounded-lg border border-input bg-card py-2 pr-4 pl-10 text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
            />
        </div>

        <!-- Flash Messages -->
        <div
            v-if="page.props.flash?.success"
            class="rounded-lg bg-success/10 p-4 text-success"
        >
            {{ page.props.flash.success }}
        </div>
        <div
            v-if="page.props.flash?.error"
            class="rounded-lg bg-danger/10 p-4 text-danger"
        >
            {{ page.props.flash.error }}
        </div>

        <!-- Empty State -->
        <div
            v-if="filteredSales.length === 0"
            class="rounded-xl border border-border bg-muted/50 p-8 text-center"
        >
            <AlertCircle class="mx-auto h-12 w-12 text-muted-foreground" />
            <h3 class="mt-2 text-lg font-medium text-foreground">
                No hay ventas
            </h3>
            <p class="mt-1 text-muted-foreground">
                {{
                    searchQuery
                        ? 'No se encontraron ventas que coincidan con tu búsqueda'
                        : 'Comienza registrando tu primera venta en el Punto de Venta'
                }}
            </p>
            <Link
                v-if="!searchQuery"
                href="/punto-de-venta"
                class="mt-4 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground transition-colors hover:bg-primary/90"
            >
                <Plus class="h-4 w-4" />
                <span>Ir al Punto de Venta</span>
            </Link>
        </div>

        <!-- Sales Table -->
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
                                Venta
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Productos
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Comprobante
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Cliente
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Estado
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Fecha
                            </th>
                            <th
                                class="px-6 py-3 text-right text-sm font-semibold text-foreground"
                            >
                                Total
                            </th>
                            <th
                                class="px-6 py-3 text-right text-sm font-semibold text-foreground"
                            >
                                Pagado
                            </th>
                            <th
                                class="px-6 py-3 text-right text-sm font-semibold text-foreground"
                            >
                                Acciones
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="sale in filteredSales"
                            :key="sale.id"
                            class="transition-colors hover:bg-muted/50"
                        >
                            <td class="px-6 py-4">
                                <Link
                                    :href="`/ventas/${sale.id}`"
                                    class="text-sm font-medium text-primary hover:text-primary/80"
                                >
                                    {{ sale.invoice_number }}
                                </Link>
                            </td>
                            <td class="px-6 py-4">
                                <div
                                    v-if="sale.product_images?.length"
                                    class="flex -space-x-2"
                                >
                                    <img
                                        v-for="image in sale.product_images ??
                                        []"
                                        :key="image.name"
                                        :src="image.image_url"
                                        :alt="image.name"
                                        :title="image.name"
                                        class="h-10 w-10 rounded-lg border-2 border-card bg-card object-contain p-0.5"
                                    />
                                    <span
                                        v-if="
                                            (sale.items_count ?? 0) >
                                            (sale.product_images?.length ?? 0)
                                        "
                                        class="flex h-10 w-10 items-center justify-center rounded-lg border-2 border-card bg-muted text-xs font-medium text-muted-foreground"
                                    >
                                        +{{
                                            (sale.items_count ?? 0) -
                                            (sale.product_images?.length ?? 0)
                                        }}
                                    </span>
                                </div>
                                <span
                                    v-else
                                    class="text-sm text-muted-foreground"
                                >
                                    —
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div
                                    v-if="sale.document_label"
                                    class="text-sm text-foreground"
                                >
                                    {{ sale.document_label }}
                                </div>
                                <div
                                    v-else
                                    class="text-sm text-muted-foreground"
                                >
                                    —
                                </div>
                                <span
                                    v-if="sale.sunat_status_label"
                                    :class="[
                                        'mt-1 inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                        getSunatBadgeClass(sale.sunat_status),
                                    ]"
                                >
                                    {{ sale.sunat_status_label }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-foreground">
                                    {{ sale.customer.full_name }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                        getStatusBadgeClass(sale.status),
                                    ]"
                                >
                                    {{ getStatusLabel(sale.status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-muted-foreground">
                                    {{ formatDate(sale.invoice_date) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div
                                    class="text-sm font-medium text-foreground"
                                >
                                    {{ formatCurrency(sale.total) }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ sale.payment_method_label || '—' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="text-sm text-foreground">
                                    {{ formatCurrency(sale.amount_paid) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div
                                    class="flex items-center justify-end gap-2"
                                >
                                    <Link
                                        :href="`/ventas/${sale.id}/edit`"
                                        class="inline-flex items-center gap-1 rounded px-2 py-1 text-muted-foreground transition-colors hover:bg-muted"
                                    >
                                        <Edit2 class="h-4 w-4" />
                                    </Link>
                                    <button
                                        v-if="
                                            isAdmin &&
                                            sale.status !== 'cancelled'
                                        "
                                        @click="handleVoid(sale.id)"
                                        class="inline-flex items-center gap-1 rounded px-2 py-1 text-danger transition-colors hover:bg-danger/10"
                                        title="Anular venta"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
