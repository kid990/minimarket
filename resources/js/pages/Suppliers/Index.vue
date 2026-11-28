<script setup lang="ts">
import { ref, computed } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { Search, Plus, AlertCircle, Edit2, Trash2 } from "@lucide/vue";
import { toast } from "vue-sonner";
import Button from "@/components/Button.vue";
import type { Supplier, PaginationMeta } from "@/types";

interface Props {
    suppliers: {
        data: Supplier[];
        meta: PaginationMeta;
    };
}

interface SupplierRecord {
    id: number;
    name: string;
    email: string;
    phone?: string;
    contact_person?: string;
    payment_terms?: string;
    is_active: boolean;
}

const props = defineProps<Props>();
const page = usePage();
const searchQuery = ref("");

const filteredSuppliers = computed(() => {
    if (!searchQuery.value) return props.suppliers.data as SupplierRecord[];

    const query = searchQuery.value.toLowerCase();
    return (props.suppliers.data as SupplierRecord[]).filter(
        (supplier) =>
            supplier.name.toLowerCase().includes(query) ||
            supplier.email.toLowerCase().includes(query) ||
            supplier.phone?.toLowerCase().includes(query),
    );
});

const handleDelete = (supplierId: number) => {
    if (confirm("¿Estás seguro de que deseas eliminar este proveedor?")) {
        router.delete(`/proveedores/${supplierId}`, {
            onSuccess: () => {
                toast.success("Proveedor eliminado correctamente");
            },
            onError: (errors) => {
                toast.error("Error al eliminar el proveedor");
            },
        });
    }
};

const getStatusBadge = (isActive: boolean) => {
    return isActive ? "Activo" : "Inactivo";
};
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
        <!-- Header -->
        <div
            class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-foreground">
                    Proveedores
                </h1>
                <p class="mt-1 text-muted-foreground">
                    Gestiona los proveedores de tu negocio
                </p>
            </div>
            <Link
                href="/proveedores/create"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-white hover:bg-primary/90 transition-colors"
            >
                <Plus class="w-5 h-5" />
                <span>Nuevo Proveedor</span>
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
                placeholder="Buscar por nombre, email o teléfono..."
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
            v-if="filteredSuppliers.length === 0"
            class="rounded-xl border border-border bg-muted/50 p-8 text-center"
        >
            <AlertCircle class="mx-auto h-12 w-12 text-muted-foreground" />
            <h3 class="mt-2 text-lg font-medium text-foreground">
                No hay proveedores
            </h3>
            <p class="mt-1 text-muted-foreground">
                {{
                    searchQuery
                        ? "No se encontraron proveedores que coincidan con tu búsqueda"
                        : "Comienza creando tu primer proveedor"
                }}
            </p>
            <Link
                v-if="!searchQuery"
                href="/proveedores/create"
                class="mt-4 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-white hover:bg-primary/90 transition-colors"
            >
                <Plus class="w-4 h-4" />
                <span>Crear Proveedor</span>
            </Link>
        </div>

        <!-- Suppliers Table -->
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
                                Nombre
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Email
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Teléfono
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Contacto
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Términos Pago
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Estado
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
                            v-for="supplier in filteredSuppliers"
                            :key="supplier.id"
                            class="hover:bg-muted/50 transition-colors"
                        >
                            <td class="px-6 py-4">
                                <div
                                    class="text-sm font-medium text-foreground"
                                >
                                    {{ supplier.name }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-muted-foreground">
                                    {{ supplier.email }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-muted-foreground">
                                    {{ supplier.phone || "—" }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-muted-foreground">
                                    {{ supplier.contact_person || "—" }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-muted-foreground">
                                    {{ supplier.payment_terms || "—" }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                        supplier.is_active
                                            ? 'bg-green-100 dark:bg-green-950/40 text-green-700 dark:text-green-400'
                                            : 'bg-muted text-foreground/80',
                                    ]"
                                >
                                    {{ getStatusBadge(supplier.is_active) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div
                                    class="flex items-center justify-end gap-2"
                                >
                                    <Link
                                        :href="`/proveedores/${supplier.id}/edit`"
                                        class="inline-flex items-center gap-1 rounded px-2 py-1 text-muted-foreground hover:bg-muted transition-colors"
                                    >
                                        <Edit2 class="w-4 h-4" />
                                    </Link>
                                    <button
                                        @click="handleDelete(supplier.id)"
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
