<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { toast } from 'vue-sonner';
import Button from '@/components/Button.vue';
import FormField from '@/components/FormField.vue';

interface Props {
    user: {
        id: number;
        name: string;
        email: string;
        role: 'admin' | 'cajero';
    };
}

const props = defineProps<Props>();

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    role: props.user.role,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.put(`/usuarios/${props.user.id}`, {
        preserveScroll: true,
        onSuccess: () => toast.success('Usuario actualizado correctamente'),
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
                href="/usuarios"
                class="rounded-lg p-2 transition-colors hover:bg-muted"
            >
                <ArrowLeft class="h-5 w-5 text-muted-foreground" />
            </Link>
            <div>
                <h1 class="text-2xl font-semibold text-foreground">
                    Editar Usuario
                </h1>
                <p class="text-muted-foreground">{{ user.email }}</p>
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
                placeholder="Carlos Cajero"
                required
            />

            <FormField
                label="Email"
                type="email"
                v-model="form.email"
                :errors="form.errors.email"
                placeholder="cajero@mitienda.com"
                required
            />

            <div>
                <label
                    class="mb-1 block text-sm font-medium text-foreground/80"
                >
                    Rol *
                </label>
                <select
                    v-model="form.role"
                    class="w-full rounded-lg border border-input px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                >
                    <option value="cajero">Cajero</option>
                    <option value="admin">Administrador</option>
                </select>
                <p v-if="form.errors.role" class="mt-1 text-sm text-danger">
                    {{ form.errors.role }}
                </p>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <FormField
                    label="Nueva contraseña"
                    type="password"
                    v-model="form.password"
                    :errors="form.errors.password"
                    placeholder="Dejar vacío para no cambiar"
                />
                <FormField
                    label="Confirmar contraseña"
                    type="password"
                    v-model="form.password_confirmation"
                    :errors="form.errors.password_confirmation"
                    placeholder="Repite la contraseña"
                />
            </div>

            <div class="flex gap-3 border-t border-border pt-6">
                <Button
                    type="submit"
                    :disabled="form.processing"
                    :loading="form.processing"
                >
                    Guardar Cambios
                </Button>
                <Link
                    href="/usuarios"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-muted px-4 py-2 text-foreground transition-colors hover:bg-border"
                >
                    Cancelar
                </Link>
            </div>
        </form>
    </div>
</template>
