<script setup lang="ts">
import { Link, useForm } from "@inertiajs/vue3";
import { ArrowLeft } from "@lucide/vue";
import { toast } from "vue-sonner";
import Button from "@/components/Button.vue";
import FormField from "@/components/FormField.vue";

const form = useForm({
    name: "",
    description: "",
});

const submit = () => {
    form.post("/categorias", {
        onSuccess: () => {
            toast.success("Categoría creada exitosamente");
        },
        onError: (errors) => {
            toast.error("Error al crear la categoría");
            console.error(errors);
        },
    });
};
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
        <!-- Header -->
        <div class="flex items-center gap-4">
            <Link
                href="/categorias"
                class="p-2 hover:bg-muted rounded-lg transition-colors"
            >
                <ArrowLeft class="w-6 h-6 text-muted-foreground" />
            </Link>
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-foreground">
                    Crear Categoría
                </h1>
                <p class="text-muted-foreground mt-1">Agrega una nueva categoría</p>
            </div>
        </div>

        <!-- Form -->
        <form
            @submit.prevent="submit"
            class="bg-card rounded-xl border border-border p-6 max-w-2xl"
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
                        class="w-full px-4 py-2 border border-input rounded-lg focus:ring-2 focus:ring-ring focus:border-transparent"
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
                        class="w-full px-4 py-2 border border-input rounded-lg focus:ring-2 focus:ring-ring focus:border-transparent resize-none"
                        placeholder="Descripción de la categoría"
                    />
                </FormField>

                <!-- Actions -->
                <div class="flex gap-4 pt-6 border-t">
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
                        Crear Categoría
                    </Button>
                </div>
            </div>
        </form>
    </div>
</template>
