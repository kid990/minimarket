<script setup lang="ts">
import { computed } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { Plus, Edit2, Power, AlertCircle } from "@lucide/vue";
import { toast } from "vue-sonner";

interface StoreRecord {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    max_cashiers: number;
    cashiers_count: number;
    users_count: number;
}

interface Props {
    stores: {
        data: StoreRecord[];
    };
}

defineProps<Props>();
const page = usePage();
const flash = computed(
    () => page.props.flash as { success?: string; error?: string },
);

const deactivate = (store: StoreRecord) => {
    if (confirm(`¿Desactivar la tienda ${store.name}? Sus datos se conservan.`)) {
        router.delete(`/tiendas/${store.id}`, {
            onSuccess: () => toast.success("Tienda desactivada"),
            onError: () => toast.error("No se pudo desactivar la tienda"),
        });
    }
};
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
        <div
            class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-foreground">Tiendas</h1>
                <p class="mt-1 text-muted-foreground">
                    Crea tiendas y define cuántos cajeros puede tener cada
                    una
                </p>
            </div>
            <Link
                href="/tiendas/create"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground hover:bg-primary/90 transition-colors"
            >
                <Plus class="w-5 h-5" />
                <span>Nueva Tienda</span>
            </Link>
        </div>

        <div
            v-if="flash?.success"
            class="rounded-lg bg-success/10 p-4 text-success"
        >
            {{ flash.success }}
        </div>
        <div
            v-if="flash?.error"
            class="rounded-lg bg-danger/10 p-4 text-danger"
        >
            {{ flash.error }}
        </div>

        <div
            v-if="stores.data.length === 0"
            class="rounded-xl border border-border bg-muted/50 p-8 text-center"
        >
            <AlertCircle class="mx-auto h-12 w-12 text-muted-foreground" />
            <h3 class="mt-2 text-lg font-medium text-foreground">
                No hay tiendas
            </h3>
            <p class="mt-1 text-muted-foreground">
                Crea la primera tienda y su usuario administrador
            </p>
        </div>

        <div
            v-else
            class="overflow-hidden rounded-xl border border-border bg-card"
        >
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-border bg-muted/50">
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Tienda
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Contacto
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Cajeros
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Usuarios
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Estado
                            </th>
                            <th
                                class="px-6 py-3 text-right text-sm font-semibold text-foreground"
                            >
                                Acciones
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="store in stores.data"
                            :key="store.id"
                            class="hover:bg-muted/50 transition-colors"
                        >
                            <td class="px-6 py-4">
                                <div
                                    class="text-sm font-medium text-foreground"
                                >
                                    {{ store.name }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-muted-foreground">
                                    {{ store.email }}
                                </div>
                                <div
                                    v-if="store.phone"
                                    class="text-xs text-muted-foreground"
                                >
                                    {{ store.phone }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                        store.cashiers_count >=
                                        store.max_cashiers
                                            ? 'bg-warning/10 text-warning'
                                            : 'bg-muted text-foreground/80',
                                    ]"
                                >
                                    {{ store.cashiers_count }} /
                                    {{ store.max_cashiers }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-foreground/80">
                                    {{ store.users_count }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                        store.is_active
                                            ? 'bg-success/10 text-success'
                                            : 'bg-danger/10 text-danger',
                                    ]"
                                >
                                    {{
                                        store.is_active
                                            ? "Activa"
                                            : "Inactiva"
                                    }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div
                                    class="flex items-center justify-end gap-2"
                                >
                                    <Link
                                        :href="`/tiendas/${store.id}/edit`"
                                        class="inline-flex items-center gap-1 rounded px-2 py-1 text-muted-foreground hover:bg-muted transition-colors"
                                    >
                                        <Edit2 class="w-4 h-4" />
                                    </Link>
                                    <button
                                        v-if="store.is_active"
                                        @click="deactivate(store)"
                                        class="inline-flex items-center gap-1 rounded px-2 py-1 text-danger hover:bg-danger/10 transition-colors"
                                        title="Desactivar tienda"
                                    >
                                        <Power class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
