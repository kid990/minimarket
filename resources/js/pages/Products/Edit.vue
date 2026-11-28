<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { toast } from 'vue-sonner';
import Button from '@/components/Button.vue';
import FormField from '@/components/FormField.vue';
import ImageUpload from '@/components/ImageUpload.vue';
import type { Category, Product } from '@/types';

interface Props {
    product: Product;
    categories: Category[];
}

const props = defineProps<Props>();

const form = useForm({
    name: props.product.name,
    description: props.product.description || '',
    category_id: props.product.category_id,
    sku: props.product.sku || '',
    barcode: props.product.barcode || '',
    price: props.product.price,
    cost: props.product.cost || 0,
    stock: props.product.stock,
    min_stock: props.product.min_stock || 0,
    is_active: props.product.is_active,
    image: null as File | null,
});

const handleImageChange = (file: File | null) => {
    form.image = file;
};

const submit = () => {
    form.put(`/productos/${props.product.id}`, {
        onSuccess: () => {
            toast.success('Producto actualizado exitosamente');
        },
        onError: (errors) => {
            toast.error('Error al actualizar el producto');
            console.error(errors);
        },
    });
};
</script>

<template>
    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <!-- Header -->
        <div class="flex items-center gap-4">
            <Link
                href="/productos"
                class="rounded-lg p-2 transition-colors hover:bg-muted"
            >
                <ArrowLeft class="h-6 w-6 text-muted-foreground" />
            </Link>
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Editar Producto
                </h1>
                <p class="mt-1 text-muted-foreground">{{ product.name }}</p>
            </div>
        </div>

        <!-- Form -->
        <form
            @submit.prevent="submit"
            class="max-w-2xl rounded-xl border border-border bg-card p-6"
        >
            <div class="space-y-6">
                <!-- Basic Info -->
                <div
                    class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
                >
                    <h2 class="text-lg font-semibold text-foreground">
                        Información Básica
                    </h2>

                    <FormField
                        label="Nombre"
                        name="name"
                        :error="form.errors.name"
                        required
                    >
                        <input
                            v-model="form.name"
                            type="text"
                            class="w-full rounded-lg border border-input px-4 py-2 focus:border-transparent focus:ring-2 focus:ring-ring"
                            placeholder="Nombre del producto"
                        />
                    </FormField>

                    <FormField
                        label="Descripción"
                        name="description"
                        :error="form.errors.description"
                    >
                        <textarea
                            v-model="form.description"
                            rows="3"
                            class="w-full resize-none rounded-lg border border-input px-4 py-2 focus:border-transparent focus:ring-2 focus:ring-ring"
                            placeholder="Descripción del producto"
                        />
                    </FormField>

                    <FormField
                        label="Categoría"
                        name="category_id"
                        :error="form.errors.category_id"
                        required
                    >
                        <select
                            v-model.number="form.category_id"
                            class="w-full rounded-lg border border-input px-4 py-2 focus:border-transparent focus:ring-2 focus:ring-ring"
                        >
                            <option :value="null">Seleccionar categoría</option>
                            <option
                                v-for="category in props.categories"
                                :key="category.id"
                                :value="category.id"
                            >
                                {{ category.name }}
                            </option>
                        </select>
                    </FormField>
                </div>

                <!-- Pricing & Stock -->
                <div class="space-y-4">
                    <h2 class="text-lg font-semibold text-foreground">
                        Precios y Stock
                    </h2>

                    <div class="grid grid-cols-2 gap-4">
                        <FormField
                            label="SKU"
                            name="sku"
                            :error="form.errors.sku"
                        >
                            <input
                                v-model="form.sku"
                                type="text"
                                class="w-full rounded-lg border border-input px-4 py-2 focus:border-transparent focus:ring-2 focus:ring-ring"
                                placeholder="p.ej. PROD-001"
                            />
                        </FormField>

                        <FormField
                            label="Código de barras"
                            name="barcode"
                            :error="form.errors.barcode"
                        >
                            <input
                                v-model="form.barcode"
                                type="text"
                                @keydown.enter.prevent
                                class="w-full rounded-lg border border-input px-4 py-2 focus:border-transparent focus:ring-2 focus:ring-ring"
                                placeholder="Escanea o escribe el código"
                            />
                        </FormField>

                        <FormField
                            label="Precio"
                            name="price"
                            :error="form.errors.price"
                            required
                        >
                            <input
                                v-model.number="form.price"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-full rounded-lg border border-input px-4 py-2 focus:border-transparent focus:ring-2 focus:ring-ring"
                                placeholder="0.00"
                            />
                        </FormField>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <FormField
                            label="Costo"
                            name="cost"
                            :error="form.errors.cost"
                        >
                            <input
                                v-model.number="form.cost"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-full rounded-lg border border-input px-4 py-2 focus:border-transparent focus:ring-2 focus:ring-ring"
                                placeholder="0.00"
                            />
                        </FormField>

                        <FormField
                            label="Stock actual"
                            name="stock"
                            :error="form.errors.stock"
                        >
                            <input
                                v-model.number="form.stock"
                                type="number"
                                min="0"
                                readonly
                                class="w-full rounded-lg border border-input bg-muted px-4 py-2 focus:border-transparent focus:ring-2 focus:ring-ring"
                                placeholder="0"
                            />
                            <p class="mt-1 text-xs text-muted-foreground">
                                El stock se modifica con entradas/salidas en
                                Inventario.
                            </p>
                        </FormField>
                    </div>

                    <FormField
                        label="Stock Mínimo"
                        name="min_stock"
                        :error="form.errors.min_stock"
                    >
                        <input
                            v-model.number="form.min_stock"
                            type="number"
                            min="0"
                            class="w-full rounded-lg border border-input px-4 py-2 focus:border-transparent focus:ring-2 focus:ring-ring"
                            placeholder="0"
                        />
                    </FormField>
                </div>

                <!-- Image -->
                <div class="space-y-4">
                    <h2 class="text-lg font-semibold text-foreground">
                        Imagen
                    </h2>

                    <ImageUpload
                        :preview="product.thumbnail_url || product.image_url"
                        :error="form.errors.image"
                        @select="handleImageChange"
                    />
                </div>

                <!-- Status -->
                <div class="space-y-4">
                    <h2 class="text-lg font-semibold text-foreground">
                        Estado
                    </h2>

                    <label class="flex items-center gap-3">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="h-4 w-4 cursor-pointer rounded border-input text-primary focus:ring-ring"
                        />
                        <span class="text-foreground/80">Producto activo</span>
                    </label>
                </div>

                <!-- Actions -->
                <div class="flex gap-4 border-t pt-6">
                    <Link href="/productos" class="flex-1">
                        <Button variant="secondary" class="w-full">
                            Cancelar
                        </Button>
                    </Link>
                    <Button
                        class="flex-1"
                        :loading="form.processing"
                        @click="submit"
                    >
                        Guardar Cambios
                    </Button>
                </div>
            </div>
        </form>
    </div>
</template>
