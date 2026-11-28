<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { toast } from 'vue-sonner';
import Button from '@/components/Button.vue';
import FormField from '@/components/FormField.vue';

const form = useForm({
    name: '',
    email: '',
    phone: '',
    address: '',
    max_cashiers: 5,
    admin_name: '',
    admin_email: '',
    admin_password: '',
    admin_password_confirmation: '',
});

const submit = () => {
    form.post('/tiendas', {
        onSuccess: () => toast.success('Tienda creada correctamente'),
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
                    Nueva Tienda
                </h1>
                <p class="text-muted-foreground">
                    La tienda se crea junto con su usuario administrador
                </p>
            </div>
        </div>

        <form
            @submit.prevent="submit"
            class="space-y-6 rounded-xl border border-border bg-card p-6"
        >
            <h2 class="text-lg font-semibold text-foreground">Tienda</h2>

            <FormField
                label="Nombre"
                type="text"
                v-model="form.name"
                :errors="form.errors.name"
                placeholder="Minimarket El Sol"
                required
            />

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <FormField
                    label="Email"
                    type="email"
                    v-model="form.email"
                    :errors="form.errors.email"
                    placeholder="tienda@ejemplo.com"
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
                placeholder="5"
                required
            />

            <div
                class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
            >
                <h2 class="text-lg font-semibold text-foreground">
                    Administrador de la tienda
                </h2>

                <FormField
                    label="Nombre"
                    type="text"
                    v-model="form.admin_name"
                    :errors="form.errors.admin_name"
                    placeholder="Ana Admin"
                    required
                />

                <FormField
                    label="Email"
                    type="email"
                    v-model="form.admin_email"
                    :errors="form.errors.admin_email"
                    placeholder="admin@mitienda.com"
                    required
                />

                <div class="grid grid-cols-2 gap-4">
                    <FormField
                        label="Contraseña"
                        type="password"
                        v-model="form.admin_password"
                        :errors="form.errors.admin_password"
                        placeholder="Mínimo 8 caracteres"
                        required
                    />
                    <FormField
                        label="Confirmar contraseña"
                        type="password"
                        v-model="form.admin_password_confirmation"
                        :errors="form.errors.admin_password_confirmation"
                        placeholder="Repite la contraseña"
                        required
                    />
                </div>
            </div>

            <div class="flex gap-3 border-t border-border pt-6">
                <Button
                    type="submit"
                    :disabled="form.processing"
                    :loading="form.processing"
                >
                    Crear Tienda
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
