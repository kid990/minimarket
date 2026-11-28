<script setup lang="ts">
import { ref, computed } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { Search, Plus, AlertCircle } from "@lucide/vue";
import { toast } from "vue-sonner";
import Button from "@/components/Button.vue";
import ProductCard from "@/components/ProductCard.vue";
import type { Product, PaginatedResponse, PageProps } from "@/types";

interface Props {
    products: PaginatedResponse<Product>;
}

const props = defineProps<Props>();
const page = usePage<PageProps>();

const search = ref("");
const sortBy = ref<"name" | "price" | "stock">("name");
const sortOrder = ref<"asc" | "desc">("asc");
const deleteLoading = ref(false);
const confirmDelete = ref<number | null>(null);

// Mostrar flash messages
const flashMessage = computed(() => page.props.flash);

const filteredProducts = computed(() => {
    const query = search.value.trim().toLowerCase();
    let list = props.products.data;

    if (query) {
        list = list.filter(
            (product) =>
                product.name.toLowerCase().includes(query) ||
                (product.sku ?? "").toLowerCase().includes(query) ||
                (product.category?.name ?? "").toLowerCase().includes(query),
        );
    }

    return [...list].sort((a, b) => {
        const direction = sortOrder.value === "asc" ? 1 : -1;

        if (sortBy.value === "price") {
            return (a.price - b.price) * direction;
        }

        if (sortBy.value === "stock") {
            return (a.stock - b.stock) * direction;
        }

        return a.name.localeCompare(b.name, "es") * direction;
    });
});

const handleDelete = (id: number) => {
    confirmDelete.value = id;
};

const confirmDeleteProduct = () => {
    if (!confirmDelete.value) return;

    deleteLoading.value = true;
    router.delete(`/productos/${confirmDelete.value}`, {
        onSuccess: () => {
            toast.success("Producto eliminado exitosamente");
            confirmDelete.value = null;
        },
        onError: () => {
            toast.error("Error al eliminar el producto");
        },
        onFinish: () => {
            deleteLoading.value = false;
        },
    });
};

// Mostrar mensaje flash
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
                <h1 class="text-2xl font-semibold tracking-tight text-foreground">Productos</h1>
                <p class="text-muted-foreground mt-1">
                    Gestiona el catálogo de productos
                </p>
            </div>
            <Link href="/productos/create" class="inline-flex">
                <Button size="lg">
                    <Plus class="w-5 h-5" />
                    Nuevo Producto
                </Button>
            </Link>
        </div>

        <!-- Search & Filters -->
        <div class="bg-card rounded-xl border border-border p-4 space-y-4">
            <div
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4"
            >
                <!-- Search -->
                <div class="relative">
                    <Search
                        class="absolute left-3 top-3 w-5 h-5 text-muted-foreground"
                    />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Buscar productos..."
                        class="w-full pl-10 pr-4 py-2 border border-input rounded-lg focus:ring-2 focus:ring-ring focus:border-transparent"
                    />
                </div>

                <!-- Sort By -->
                <select
                    v-model="sortBy"
                    class="px-4 py-2 border border-input rounded-lg focus:ring-2 focus:ring-ring focus:border-transparent"
                >
                    <option value="name">Ordenar por: Nombre</option>
                    <option value="price">Ordenar por: Precio</option>
                    <option value="stock">Ordenar por: Stock</option>
                </select>

                <!-- Sort Order -->
                <select
                    v-model="sortOrder"
                    class="px-4 py-2 border border-input rounded-lg focus:ring-2 focus:ring-ring focus:border-transparent"
                >
                    <option value="asc">Ascendente</option>
                    <option value="desc">Descendente</option>
                </select>
            </div>
        </div>

        <!-- Products Grid -->
        <div
            v-if="filteredProducts.length > 0"
            class="grid grid-cols-2 gap-x-6 gap-y-10 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6"
        >
            <ProductCard
                v-for="product in filteredProducts"
                :key="product.id"
                :product="product"
                @delete="handleDelete"
            />
        </div>

        <!-- Empty State -->
        <div v-else class="bg-card rounded-xl border border-border p-12 text-center">
            <div class="mx-auto w-12 h-12 text-muted-foreground mb-4">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="m20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"
                    />
                </svg>
            </div>
            <h3 class="text-lg font-semibold text-foreground mb-2">
                {{ search ? "No se encontraron productos" : "No hay productos" }}
            </h3>
            <p class="text-muted-foreground mb-6">
                {{
                    search
                        ? "Prueba con otro nombre, SKU o categoría."
                        : "Comienza creando tu primer producto"
                }}
            </p>
            <Link v-if="!search" href="/productos/create">
                <Button>
                    <Plus class="w-5 h-5" />
                    Crear Producto
                </Button>
            </Link>
        </div>

        <!-- Pagination -->
        <div
            v-if="products.last_page > 1"
            class="flex justify-center gap-2"
        >
            <Link
                v-for="page in generatePageLinks(products)"
                :key="page.label"
                :href="page.url"
                :class="[
                    'px-4 py-2 rounded-lg border transition-colors',
                    page.active
                        ? 'bg-primary text-white border-blue-600'
                        : 'border-input text-foreground/80 hover:border-gray-400',
                ]"
                v-html="page.label"
            />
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
                            Eliminar producto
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
                        @click="confirmDeleteProduct"
                    >
                        Eliminar
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>

<script lang="ts">
function generatePageLinks(meta: any) {
    const pages = [];

    // Previous
    if (meta.current_page > 1) {
        pages.push({
            label: "← Anterior",
            url: `?page=${meta.current_page - 1}`,
            active: false,
        });
    }

    // Pages
    for (let i = 1; i <= meta.last_page; i++) {
        if (
            i === 1 ||
            i === meta.last_page ||
            (i >= meta.current_page - 1 && i <= meta.current_page + 1)
        ) {
            pages.push({
                label: i.toString(),
                url: `?page=${i}`,
                active: i === meta.current_page,
            });
        } else if (pages[pages.length - 1].label !== "...") {
            pages.push({
                label: "...",
                url: "#",
                active: false,
            });
        }
    }

    // Next
    if (meta.current_page < meta.last_page) {
        pages.push({
            label: "Siguiente →",
            url: `?page=${meta.current_page + 1}`,
            active: false,
        });
    }

    return pages;
}
</script>
