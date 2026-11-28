<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { toast } from 'vue-sonner';
import Button from '@/components/Button.vue';
import FormField from '@/components/FormField.vue';

interface SupplierData {
    id: number;
    name: string;
    email: string;
    phone?: string;
    contact_person?: string;
    address?: string;
    tax_id?: string;
    payment_terms?: string;
    is_active: boolean;
}

interface Props {
    supplier: SupplierData;
}

const props = defineProps<Props>();

const form = useForm({
    name: props.supplier.name,
    email: props.supplier.email,
    phone: props.supplier.phone || '',
    contact_person: props.supplier.contact_person || '',
    address: props.supplier.address || '',
    tax_id: props.supplier.tax_id || '',
    payment_terms: props.supplier.payment_terms || '',
    is_active: props.supplier.is_active,
});

const submit = () => {
    form.put(`/proveedores/${props.supplier.id}`, {
        onSuccess: () => {
            toast.success('Proveedor actualizado correctamente');
        },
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
        <!-- Header -->
        <div class="mb-6 flex items-center gap-4">
            <Link
                href="/proveedores"
                class="rounded-lg p-2 transition-colors hover:bg-muted"
            >
                <ArrowLeft class="h-5 w-5 text-muted-foreground" />
            </Link>
            <div>
                <h1 class="text-2xl font-semibold text-foreground">
                    Editar Proveedor
                </h1>
                <p class="text-muted-foreground">{{ supplier.name }}</p>
            </div>
        </div>

        <!-- Form -->
        <form
            @submit.prevent="submit"
            class="space-y-6 rounded-xl border border-border bg-card p-6"
        >
            <!-- Name -->
            <FormField
                label="Nombre del Proveedor"
                type="text"
                v-model="form.name"
                :errors="form.errors.name"
                placeholder="Acme Corporation"
                required
            />

            <!-- Email -->
            <FormField
                label="Email"
                type="email"
                v-model="form.email"
                :errors="form.errors.email"
                placeholder="contacto@acme.com"
                required
            />

            <!-- Phone & Contact Person -->
            <div class="grid grid-cols-2 gap-4">
                <FormField
                    label="Teléfono"
                    type="tel"
                    v-model="form.phone"
                    :errors="form.errors.phone"
                    placeholder="+56 9 1234 5678"
                />
                <FormField
                    label="Persona Contacto"
                    type="text"
                    v-model="form.contact_person"
                    :errors="form.errors.contact_person"
                    placeholder="Juan García"
                />
            </div>

            <!-- Address -->
            <FormField
                label="Dirección"
                type="text"
                v-model="form.address"
                :errors="form.errors.address"
                placeholder="Calle Principal 123"
            />

            <!-- Tax ID & Payment Terms -->
            <div class="grid grid-cols-2 gap-4">
                <FormField
                    label="RUT/NIF"
                    type="text"
                    v-model="form.tax_id"
                    :errors="form.errors.tax_id"
                    placeholder="12345678-9"
                />
                <FormField
                    label="Términos de Pago"
                    type="text"
                    v-model="form.payment_terms"
                    :errors="form.errors.payment_terms"
                    placeholder="NET 30"
                />
            </div>

            <!-- Active Status -->
            <div class="flex items-center gap-3">
                <input
                    type="checkbox"
                    id="is_active"
                    v-model="form.is_active"
                    class="rounded border-input"
                />
                <label
                    for="is_active"
                    class="text-sm font-medium text-foreground/80"
                >
                    Proveedor activo
                </label>
            </div>

            <!-- Actions -->
            <div class="flex gap-3 border-t border-border pt-6">
                <Button
                    type="submit"
                    :disabled="form.processing"
                    :loading="form.processing"
                >
                    Guardar Cambios
                </Button>
                <Link
                    href="/proveedores"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-muted px-4 py-2 text-foreground transition-colors hover:bg-border disabled:opacity-50"
                >
                    Cancelar
                </Link>
            </div>
        </form>
    </div>
</template>
