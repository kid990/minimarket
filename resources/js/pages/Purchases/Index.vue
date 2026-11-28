<script setup lang="ts">
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Search, Plus, AlertCircle, Edit2, Trash2 } from '@lucide/vue';
import { toast } from 'vue-sonner';
import Button from '@/components/Button.vue';
import type { Purchase, PaginationMeta, PageProps } from '@/types';

interface Props {
    purchases: {
        data: Purchase[];
        meta: PaginationMeta;
    };
}

const props = defineProps<Props>();
const page = usePage<PageProps>();
const searchQuery = ref('');

const filteredPurchases = computed(() => {
    if (!searchQuery.value) return props.purchases.data;

    const query = searchQuery.value.toLowerCase();
    return props.purchases.data.filter(
        (purchase) =>
            purchase.purchase_order_number.toLowerCase().includes(query) ||
            purchase.supplier.name.toLowerCase().includes(query),
    );
});

const handleDelete = (purchaseId: number) => {
    if (confirm('¿Estás seguro de que deseas eliminar esta orden de compra?')) {
        router.delete(`/compras/${purchaseId}`, {
            onSuccess: () => {
                toast.success('Orden de compra eliminada correctamente');
            },
            onError: (errors) => {
                toast.error('Error al eliminar la orden de compra');
            },
        });
    }
};

const getStatusLabel = (status: string) => {
    const labels: Record<string, string> = {
        draft: 'Borrador',
        pending: 'Pendiente',
        received: 'Recibida',
        cancelled: 'Cancelada',
    };
    return labels[status] || status;
};

const getStatusBadgeClass = (status: string) => {
    const classes: Record<string, string> = {
        draft: 'bg-muted/50 text-foreground/80',
        pending: 'bg-warning/10 text-warning',
        received: 'bg-success/10 text-success',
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
                    Compras
                </h1>
                <p class="mt-1 text-muted-foreground">
                    Gestiona las órdenes de compra con tus proveedores
                </p>
            </div>
            <Link
                href="/compras/create"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground transition-colors hover:bg-primary/90"
            >
                <Plus class="h-5 w-5" />
                <span>Nueva Compra</span>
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
                placeholder="Buscar por número de orden o proveedor..."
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
            v-if="filteredPurchases.length === 0"
            class="rounded-xl border border-border bg-muted/50 p-8 text-center"
        >
            <AlertCircle class="mx-auto h-12 w-12 text-muted-foreground" />
            <h3 class="mt-2 text-lg font-medium text-foreground">
                No hay órdenes de compra
            </h3>
            <p class="mt-1 text-muted-foreground">
                {{
                    searchQuery
                        ? 'No se encontraron órdenes que coincidan con tu búsqueda'
                        : 'Comienza creando tu primera orden de compra'
                }}
            </p>
            <Link
                v-if="!searchQuery"
                href="/compras/create"
                class="mt-4 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground transition-colors hover:bg-primary/90"
            >
                <Plus class="h-4 w-4" />
                <span>Crear Compra</span>
            </Link>
        </div>

        <!-- Purchases Table -->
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
                                Orden de Compra
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Proveedor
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
                                Acciones
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="purchase in filteredPurchases"
                            :key="purchase.id"
                            class="transition-colors hover:bg-muted/50"
                        >
                            <td class="px-6 py-4">
                                <Link
                                    :href="`/compras/${purchase.id}/edit`"
                                    class="text-sm font-medium text-primary hover:text-primary/80"
                                >
                                    {{ purchase.purchase_order_number }}
                                </Link>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-foreground">
                                    {{ purchase.supplier.name }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                        getStatusBadgeClass(purchase.status),
                                    ]"
                                >
                                    {{ getStatusLabel(purchase.status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-muted-foreground">
                                    {{ formatDate(purchase.order_date) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div
                                    class="text-sm font-medium text-foreground"
                                >
                                    {{ formatCurrency(purchase.total) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div
                                    class="flex items-center justify-end gap-2"
                                >
                                    <Link
                                        :href="`/compras/${purchase.id}/edit`"
                                        class="inline-flex items-center gap-1 rounded px-2 py-1 text-muted-foreground transition-colors hover:bg-muted"
                                    >
                                        <Edit2 class="h-4 w-4" />
                                    </Link>
                                    <button
                                        @click="handleDelete(purchase.id)"
                                        class="inline-flex items-center gap-1 rounded px-2 py-1 text-danger transition-colors hover:bg-danger/10"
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
