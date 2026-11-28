<script setup lang="ts">
import { computed, ref } from 'vue';
import { Search, Users } from '@lucide/vue';
import type { Customer, PaginationMeta } from '@/types';

interface Props {
    customers: {
        data: Customer[];
        meta: PaginationMeta;
    };
}

const props = defineProps<Props>();
const searchQuery = ref('');

const filteredCustomers = computed(() => {
    if (!searchQuery.value) return props.customers.data;

    const query = searchQuery.value.toLowerCase();

    return props.customers.data.filter(
        (customer) =>
            customer.full_name.toLowerCase().includes(query) ||
            (customer.email ?? '').toLowerCase().includes(query) ||
            (customer.identification_number ?? '').includes(query),
    );
});
</script>

<template>
    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-foreground">
                Clientes
            </h1>
            <p class="mt-1 text-muted-foreground">
                Se crean automáticamente al registrar ventas con DNI o RUC.
            </p>
        </div>

        <div class="relative">
            <Search
                class="absolute top-1/2 left-3 h-5 w-5 -translate-y-1/2 text-muted-foreground"
            />
            <input
                v-model="searchQuery"
                type="text"
                placeholder="Buscar por nombre, documento o email..."
                class="w-full rounded-lg border border-input bg-card py-2 pr-4 pl-10 text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
            />
        </div>

        <div
            v-if="filteredCustomers.length === 0"
            class="rounded-xl border border-border bg-muted/50 p-8 text-center"
        >
            <Users class="mx-auto h-12 w-12 text-muted-foreground" />
            <h3 class="mt-2 text-lg font-medium text-foreground">
                No hay clientes
            </h3>
            <p class="mt-1 text-muted-foreground">
                {{
                    searchQuery
                        ? 'No se encontraron clientes que coincidan con tu búsqueda'
                        : 'Los clientes aparecerán aquí cuando vendas con DNI o RUC'
                }}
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
                                Cliente
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Documento
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Email
                            </th>
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Dirección
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="customer in filteredCustomers"
                            :key="customer.id"
                            class="transition-colors hover:bg-muted/50"
                        >
                            <td class="px-6 py-4">
                                <div
                                    class="text-sm font-medium text-foreground"
                                >
                                    {{ customer.full_name }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-muted-foreground">
                                    {{ customer.identification_number || '—' }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-muted-foreground">
                                    {{ customer.email || '—' }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-muted-foreground">
                                    {{ customer.address || '—' }}
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
