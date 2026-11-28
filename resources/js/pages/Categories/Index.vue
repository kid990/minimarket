<script setup lang="ts">
import { ref, computed } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { Search, Plus, AlertCircle, Edit2, Trash2 } from "@lucide/vue";
import { toast } from "vue-sonner";
import Button from "@/components/Button.vue";
import type { Category, PaginatedResponse, PageProps } from "@/types";

interface Props {
    categories: PaginatedResponse<Category>;
}

const props = defineProps<Props>();
const page = usePage<PageProps>();

const search = ref("");
const deleteLoading = ref(false);
const confirmDelete = ref<number | null>(null);

const flashMessage = computed(() => page.props.flash);

const handleDelete = (id: number) => {
    confirmDelete.value = id;
};

const confirmDeleteCategory = () => {
    if (!confirmDelete.value) return;

    deleteLoading.value = true;
    router.delete(`/categorias/${confirmDelete.value}`, {
        onSuccess: () => {
            toast.success("Categoría eliminada exitosamente");
            confirmDelete.value = null;
        },
        onError: () => {
            toast.error("Error al eliminar la categoría");
        },
        onFinish: () => {
            deleteLoading.value = false;
        },
    });
};

if (flashMessage.value?.success) {
    toast.success(flashMessage.value.success);
}
if (flashMessage.value?.error) {
    toast.error(flashMessage.value.error);
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
        <!-- Header -->
        <div
            class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-foreground">Categorías</h1>
                <p class="text-muted-foreground mt-1">
                    Gestiona las categorías de productos
                </p>
            </div>
            <Link href="/categorias/create" class="inline-flex">
                <Button size="lg">
                    <Plus class="w-5 h-5" />
                    Nueva Categoría
                </Button>
            </Link>
        </div>

        <!-- Search -->
        <div class="bg-card rounded-xl border border-border p-4">
            <div class="relative">
                <Search
                    class="absolute left-3 top-3 w-5 h-5 text-muted-foreground"
                />
                <input
                    v-model="search"
                    type="text"
                    placeholder="Buscar categorías..."
                    class="w-full pl-10 pr-4 py-2 border border-input rounded-lg focus:ring-2 focus:ring-ring focus:border-transparent"
                />
            </div>
        </div>

        <!-- Table -->
        <div class="bg-card rounded-xl border border-border overflow-hidden">
            <table v-if="categories.data.length > 0" class="w-full">
                <thead class="bg-muted/50 border-b">
                    <tr>
                        <th
                            class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                        >
                            Nombre
                        </th>
                        <th
                            class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                        >
                            Descripción
                        </th>
                        <th
                            class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                        >
                            Productos
                        </th>
                        <th
                            class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                        >
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr
                        v-for="category in categories.data"
                        :key="category.id"
                        class="hover:bg-muted/50 transition-colors"
                    >
                        <td class="px-6 py-4 text-sm font-medium text-foreground">
                            {{ category.name }}
                        </td>
                        <td class="px-6 py-4 text-sm text-muted-foreground">
                            {{ category.description || "-" }}
                        </td>
                        <td class="px-6 py-4 text-sm text-muted-foreground">
                            {{ category.product_count }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <Link
                                    :href="`/categorias/${category.id}/edit`"
                                    class="inline-flex items-center gap-1 rounded px-2 py-1 text-muted-foreground hover:bg-muted transition-colors"
                                    title="Editar categoría"
                                >
                                    <Edit2 class="w-4 h-4" />
                                </Link>
                                <button
                                    @click="handleDelete(category.id)"
                                    class="inline-flex items-center gap-1 rounded px-2 py-1 text-red-600 dark:text-red-400 hover:bg-red-100 dark:bg-red-950/40 transition-colors"
                                    title="Eliminar categoría"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Empty State -->
            <div v-else class="p-12 text-center">
                <div class="mx-auto w-12 h-12 text-muted-foreground mb-4">
                    <svg
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"
                        />
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-foreground mb-2">
                    No hay categorías
                </h3>
                <p class="text-muted-foreground mb-6">
                    Comienza creando tu primera categoría
                </p>
                <Link href="/categorias/create">
                    <Button>
                        <Plus class="w-5 h-5" />
                        Crear Categoría
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div
            v-if="confirmDelete"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50"
        >
            <div class="bg-card rounded-xl border border-border-lg max-w-sm w-full p-6">
                <div class="flex gap-3 mb-4">
                    <div class="flex-shrink-0">
                        <AlertCircle class="w-6 h-6 text-red-600 dark:text-red-400" />
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-foreground">
                            Eliminar categoría
                        </h3>
                        <p class="text-sm text-muted-foreground mt-1">
                            Esta acción no se puede deshacer
                        </p>
                    </div>
                </div>

                <div class="flex gap-3 mt-6">
                    <button
                        @click="confirmDelete = null"
                        :disabled="deleteLoading"
                        class="flex-1 px-4 py-2 border border-input rounded-lg text-foreground/80 hover:bg-muted/50 font-medium transition-colors disabled:opacity-50"
                    >
                        Cancelar
                    </button>
                    <Button
                        variant="destructive"
                        class="flex-1"
                        :loading="deleteLoading"
                        @click="confirmDeleteCategory"
                    >
                        Eliminar
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
