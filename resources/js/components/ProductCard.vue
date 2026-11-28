<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Edit2, ImageOff, Trash2 } from "@lucide/vue";
import type { Product } from "@/types";

interface Props {
    product: Product;
}

defineProps<Props>();

defineEmits<{
    delete: [id: number];
}>();

function formatPrice(price: number): string {
    return new Intl.NumberFormat("es-PE", {
        style: "currency",
        currency: "PEN",
    }).format(price);
}
</script>

<template>
    <article
        class="group relative flex w-full flex-col overflow-hidden bg-white text-center"
    >
        <!-- Imagen: caja vertical (más alta que ancha), la foto se ajusta sin recortarse -->
        <div
            class="relative aspect-[4/5] w-full overflow-hidden bg-white"
        >
            <img
                v-if="product.thumbnail_url || product.image_url"
                :src="product.thumbnail_url || product.image_url"
                :alt="product.name"
                loading="lazy"
                class="h-full w-full object-contain p-2 transition-transform duration-300 group-hover:scale-[1.03]"
            />
            <div
                v-else
                class="flex h-full w-full flex-col items-center justify-center gap-2 text-muted-foreground"
            >
                <ImageOff class="h-8 w-8" />
                <span class="text-xs">Sin imagen</span>
            </div>

            <!-- Agotado -->
            <span
                v-if="product.stock <= 0"
                class="absolute right-0 top-0 bg-gray-400 px-3 py-1 text-sm text-white"
            >
                Agotado
            </span>

            <!-- Acciones de administración (solo al pasar el mouse) -->
            <div
                class="absolute left-0 top-0 flex gap-1 opacity-0 transition-opacity duration-200 focus-within:opacity-100 group-hover:opacity-100"
            >
                <Link
                    :href="`/productos/${product.id}/edit`"
                    class="flex h-8 w-8 items-center justify-center rounded-full bg-card/95 text-foreground shadow-sm transition-colors hover:bg-accent"
                    :aria-label="`Editar ${product.name}`"
                >
                    <Edit2 class="h-4 w-4" />
                </Link>
                <button
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded-full bg-card/95 text-muted-foreground shadow-sm transition-colors hover:bg-destructive hover:text-white"
                    :aria-label="`Eliminar ${product.name}`"
                    @click="$emit('delete', product.id)"
                >
                    <Trash2 class="h-4 w-4" />
                </button>
            </div>
        </div>

        <!-- Contenido inferior: marca, nombre (3 líneas) y precio -->
        <div class="flex flex-1 flex-col px-2 pb-2">
            <p class="mt-4 text-lg text-gray-500">
                {{ product.category?.name || "Sin categoría" }}
            </p>

            <h3
                class="line-clamp-3 min-h-[5.25rem] text-xl leading-7 text-gray-900 dark:text-foreground"
            >
                <Link
                    :href="`/productos/${product.id}`"
                    class="hover:underline"
                >
                    {{ product.name }}
                </Link>
            </h3>

            <p class="mt-auto pt-1 font-mono text-xl text-gray-500">
                {{ formatPrice(product.price) }}
            </p>
        </div>
    </article>
</template>
