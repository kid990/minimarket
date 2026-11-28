<script setup lang="ts">
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Search, Plus, AlertCircle, Edit2, Trash2 } from '@lucide/vue';
import { toast } from 'vue-sonner';
import Button from '@/components/Button.vue';
import type { Category, PaginatedResponse, PageProps } from '@/types';

interface Props {
    categories: PaginatedResponse<Category>;
}

const props = defineProps<Props>();
const page = usePage<PageProps>();

const search = ref('');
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
            toast.success('Categoría eliminada exitosamente');
            confirmDelete.value = null;
        },
        onError: () => {
            toast.error('Error al eliminar la categoría');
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
    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <!-- Header -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Categorías
                </h1>
                <p class="mt-1 text-muted-foreground">
                    Gestiona las categorías de productos
                </p>
            </div>
            <Link href="/categorias/create" class="inline-flex">
                <Button size="lg">
                    <Plus class="h-5 w-5" />
                    Nueva Categoría
                </Button>
            </Link>
        </div>

        <!-- Search -->
        <div class="rounded-xl border border-border bg-card p-4">
            <div class="relative">
                <Search
                    class="absolute top-3 left-3 h-5 w-5 text-muted-foreground"
                />
                <input
                    v-model="search"
                    type="text"
                    placeholder="Buscar categorías..."
                    class="w-full rounded-lg border border-input py-2 pr-4 pl-10 focus:border-transparent focus:ring-2 focus:ring-ring"
                />
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-hidden rounded-xl border border-border bg-card">
            <table v-if="categories.data.length > 0" class="w-full">
                <thead class="border-b bg-muted/50">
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
                        class="transition-colors hover:bg-muted/50"
                    >
                        <td
                            class="px-6 py-4 text-sm font-medium text-foreground"
                        >
                            {{ category.name }}
                        </td>
                        <td class="px-6 py-4 text-sm text-muted-foreground">
                            {{ category.description || '-' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-muted-foreground">
                            {{ category.product_count }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <Link
                                    :href="`/categorias/${category.id}/edit`"
                                    class="inline-flex items-center gap-1 rounded px-2 py-1 text-muted-foreground transition-colors hover:bg-muted"
                                    title="Editar categoría"
                                >
                                    <Edit2 class="h-4 w-4" />
                                </Link>
                                <button
                                    @click="handleDelete(category.id)"
                                    class="inline-flex items-center gap-1 rounded px-2 py-1 text-danger transition-colors hover:bg-danger/10"
                                    title="Eliminar categoría"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Empty State -->
            <div v-else class="p-12 text-center">
                <div class="mx-auto mb-4 h-12 w-12 text-muted-foreground">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"
                        />
                    </svg>
                </div>
                <h3 class="mb-2 text-lg font-semibold text-foreground">
                    No hay categorías
                </h3>
                <p class="mb-6 text-muted-foreground">
                    Comienza creando tu primera categoría
                </p>
                <Link href="/categorias/create">
                    <Button>
                        <Plus class="h-5 w-5" />
                        Crear Categoría
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div
            v-if="confirmDelete"
            class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4"
        >
            <div
                class="border-border-lg w-full max-w-sm rounded-xl border bg-card p-6"
            >
                <div class="mb-4 flex gap-3">
                    <div class="flex-shrink-0">
                        <AlertCircle class="h-6 w-6 text-danger" />
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-foreground">
                            Eliminar categoría
                        </h3>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Esta acción no se puede deshacer
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex gap-3">
                    <button
                        @click="confirmDelete = null"
                        :disabled="deleteLoading"
                        class="flex-1 rounded-lg border border-input px-4 py-2 font-medium text-foreground/80 transition-colors hover:bg-muted/50 disabled:opacity-50"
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
