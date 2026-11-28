<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Plus, Edit2, Trash2, AlertCircle } from '@lucide/vue';
import { toast } from 'vue-sonner';

interface UserRecord {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'cajero';
    created_at: string;
}

interface Props {
    users: {
        data: UserRecord[];
    };
}

defineProps<Props>();
const page = usePage();
const flash = computed(
    () => page.props.flash as { success?: string; error?: string },
);

const handleDelete = (user: UserRecord) => {
    if (confirm(`¿Eliminar al usuario ${user.name}?`)) {
        router.delete(`/usuarios/${user.id}`, {
            onSuccess: () => toast.success('Usuario eliminado correctamente'),
            onError: () => toast.error('No se pudo eliminar el usuario'),
        });
    }
};

const roleLabel = (role: string) =>
    role === 'admin' ? 'Administrador' : 'Cajero';
</script>

<template>
    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <div
            class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Usuarios
                </h1>
                <p class="mt-1 text-muted-foreground">
                    Administra quién puede entrar al sistema y con qué rol
                </p>
            </div>
            <Link
                href="/usuarios/create"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground transition-colors hover:bg-primary/90"
            >
                <Plus class="h-5 w-5" />
                <span>Nuevo Usuario</span>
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
            v-if="users.data.length === 0"
            class="rounded-xl border border-border bg-muted/50 p-8 text-center"
        >
            <AlertCircle class="mx-auto h-12 w-12 text-muted-foreground" />
            <h3 class="mt-2 text-lg font-medium text-foreground">
                No hay usuarios
            </h3>
            <p class="mt-1 text-muted-foreground">
                Comienza creando el primer usuario de tu tienda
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
                                Nombre
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Email
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Rol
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
                            v-for="user in users.data"
                            :key="user.id"
                            class="transition-colors hover:bg-muted/50"
                        >
                            <td class="px-6 py-4">
                                <div
                                    class="text-sm font-medium text-foreground"
                                >
                                    {{ user.name }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-muted-foreground">
                                    {{ user.email }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                        user.role === 'admin'
                                            ? 'bg-primary/10 text-primary'
                                            : 'bg-muted text-foreground/80',
                                    ]"
                                >
                                    {{ roleLabel(user.role) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div
                                    class="flex items-center justify-end gap-2"
                                >
                                    <Link
                                        :href="`/usuarios/${user.id}/edit`"
                                        class="inline-flex items-center gap-1 rounded px-2 py-1 text-muted-foreground transition-colors hover:bg-muted"
                                    >
                                        <Edit2 class="h-4 w-4" />
                                    </Link>
                                    <button
                                        @click="handleDelete(user)"
                                        class="inline-flex items-center gap-1 rounded px-2 py-1 text-danger transition-colors hover:bg-danger/10"
                                    >
                                        <Trash2 class="h-4 w-4" />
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
