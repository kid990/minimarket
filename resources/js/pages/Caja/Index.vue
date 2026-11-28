<script setup lang="ts">
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Wallet } from '@lucide/vue';

interface Sesion {
    id: number;
    monto_inicial: number;
    abierta_en: string | null;
}

interface Resumen {
    total_ventas: number;
    cantidad_ventas: number;
    por_metodo: Record<string, { total: number; cantidad: number }>;
    total_efectivo: number;
    devoluciones_efectivo: number;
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
    sesion: Sesion | null;
    resumen: Resumen | null;
    historial: Cierre[];
}

const props = defineProps<Props>();

const abrirForm = useForm({
    monto_inicial: 0,
    notas: '',
});

const cerrarForm = useForm({
    monto_contado: 0,
    notas: '',
});

const metodos = [
    { key: 'efectivo', label: 'Efectivo' },
    { key: 'yape', label: 'Yape' },
    { key: 'plin', label: 'Plin' },
    { key: 'tarjeta', label: 'Tarjeta' },
];

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const formatDateTime = (value: string | null) =>
    value ? new Date(value).toLocaleString('es-PE') : '—';

const diferencia = computed(() => {
    if (!props.resumen) {
        return 0;
    }

    return Number(
        (
            Number(cerrarForm.monto_contado || 0) -
            props.resumen.esperado_efectivo
        ).toFixed(2),
    );
});

const abrirCaja = () => {
    abrirForm.post('/caja/abrir', {
        preserveScroll: true,
        onSuccess: () => abrirForm.reset(),
    });
};

const cerrarCaja = () => {
    cerrarForm.post('/caja/cerrar', {
        preserveScroll: true,
    });
};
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
                    Apertura y cierre de tu caja
                </p>
            </div>
        </div>

        <div
            v-if="!sesion"
            class="max-w-md rounded-xl border border-border bg-card p-6"
        >
            <h2 class="text-lg font-semibold text-foreground">Abrir caja</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Registra el efectivo inicial para comenzar a vender.
            </p>
            <form class="mt-4 space-y-3" @submit.prevent="abrirCaja">
                <div>
                    <label class="block text-sm font-medium text-foreground/80">
                        Efectivo inicial
                    </label>
                    <input
                        v-model.number="abrirForm.monto_inicial"
                        type="number"
                        step="0.01"
                        min="0"
                        class="mt-1 w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground"
                    />
                    <p
                        v-if="abrirForm.errors.monto_inicial"
                        class="mt-1 text-xs text-danger"
                    >
                        {{ abrirForm.errors.monto_inicial }}
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-foreground/80">
                        Notas (opcional)
                    </label>
                    <textarea
                        v-model="abrirForm.notas"
                        rows="2"
                        class="mt-1 w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground"
                    ></textarea>
                </div>
                <button
                    type="submit"
                    :disabled="abrirForm.processing"
                    class="w-full rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                >
                    Abrir caja
                </button>
            </form>
        </div>

        <template v-else>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-sm text-muted-foreground">
                        Efectivo inicial
                    </p>
                    <p
                        class="mt-1 font-mono text-xl font-semibold text-foreground"
                    >
                        {{ formatCurrency(sesion.monto_inicial) }}
                    </p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Ventas</p>
                    <p
                        class="mt-1 font-mono text-xl font-semibold text-foreground"
                    >
                        {{ formatCurrency(resumen?.total_ventas ?? 0) }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ resumen?.cantidad_ventas ?? 0 }} ventas
                    </p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-sm text-muted-foreground">
                        Efectivo esperado
                    </p>
                    <p
                        class="mt-1 font-mono text-xl font-semibold text-foreground"
                    >
                        {{ formatCurrency(resumen?.esperado_efectivo ?? 0) }}
                    </p>
                </div>
                <div class="rounded-xl border border-border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Abierta</p>
                    <p class="mt-1 text-sm font-medium text-foreground">
                        {{ formatDateTime(sesion.abierta_en) }}
                    </p>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                <div class="rounded-xl border border-border bg-card p-4">
                    <h2 class="font-semibold text-foreground">
                        Ventas por método
                    </h2>
                    <table class="mt-3 w-full text-sm">
                        <thead>
                            <tr
                                class="border-b border-border text-left text-muted-foreground"
                            >
                                <th class="py-2">Método</th>
                                <th class="py-2 text-right">Cantidad</th>
                                <th class="py-2 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="metodo in metodos"
                                :key="metodo.key"
                                class="border-b border-border/60"
                            >
                                <td class="py-2">{{ metodo.label }}</td>
                                <td class="py-2 text-right">
                                    {{
                                        resumen?.por_metodo[metodo.key]
                                            ?.cantidad ?? 0
                                    }}
                                </td>
                                <td class="py-2 text-right font-mono">
                                    {{
                                        formatCurrency(
                                            resumen?.por_metodo[metodo.key]
                                                ?.total ?? 0,
                                        )
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="mt-3 flex justify-between text-sm">
                        <span class="text-muted-foreground"
                            >Devoluciones en efectivo</span
                        >
                        <span class="font-mono text-foreground">
                            {{
                                formatCurrency(
                                    resumen?.devoluciones_efectivo ?? 0,
                                )
                            }}
                        </span>
                    </div>
                </div>

                <div class="rounded-xl border border-border bg-card p-4">
                    <h2 class="font-semibold text-foreground">Cerrar caja</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Cuenta el efectivo físico e ingrésalo.
                    </p>
                    <form class="mt-3 space-y-3" @submit.prevent="cerrarCaja">
                        <div>
                            <label
                                class="block text-sm font-medium text-foreground/80"
                            >
                                Efectivo contado
                            </label>
                            <input
                                v-model.number="cerrarForm.monto_contado"
                                type="number"
                                step="0.01"
                                min="0"
                                class="mt-1 w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground"
                            />
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-muted-foreground"
                                >Diferencia</span
                            >
                            <span
                                :class="[
                                    'font-mono font-semibold',
                                    diferencia === 0
                                        ? 'text-success'
                                        : diferencia > 0
                                          ? 'text-success'
                                          : 'text-danger',
                                ]"
                            >
                                {{ formatCurrency(diferencia) }}
                            </span>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-medium text-foreground/80"
                            >
                                Notas (opcional)
                            </label>
                            <textarea
                                v-model="cerrarForm.notas"
                                rows="2"
                                class="mt-1 w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground"
                            ></textarea>
                        </div>
                        <button
                            type="submit"
                            :disabled="cerrarForm.processing"
                            class="w-full rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                        >
                            Cerrar caja
                        </button>
                    </form>
                </div>
            </div>
        </template>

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
                                    cierre.diferencia === 0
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
