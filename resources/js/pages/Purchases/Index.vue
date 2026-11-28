<script setup lang="ts">
import { ref, computed } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { Search, Plus, AlertCircle, Edit2, Trash2 } from "@lucide/vue";
import { toast } from "vue-sonner";
import Button from "@/components/Button.vue";
import type { Purchase, PaginationMeta } from "@/types";

interface Props {
    purchases: {
        data: Purchase[];
        meta: PaginationMeta;
    };
}

const props = defineProps<Props>();
const page = usePage();
const searchQuery = ref("");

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
    if (confirm("¿Estás seguro de que deseas eliminar esta orden de compra?")) {
        router.delete(`/compras/${purchaseId}`, {
            onSuccess: () => {
                toast.success("Orden de compra eliminada correctamente");
            },
            onError: (errors) => {
                toast.error("Error al eliminar la orden de compra");
            },
        });
    }
};

const getStatusLabel = (status: string) => {
    const labels: Record<string, string> = {
        draft: "Borrador",
        pending: "Pendiente",
        received: "Recibida",
        cancelled: "Cancelada",
    };
    return labels[status] || status;
};

const getStatusBadgeClass = (status: string) => {
    const classes: Record<string, string> = {
        draft: "bg-muted/50 text-foreground/80",
        pending: "bg-yellow-100 dark:bg-yellow-950/40 text-yellow-700 dark:text-yellow-400",
        received: "bg-green-100 dark:bg-green-950/40 text-green-700 dark:text-green-400",
        cancelled: "bg-red-100 dark:bg-red-950/40 text-red-700 dark:text-red-400",
    };
    return classes[status] || "bg-muted/50 text-foreground/80";
};

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat("es-PE", {
        style: "currency",
        currency: "PEN",
    }).format(value);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString("es-PE");
};
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
        <!-- Header -->
        <div
            class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-foreground">Compras</h1>
                <p class="mt-1 text-muted-foreground">
                    Gestiona las órdenes de compra con tus proveedores
                </p>
            </div>
            <Link
                href="/compras/create"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-white hover:bg-primary/90 transition-colors"
            >
                <Plus class="w-5 h-5" />
                <span>Nueva Compra</span>
            </Link>
        </div>

        <!-- Search Bar -->
        <div class="relative">
            <Search
                class="absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-muted-foreground"
            />
            <input
                v-model="searchQuery"
                type="text"
                placeholder="Buscar por número de orden o proveedor..."
                class="w-full rounded-lg border border-input bg-card py-2 pl-10 pr-4 text-foreground placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-ring/20"
            />
        </div>

        <!-- Flash Messages -->
        <div
            v-if="page.props.flash?.success"
            class="rounded-lg bg-green-100 dark:bg-green-950/40 p-4 text-green-700 dark:text-green-400"
        >
            {{ page.props.flash.success }}
        </div>
        <div
            v-if="page.props.flash?.error"
            class="rounded-lg bg-red-100 dark:bg-red-950/40 p-4 text-red-700 dark:text-red-400"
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
                        ? "No se encontraron órdenes que coincidan con tu búsqueda"
                        : "Comienza creando tu primera orden de compra"
                }}
            </p>
            <Link
                v-if="!searchQuery"
                href="/compras/create"
                class="mt-4 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-white hover:bg-primary/90 transition-colors"
            >
                <Plus class="w-4 h-4" />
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
                            class="hover:bg-muted/50 transition-colors"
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
                                        getStatusBadgeClass(
                                            purchase.status,
                                        ),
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
                                        class="inline-flex items-center gap-1 rounded px-2 py-1 text-muted-foreground hover:bg-muted transition-colors"
                                    >
                                        <Edit2 class="w-4 h-4" />
                                    </Link>
                                    <button
                                        @click="handleDelete(purchase.id)"
                                        class="inline-flex items-center gap-1 rounded px-2 py-1 text-red-600 dark:text-red-400 hover:bg-red-100 dark:bg-red-950/40 transition-colors"
                                    >
                                        <Trash2 class="w-4 h-4" />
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
