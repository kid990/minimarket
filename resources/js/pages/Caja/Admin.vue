<script setup lang="ts">
import { computed } from 'vue';
import { Wallet } from '@lucide/vue';

interface Abierta {
    id: number;
    cajero: string;
    monto_inicial: number;
    abierta_en: string | null;
    total_ventas: number;
    cantidad_ventas: number;
    esperado_efectivo: number;
}

interface Cierre {
    id: number;
    cajero: string;
    monto_inicial: number;
    monto_esperado_efectivo: number;
    monto_contado: number;
    diferencia: number;
    abierta_en: string | null;
    cerrada_en: string | null;
}

interface Props {
    abiertas: Abierta[];
    historial: Cierre[];
}

const props = defineProps<Props>();

const totalCajasAbiertas = computed(() => props.abiertas.length);

const totalInicial = computed(() =>
    props.abiertas.reduce((sum, caja) => sum + caja.monto_inicial, 0),
);

const totalVentas = computed(() =>
    props.abiertas.reduce((sum, caja) => sum + caja.total_ventas, 0),
);

const totalCantidadVentas = computed(() =>
    props.abiertas.reduce((sum, caja) => sum + caja.cantidad_ventas, 0),
);

const totalEsperado = computed(() =>
    props.abiertas.reduce((sum, caja) => sum + caja.esperado_efectivo, 0),
);

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const formatDateTime = (value: string | null) =>
    value ? new Date(value).toLocaleString('es-PE') : '—';
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
        <div class="flex items-center gap-3">
            <div class="rounded-lg bg-primary/10 p-2 text-primary">
                <Wallet class="h-6 w-6" />
            </div>
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Caja
                </h1>
                <p class="text-muted-foreground">
                    Supervisión de cajas por cajero
                </p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-border bg-card p-4">
                <p class="text-sm text-muted-foreground">Cajas abiertas</p>
                <p class="mt-1 font-mono text-xl font-semibold text-foreground">
                    {{ totalCajasAbiertas }}
                </p>
            </div>
            <div class="rounded-xl border border-border bg-card p-4">
                <p class="text-sm text-muted-foreground">Efectivo inicial</p>
                <p class="mt-1 font-mono text-xl font-semibold text-foreground">
                    {{ formatCurrency(totalInicial) }}
                </p>
            </div>
            <div class="rounded-xl border border-border bg-card p-4">
                <p class="text-sm text-muted-foreground">Ventas</p>
                <p class="mt-1 font-mono text-xl font-semibold text-foreground">
                    {{ formatCurrency(totalVentas) }}
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ totalCantidadVentas }} ventas
                </p>
            </div>
            <div class="rounded-xl border border-border bg-card p-4">
                <p class="text-sm text-muted-foreground">Efectivo esperado</p>
                <p class="mt-1 font-mono text-xl font-semibold text-foreground">
                    {{ formatCurrency(totalEsperado) }}
                </p>
            </div>
        </div>

        <div class="rounded-xl border border-border bg-card">
            <div class="border-b border-border px-4 py-3">
                <h2 class="font-semibold text-foreground">Cajas abiertas</h2>
            </div>
            <div
                v-if="abiertas.length === 0"
                class="p-4 text-sm text-muted-foreground"
            >
                No hay cajas abiertas.
            </div>
            <div v-else class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr
                            class="border-b border-border bg-muted/50 text-left text-muted-foreground"
                        >
                            <th class="px-4 py-2">Cajero</th>
                            <th class="px-4 py-2 text-right">Inicial</th>
                            <th class="px-4 py-2 text-right">Ventas</th>
                            <th class="px-4 py-2 text-right">Esperado</th>
                            <th class="px-4 py-2">Abierta</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="abierta in abiertas"
                            :key="abierta.id"
                            class="border-b border-border/60"
                        >
                            <td class="px-4 py-2 font-medium text-foreground">
                                {{ abierta.cajero }}
                            </td>
                            <td class="px-4 py-2 text-right font-mono">
                                {{ formatCurrency(abierta.monto_inicial) }}
                            </td>
                            <td class="px-4 py-2 text-right font-mono">
                                {{ formatCurrency(abierta.total_ventas) }}
                                <span class="text-xs text-muted-foreground"
                                    >({{ abierta.cantidad_ventas }})</span
                                >
                            </td>
                            <td class="px-4 py-2 text-right font-mono">
                                {{ formatCurrency(abierta.esperado_efectivo) }}
                            </td>
                            <td class="px-4 py-2 text-muted-foreground">
                                {{ formatDateTime(abierta.abierta_en) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-border bg-card">
            <div class="border-b border-border px-4 py-3">
                <h2 class="font-semibold text-foreground">Últimos cierres</h2>
            </div>
            <div
                v-if="historial.length === 0"
                class="p-4 text-sm text-muted-foreground"
            >
                Aún no hay cierres.
            </div>
            <div v-else class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr
                            class="border-b border-border bg-muted/50 text-left text-muted-foreground"
                        >
                            <th class="px-4 py-2">Cierre</th>
                            <th class="px-4 py-2">Cajero</th>
                            <th class="px-4 py-2 text-right">Inicial</th>
                            <th class="px-4 py-2 text-right">Esperado</th>
                            <th class="px-4 py-2 text-right">Contado</th>
                            <th class="px-4 py-2 text-right">Diferencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="cierre in historial"
                            :key="cierre.id"
                            class="border-b border-border/60"
                        >
                            <td class="px-4 py-2">
                                {{ formatDateTime(cierre.cerrada_en) }}
                            </td>
                            <td class="px-4 py-2 font-medium text-foreground">
                                {{ cierre.cajero }}
                            </td>
                            <td class="px-4 py-2 text-right font-mono">
                                {{ formatCurrency(cierre.monto_inicial) }}
                            </td>
                            <td class="px-4 py-2 text-right font-mono">
                                {{
                                    formatCurrency(
                                        cierre.monto_esperado_efectivo,
                                    )
                                }}
                            </td>
                            <td class="px-4 py-2 text-right font-mono">
                                {{ formatCurrency(cierre.monto_contado) }}
                            </td>
                            <td
                                :class="[
                                    'px-4 py-2 text-right font-mono font-semibold',
                                    cierre.diferencia >= 0
                                        ? 'text-success'
                                        : 'text-danger',
                                ]"
                            >
                                {{ formatCurrency(cierre.diferencia) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
