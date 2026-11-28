<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Edit2, History, ImageOff } from '@lucide/vue';
import type { Product } from '@/types';

interface Props {
    product: Product;
}

const props = defineProps<Props>();

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
        <div class="flex flex-wrap items-center gap-4">
            <Link
                href="/productos"
                class="inline-flex items-center justify-center rounded-lg p-2 text-muted-foreground transition-colors hover:bg-muted"
            >
                <ArrowLeft class="h-5 w-5" />
            </Link>
            <div class="min-w-0 flex-1">
                <h1
                    class="truncate text-2xl font-semibold tracking-tight text-foreground"
                >
                    {{ product.name }}
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{ product.category?.name || 'Sin categoría' }}
                </p>
            </div>
            <Link
                :href="`/productos/${product.id}/edit`"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground transition-colors hover:bg-primary/90"
            >
                <Edit2 class="h-4 w-4" />
                <span>Editar</span>
            </Link>
            <Link
                :href="`/inventario?producto_id=${product.id}`"
                class="inline-flex items-center gap-2 rounded-lg border border-input px-4 py-2 text-foreground/80 transition-colors hover:bg-muted/50"
            >
                <History class="h-4 w-4" />
                <span>Kardex</span>
            </Link>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div
                class="flex items-center justify-center overflow-hidden rounded-xl border border-border bg-card"
            >
                <img
                    v-if="product.thumbnail_url || product.image_url"
                    :src="product.thumbnail_url || product.image_url"
                    :alt="product.name"
                    class="aspect-[4/5] h-full w-full object-contain p-4"
                />
                <div
                    v-else
                    class="flex aspect-[4/5] w-full flex-col items-center justify-center gap-2 text-muted-foreground"
                >
                    <ImageOff class="h-10 w-10" />
                    <span class="text-sm">Sin imagen</span>
                </div>
            </div>

            <div
                class="space-y-4 rounded-xl border border-border bg-card p-6 lg:col-span-2"
            >
                <div>
                    <h2
                        class="text-sm font-semibold text-muted-foreground uppercase"
                    >
                        Descripción
                    </h2>
                    <p
                        class="mt-2 text-sm whitespace-pre-line text-foreground/80"
                    >
                        {{ product.description || 'Sin descripción.' }}
                    </p>
                </div>

                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-muted-foreground">SKU</dt>
                        <dd class="font-medium text-foreground">
                            {{ product.sku || '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">
                            Código de barras
                        </dt>
                        <dd class="font-mono text-foreground">
                            {{ product.barcode || '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">Categoría</dt>
                        <dd class="font-medium text-foreground">
                            {{ product.category?.name || 'Sin categoría' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">
                            Precio de venta
                        </dt>
                        <dd
                            class="font-mono text-lg font-semibold text-success"
                        >
                            {{ formatCurrency(product.price) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">Costo</dt>
                        <dd class="font-mono text-foreground">
                            {{
                                product.cost
                                    ? formatCurrency(product.cost)
                                    : '—'
                            }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">
                            Stock actual
                        </dt>
                        <dd class="font-medium text-foreground">
                            {{ product.stock }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">
                            Stock mínimo
                        </dt>
                        <dd class="font-medium text-foreground">
                            {{ product.min_stock ?? 0 }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">Estado</dt>
                        <dd class="mt-1">
                            <span
                                :class="[
                                    'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                    product.is_active
                                        ? 'bg-success/10 text-success'
                                        : 'bg-muted text-foreground/80',
                                ]"
                            >
                                {{ product.is_active ? 'Activo' : 'Inactivo' }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</template>
