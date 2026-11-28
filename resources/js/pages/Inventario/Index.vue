<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Boxes } from '@lucide/vue';
import { toast } from 'vue-sonner';

interface ProductoOption {
    id: number;
    name: string;
    sku?: string | null;
    barcode?: string | null;
    stock: number;
}

interface Movimiento {
    id: number;
    producto: { id: number | null; name: string | null; sku: string | null };
    tipo: string;
    direccion: 'entrada' | 'salida';
    cantidad: number;
    costo_unitario: number;
    motivo: string | null;
    notas: string | null;
    usuario: string | null;
    created_at: string | null;
}

interface Props {
    movimientos: {
        data: Movimiento[];
        last_page: number;
        current_page: number;
    };
    products: ProductoOption[];
    producto_id: number | null;
}

const props = defineProps<Props>();

const filtroProducto = ref<number | ''>(props.producto_id ?? '');
const tipo = ref<'entrada' | 'salida'>('entrada');
const productoId = ref<number | ''>(props.producto_id ?? '');
const cantidad = ref(1);
const motivo = ref('');
const processing = ref(false);

const submit = () => {
    if (!productoId.value || cantidad.value < 1 || motivo.value.trim() === '') {
        toast.error('Completa producto, cantidad y motivo.');
        return;
    }

    processing.value = true;

    router.post(
        tipo.value === 'entrada' ? '/inventario/entrada' : '/inventario/salida',
        {
            producto_id: Number(productoId.value),
            cantidad: Number(cantidad.value),
            motivo: motivo.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                motivo.value = '';
                cantidad.value = 1;
                toast.success('Movimiento registrado.');
            },
            onError: () => toast.error('No se pudo registrar el movimiento.'),
            onFinish: () => {
                processing.value = false;
            },
        },
    );
};

const filtrar = () => {
    router.get(
        '/inventario',
        filtroProducto.value ? { producto_id: filtroProducto.value } : {},
        { preserveState: true, preserveScroll: true },
    );
};

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const formatDate = (value: string | null) =>
    value ? new Date(value).toLocaleString('es-PE') : '—';

const tipoLabel = (movimiento: Movimiento) =>
    movimiento.tipo
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
        <div class="flex items-center gap-3">
            <div class="rounded-lg bg-primary/10 p-2 text-primary">
                <Boxes class="h-6 w-6" />
            </div>
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-foreground"
                >
                    Inventario
                </h1>
                <p class="text-muted-foreground">
                    Entradas, salidas y kardex por producto
                </p>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <div
                class="rounded-xl border border-border bg-card p-4 lg:col-span-1"
            >
                <h2 class="font-semibold text-foreground">
                    Registrar movimiento
                </h2>

                <form class="mt-3 space-y-3" @submit.prevent="submit">
                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                            >Producto</label
                        >
                        <select
                            v-model="productoId"
                            class="mt-1 w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground"
                        >
                            <option value="">Selecciona un producto</option>
                            <option
                                v-for="product in products"
                                :key="product.id"
                                :value="product.id"
                            >
                                {{ product.name }} · stock {{ product.stock }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                            >Tipo</label
                        >
                        <select
                            v-model="tipo"
                            class="mt-1 w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground"
                        >
                            <option value="entrada">Entrada</option>
                            <option value="salida">Salida / ajuste</option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                            >Cantidad</label
                        >
                        <input
                            v-model.number="cantidad"
                            type="number"
                            min="1"
                            class="mt-1 w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground"
                        />
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-foreground/80"
                            >Motivo *</label
                        >
                        <textarea
                            v-model="motivo"
                            rows="2"
                            placeholder="Stock inicial, conteo, merma..."
                            class="mt-1 w-full rounded-lg border border-input px-3 py-2 text-sm text-foreground"
                        ></textarea>
                    </div>

                    <button
                        type="submit"
                        :disabled="processing"
                        class="w-full rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                    >
                        Registrar
                        {{ tipo === 'entrada' ? 'entrada' : 'salida' }}
                    </button>
                </form>
            </div>

            <div class="rounded-xl border border-border bg-card lg:col-span-2">
                <div
                    class="flex flex-col gap-3 border-b border-border px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <h2 class="font-semibold text-foreground">Movimientos</h2>
                    <select
                        v-model="filtroProducto"
                        class="rounded-lg border border-input px-3 py-1.5 text-sm text-foreground"
                        @change="filtrar"
                    >
                        <option value="">Todos los productos</option>
                        <option
                            v-for="product in products"
                            :key="product.id"
                            :value="product.id"
                        >
                            {{ product.name }}
                        </option>
                    </select>
                </div>

                <div
                    v-if="movimientos.data.length === 0"
                    class="p-6 text-center text-sm text-muted-foreground"
                >
                    No hay movimientos todavía.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b border-border bg-muted/50 text-left text-muted-foreground"
                            >
                                <th class="px-4 py-2">Fecha</th>
                                <th class="px-4 py-2">Producto</th>
                                <th class="px-4 py-2">Movimiento</th>
                                <th class="px-4 py-2 text-right">Cantidad</th>
                                <th class="px-4 py-2 text-right">Costo</th>
                                <th class="px-4 py-2">Motivo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="movimiento in movimientos.data"
                                :key="movimiento.id"
                                class="border-b border-border/60"
                            >
                                <td class="px-4 py-2 text-muted-foreground">
                                    {{ formatDate(movimiento.created_at) }}
                                </td>
                                <td class="px-4 py-2">
                                    <div class="font-medium text-foreground">
                                        {{ movimiento.producto.name }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ movimiento.producto.sku }}
                                    </div>
                                </td>
                                <td class="px-4 py-2">
                                    <span
                                        :class="[
                                            'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                            movimiento.direccion === 'entrada'
                                                ? 'bg-success/10 text-success'
                                                : 'bg-danger/10 text-danger',
                                        ]"
                                    >
                                        {{ tipoLabel(movimiento) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2 text-right font-mono">
                                    {{
                                        movimiento.direccion === 'entrada'
                                            ? '+'
                                            : '-'
                                    }}{{ movimiento.cantidad }}
                                </td>
                                <td class="px-4 py-2 text-right font-mono">
                                    {{
                                        movimiento.costo_unitario
                                            ? formatCurrency(
                                                  movimiento.costo_unitario,
                                              )
                                            : '—'
                                    }}
                                </td>
                                <td class="px-4 py-2 text-muted-foreground">
                                    {{ movimiento.motivo || '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>
