<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { toast } from 'vue-sonner';
import Button from '@/components/Button.vue';
import FormField from '@/components/FormField.vue';
import type { Category } from '@/types';

interface Props {
    category: Category;
}

const props = defineProps<Props>();

const form = useForm({
    name: props.category.name,
    description: props.category.description || '',
});

const submit = () => {
    form.put(`/categorias/${props.category.id}`, {
        onSuccess: () => {
            toast.success('Categoría actualizada exitosamente');
        },
        onError: (errors) => {
            toast.error('Error al actualizar la categoría');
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
                href="/categorias"
                class="rounded-lg p-2 transition-colors hover:bg-muted"
            >
                <ArrowLeft class="h-6 w-6 text-muted-foreground" />
            </Link>
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Editar Categoría
                </h1>
                <p class="mt-1 text-muted-foreground">{{ category.name }}</p>
            </div>
        </div>

        <!-- Form -->
        <form
            @submit.prevent="submit"
            class="max-w-2xl rounded-xl border border-border bg-card p-6"
        >
            <div class="space-y-6">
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
                        placeholder="Nombre de la categoría"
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
                        placeholder="Descripción de la categoría"
                    />
                </FormField>

                <!-- Actions -->
                <div class="flex gap-4 border-t pt-6">
                    <Link href="/categorias" class="flex-1">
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
