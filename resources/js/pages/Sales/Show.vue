<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Edit2, ExternalLink, Send } from '@lucide/vue';
import ProductThumb from '@/components/ProductThumb.vue';
import { toast } from 'vue-sonner';
import type { Sale } from '@/types';

interface Props {
    sale: Sale;
}

const props = defineProps<Props>();
const emitProcessing = ref(false);

const sunatHint = computed(() => {
    const description = (props.sale.sunat_description || '').toLowerCase();

    if (description.includes('baja de oficio')) {
        return 'El RUC del emisor está BAJA DE OFICIO en SUNAT. Regúlalo en SUNAT o usa una cuenta Nubefact válida.';
    }

    if (description.includes('serie')) {
        const series = props.sale.document_series;
        const label = series
            ? `La serie ${series}`
            : 'La serie del comprobante';

        return `${label} no está habilitada en la cuenta Nubefact. Usa una serie existente (por defecto BBB1 para boletas y FFF1 para facturas) o créala en Configuración → Locales y series.`;
    }

    return null;
});

const emitDocument = () => {
    emitProcessing.value = true;

    router.post(
        `/ventas/${props.sale.id}/emit`,
        {},
        {
            onSuccess: (page) => {
                const flash = page.props.flash as
                    | { success?: string; error?: string }
                    | undefined;

                if (flash?.error) {
                    toast.error(flash.error);
                } else {
                    toast.success(
                        flash?.success ?? 'Comprobante enviado a SUNAT',
                    );
                }
            },
            onError: () => toast.error('No se pudo emitir el comprobante'),
            onFinish: () => {
                emitProcessing.value = false;
            },
        },
    );
};

const getSunatBadgeClass = (status?: string | null) => {
    const classes: Record<string, string> = {
        accepted: 'bg-success/10 text-success',
        generated: 'bg-warning/10 text-warning',
        pending: 'bg-warning/10 text-warning',
        rejected: 'bg-danger/10 text-danger',
        error: 'bg-danger/10 text-danger',
    };
    return classes[status ?? ''] || 'bg-muted/50 text-foreground/80';
};

const getStatusLabel = (status: string) => {
    const labels: Record<string, string> = {
        draft: 'Borrador',
        pending: 'Pendiente',
        paid: 'Pagada',
        cancelled: 'Cancelada',
    };
    return labels[status] || status;
};

const getStatusBadgeClass = (status: string) => {
    const classes: Record<string, string> = {
        draft: 'bg-muted/50 text-foreground/80',
        pending: 'bg-warning/10 text-warning',
        paid: 'bg-success/10 text-success',
        cancelled: 'bg-danger/10 text-danger',
    };
    return classes[status] || 'bg-muted/50 text-foreground/80';
};

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);
};

const formatDate = (date?: string) => {
    return date ? new Date(date).toLocaleDateString('es-PE') : '—';
};
</script>

<template>
    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <!-- Header -->
        <div
            class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
            <div class="flex items-center gap-4">
                <Link
                    href="/ventas"
                    class="inline-flex items-center justify-center rounded-lg p-2 text-muted-foreground transition-colors hover:bg-muted"
                >
                    <ArrowLeft class="h-5 w-5" />
                </Link>
                <div>
                    <h1
                        class="text-2xl font-semibold tracking-tight text-foreground"
                    >
                        Factura {{ sale.invoice_number }}
                    </h1>
                    <div class="mt-1 flex items-center gap-2">
                        <span
                            :class="[
                                'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                getStatusBadgeClass(sale.status),
                            ]"
                        >
                            {{ getStatusLabel(sale.status) }}
                        </span>
                        <span class="text-muted-foreground">
                            {{ formatDate(sale.invoice_date) }}
                        </span>
                    </div>
                </div>
            </div>

            <Link
                :href="`/ventas/${sale.id}/edit`"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-primary-foreground transition-colors hover:bg-primary/90"
            >
                <Edit2 class="h-4 w-4" />
                <span>Editar</span>
            </Link>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Cliente -->
            <div class="rounded-xl border border-border bg-card p-6">
                <h2
                    class="text-sm font-semibold text-muted-foreground uppercase"
                >
                    Cliente
                </h2>
                <p class="mt-2 text-lg font-medium text-foreground">
                    {{ sale.customer.full_name }}
                </p>
                <dl class="mt-3 space-y-1 text-sm text-muted-foreground">
                    <div v-if="sale.customer.email">
                        {{ sale.customer.email }}
                    </div>
                    <div v-if="sale.customer.phone">
                        {{ sale.customer.phone }}
                    </div>
                    <div v-if="sale.customer.address">
                        {{ sale.customer.address }}
                    </div>
                    <div v-if="sale.customer.identification_number">
                        Doc: {{ sale.customer.identification_number }}
                    </div>
                </dl>
            </div>

            <!-- Fechas y referencia -->
            <div class="rounded-xl border border-border bg-card p-6">
                <h2
                    class="text-sm font-semibold text-muted-foreground uppercase"
                >
                    Fechas
                </h2>
                <dl class="mt-2 space-y-2 text-sm text-muted-foreground">
                    <div class="flex justify-between">
                        <dt>Vencimiento</dt>
                        <dd>{{ formatDate(sale.due_date) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt>Pago</dt>
                        <dd>{{ formatDate(sale.payment_date) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt>Referencia</dt>
                        <dd>{{ sale.reference_number || '—' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Totales -->
            <div class="rounded-xl border border-border bg-card p-6">
                <h2
                    class="text-sm font-semibold text-muted-foreground uppercase"
                >
                    Totales
                </h2>
                <dl class="mt-2 space-y-2 text-sm">
                    <div class="flex justify-between text-muted-foreground">
                        <dt>Subtotal</dt>
                        <dd>{{ formatCurrency(sale.subtotal) }}</dd>
                    </div>
                    <div class="flex justify-between text-muted-foreground">
                        <dt>IGV</dt>
                        <dd>{{ formatCurrency(sale.tax) }}</dd>
                    </div>
                    <div
                        class="flex justify-between border-t border-border pt-2 text-base font-semibold text-foreground"
                    >
                        <dt>Total</dt>
                        <dd>{{ formatCurrency(sale.total) }}</dd>
                    </div>
                    <div class="flex justify-between text-muted-foreground">
                        <dt>Pagado</dt>
                        <dd>{{ formatCurrency(sale.amount_paid) }}</dd>
                    </div>
                    <div class="flex justify-between text-muted-foreground">
                        <dt>Método de pago</dt>
                        <dd>{{ sale.payment_method_label || '—' }}</dd>
                    </div>
                    <div
                        v-if="(sale.change ?? 0) > 0"
                        class="flex justify-between text-muted-foreground"
                    >
                        <dt>Vuelto</dt>
                        <dd>{{ formatCurrency(sale.change ?? 0) }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Comprobante electrónico -->
        <div class="rounded-xl border border-border bg-card p-6">
            <div
                class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between"
            >
                <div>
                    <h2
                        class="text-sm font-semibold text-muted-foreground uppercase"
                    >
                        Comprobante electrónico
                    </h2>
                    <div
                        v-if="sale.document_label"
                        class="mt-2 flex flex-wrap items-center gap-2"
                    >
                        <span class="text-sm font-medium text-foreground">
                            {{ sale.document_label }}
                        </span>
                        <span
                            v-if="sale.sunat_status_label"
                            :class="[
                                'inline-flex rounded-full px-2 py-1 text-xs font-medium',
                                getSunatBadgeClass(sale.sunat_status),
                            ]"
                        >
                            {{ sale.sunat_status_label }}
                        </span>
                    </div>
                    <p v-else class="mt-2 text-sm text-muted-foreground">
                        Esta venta no tiene comprobante electrónico.
                    </p>
                    <p
                        v-if="sale.sunat_description"
                        class="mt-1 text-xs text-muted-foreground"
                    >
                        {{ sale.sunat_description }}
                    </p>
                    <p v-if="sunatHint" class="mt-1 text-xs text-warning">
                        {{ sunatHint }}
                    </p>
                    <p
                        v-if="sale.document_type && !sale.nubefact_configured"
                        class="mt-1 text-xs text-warning"
                    >
                        Nubefact no está configurado, no se puede emitir.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        v-if="sale.sunat_pdf_url"
                        :href="sale.sunat_pdf_url"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 rounded-lg border border-input px-3 py-1.5 text-sm text-foreground/80 hover:bg-muted/50"
                    >
                        <ExternalLink class="h-4 w-4" /> PDF
                    </a>
                    <a
                        v-if="sale.sunat_xml_url"
                        :href="sale.sunat_xml_url"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 rounded-lg border border-input px-3 py-1.5 text-sm text-foreground/80 hover:bg-muted/50"
                    >
                        <ExternalLink class="h-4 w-4" /> XML
                    </a>
                    <a
                        v-if="sale.sunat_cdr_url"
                        :href="sale.sunat_cdr_url"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 rounded-lg border border-input px-3 py-1.5 text-sm text-foreground/80 hover:bg-muted/50"
                    >
                        <ExternalLink class="h-4 w-4" /> CDR
                    </a>
                    <button
                        v-if="sale.can_emit"
                        type="button"
                        :disabled="emitProcessing"
                        @click="emitDocument"
                        class="inline-flex items-center gap-1 rounded-lg bg-primary px-3 py-1.5 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                    >
                        <Send class="h-4 w-4" />
                        {{
                            emitProcessing
                                ? 'Enviando...'
                                : 'Emitir comprobante'
                        }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Items -->
        <div class="overflow-hidden rounded-xl border border-border bg-card">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-border bg-muted/50">
                            <th
                                class="px-6 py-3 text-left text-sm font-semibold text-foreground"
                            >
                                Producto
                            </th>
                            <th
                                class="px-6 py-3 text-right text-sm font-semibold text-foreground"
                            >
                                Cantidad
                            </th>
                            <th
                                class="px-6 py-3 text-right text-sm font-semibold text-foreground"
                            >
                                Precio
                            </th>
                            <th
                                class="px-6 py-3 text-right text-sm font-semibold text-foreground"
                            >
                                Total
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="item in sale.items"
                            :key="item.id"
                            class="transition-colors hover:bg-muted/50"
                        >
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <ProductThumb
                                        :src="
                                            item.product.thumbnail_url ||
                                            item.product.image_url
                                        "
                                        :alt="item.product.name"
                                        size="md"
                                    />
                                    <div>
                                        <div
                                            class="text-sm font-medium text-foreground"
                                        >
                                            {{ item.product.name }}
                                        </div>
                                        <div
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ item.product.sku }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td
                                class="px-6 py-4 text-right text-sm text-foreground"
                            >
                                {{ item.quantity }}
                            </td>
                            <td
                                class="px-6 py-4 text-right text-sm text-foreground"
                            >
                                {{ formatCurrency(item.unit_price) }}
                            </td>
                            <td
                                class="px-6 py-4 text-right text-sm font-medium text-foreground"
                            >
                                {{ formatCurrency(item.total) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Notas -->
        <div
            v-if="sale.notes"
            class="rounded-xl border border-border bg-card p-6"
        >
            <h2 class="text-sm font-semibold text-muted-foreground uppercase">
                Notas
            </h2>
            <p class="mt-2 text-sm whitespace-pre-line text-foreground/80">
                {{ sale.notes }}
            </p>
        </div>
    </div>
</template>
