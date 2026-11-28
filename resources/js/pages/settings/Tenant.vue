<script setup lang="ts">
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';

interface TenantData {
    id: number;
    name: string;
    email: string;
    phone?: string;
    address?: string;
}

interface Props {
    tenant: TenantData;
}

const props = defineProps<Props>();

const form = reactive({
    name: props.tenant.name,
    email: props.tenant.email,
    phone: props.tenant.phone || '',
    address: props.tenant.address || '',
});

const errors = reactive<Record<string, string>>({});

const handleSubmit = () => {
    Object.keys(errors).forEach((key) => delete errors[key]);

    router.put('/mi-tienda', form, {
        preserveScroll: true,
        onError: (err) => {
            if (typeof err === 'object') {
                Object.assign(errors, err);
            }
            toast.error('Error al actualizar la tienda');
        },
        onSuccess: () => {
            toast.success('Datos de la tienda actualizados');
        },
    });
};

const getFieldError = (field: string) =>
    errors[field] ? errors[field][0] : null;
</script>

<template>
    <div
        class="flex h-full max-w-3xl flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-foreground">
                Mi Tienda
            </h1>
            <p class="mt-1 text-muted-foreground">
                Datos generales del negocio que aparecen en el sistema
            </p>
        </div>

        <div class="rounded-xl border border-border bg-card p-6">
            <form @submit.prevent="handleSubmit" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-foreground/80">
                        Nombre de la tienda *
                    </label>
                    <input
                        v-model="form.name"
                        type="text"
                        :class="[
                            'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                            getFieldError('name')
                                ? 'border-danger/30'
                                : 'border-input',
                        ]"
                    />
                    <p
                        v-if="getFieldError('name')"
                        class="mt-1 text-sm text-danger"
                    >
                        {{ getFieldError('name') }}
                    </p>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Correo *
                        </label>
                        <input
                            v-model="form.email"
                            type="email"
                            :class="[
                                'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                getFieldError('email')
                                    ? 'border-danger/30'
                                    : 'border-input',
                            ]"
                        />
                        <p
                            v-if="getFieldError('email')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('email') }}
                        </p>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                        >
                            Teléfono
                        </label>
                        <input
                            v-model="form.phone"
                            type="text"
                            :class="[
                                'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                                getFieldError('phone')
                                    ? 'border-danger/30'
                                    : 'border-input',
                            ]"
                        />
                        <p
                            v-if="getFieldError('phone')"
                            class="mt-1 text-sm text-danger"
                        >
                            {{ getFieldError('phone') }}
                        </p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-foreground/80">
                        Dirección
                    </label>
                    <input
                        v-model="form.address"
                        type="text"
                        :class="[
                            'mt-1 block w-full rounded-lg border px-4 py-2 text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none',
                            getFieldError('address')
                                ? 'border-danger/30'
                                : 'border-input',
                        ]"
                    />
                    <p
                        v-if="getFieldError('address')"
                        class="mt-1 text-sm text-danger"
                    >
                        {{ getFieldError('address') }}
                    </p>
                </div>

                <button
                    type="submit"
                    class="rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                >
                    Guardar Cambios
                </button>
            </form>
        </div>
    </div>
</template>
