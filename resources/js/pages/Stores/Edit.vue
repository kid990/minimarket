<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { toast } from 'vue-sonner';
import Button from '@/components/Button.vue';
import FormField from '@/components/FormField.vue';

interface Props {
    store: {
        id: number;
        name: string;
        email: string;
        phone: string | null;
        address: string | null;
        is_active: boolean;
        max_cashiers: number;
        cashiers_count: number;
    };
}

const props = defineProps<Props>();

const form = useForm({
    name: props.store.name,
    email: props.store.email,
    phone: props.store.phone ?? '',
    address: props.store.address ?? '',
    max_cashiers: props.store.max_cashiers,
    is_active: props.store.is_active,
});

const submit = () => {
    form.put(`/tiendas/${props.store.id}`, {
        onSuccess: () => toast.success('Tienda actualizada correctamente'),
        onError: (errors) => {
            Object.keys(errors).forEach((key) => {
                toast.error(errors[key as keyof typeof errors]);
            });
        },
    });
};
</script>

<template>
    <div
        class="flex h-full max-w-2xl flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <div class="mb-6 flex items-center gap-4">
            <Link
                href="/tiendas"
                class="rounded-lg p-2 transition-colors hover:bg-muted"
            >
                <ArrowLeft class="h-5 w-5 text-muted-foreground" />
            </Link>
            <div>
                <h1 class="text-2xl font-semibold text-foreground">
                    Editar Tienda
                </h1>
                <p class="text-muted-foreground">
                    {{ store.name }} · {{ store.cashiers_count }} cajeros
                    registrados
                </p>
            </div>
        </div>

        <form
            @submit.prevent="submit"
            class="space-y-6 rounded-xl border border-border bg-card p-6"
        >
            <FormField
                label="Nombre"
                type="text"
                v-model="form.name"
                :errors="form.errors.name"
                required
            />

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <FormField
                    label="Email"
                    type="email"
                    v-model="form.email"
                    :errors="form.errors.email"
                    required
                />
                <FormField
                    label="Teléfono"
                    type="text"
                    v-model="form.phone"
                    :errors="form.errors.phone"
                    placeholder="Opcional"
                />
            </div>

            <FormField
                label="Dirección"
                type="text"
                v-model="form.address"
                :errors="form.errors.address"
                placeholder="Opcional"
            />

            <FormField
                label="Máximo de cajeros"
                type="number"
                v-model="form.max_cashiers"
                :errors="form.errors.max_cashiers"
                required
            />

            <label class="flex items-center gap-3">
                <input
                    v-model="form.is_active"
                    type="checkbox"
                    class="h-4 w-4 rounded border-input text-primary focus:ring-ring"
                />
                <span class="text-sm text-foreground/80">Tienda activa</span>
            </label>

            <div class="flex gap-3 border-t border-border pt-6">
                <Button
                    type="submit"
                    :disabled="form.processing"
                    :loading="form.processing"
                >
                    Guardar Cambios
                </Button>
                <Link
                    href="/tiendas"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-muted px-4 py-2 text-foreground transition-colors hover:bg-border"
                >
                    Cancelar
                </Link>
            </div>
        </form>
    </div>
</template>
