<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Edit2, ScanBarcode, Store } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

interface Stats {
    today_total: number;
    today_count: number;
    month_total: number;
    month_count: number;
    products_count: number;
    low_stock_count: number;
    pending_count: number;
    customers_count: number;
}

interface RecentSale {
    id: number;
    invoice_number: string;
    customer: string;
    status: string;
    invoice_date: string;
    total: number;
}

interface LowStockProduct {
    id: number;
    name: string;
    stock: number;
    min_stock: number;
}

interface TopProduct {
    name: string;
    quantity: number;
    total: number;
}

interface PlatformStore {
    id: number;
    name: string;
    is_active: boolean;
    max_cashiers: number;
    cashiers_count: number;
    users_count: number;
}

interface PlatformStats {
    stores_total: number;
    stores_active: number;
    users_total: number;
    cashiers_total: number;
    cashier_limit_total: number;
    month_total: number;
    month_count: number;
    stores: PlatformStore[];
}

interface Props {
    stats: Stats;
    recentSales: RecentSale[];
    lowStockProducts: LowStockProduct[];
    topProducts: TopProduct[];
    platform?: PlatformStats;
}

const { stats, recentSales, lowStockProducts, topProducts, platform } =
    defineProps<Props>();

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);

const formatDate = (date: string) => new Date(date).toLocaleDateString('es-PE');

const getStatusLabel = (status: string) => {
    const labels: Record<string, string> = {
        draft: 'Borrador',
        pending: 'Pendiente',
        paid: 'Pagada',
        cancelled: 'Cancelada',
    };
    return labels[status] || status;
};

const getStatusVariant = (status: string) => {
    const variants: Record<string, 'secondary' | 'outline' | 'destructive'> = {
        draft: 'outline',
        pending: 'outline',
        paid: 'secondary',
        cancelled: 'destructive',
    };
    return variants[status] || 'outline';
};
</script>

<template>
    <Head title="Dashboard" />

    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <!-- Panel de plataforma (superadmin) -->
        <template v-if="platform">
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">
                        Dashboard
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        Resumen de la plataforma
                    </p>
                </div>
                <Button as-child>
                    <Link href="/tiendas">
                        <Store class="h-4 w-4" />
                        Administrar tiendas
                    </Link>
                </Button>
            </div>

            <div class="grid auto-rows-min gap-4 md:grid-cols-3">
                <Card>
                    <CardHeader>
                        <CardDescription>Tiendas activas</CardDescription>
                        <CardTitle class="font-mono text-2xl font-semibold">
                            {{ platform.stores_active }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-muted-foreground">
                        de {{ platform.stores_total }} en total
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardDescription>Usuarios</CardDescription>
                        <CardTitle class="font-mono text-2xl font-semibold">
                            {{ platform.users_total }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-muted-foreground">
                        {{ platform.cashiers_total }} cajeros en
                        {{ platform.stores_active }} tiendas activas
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardDescription>Ventas del mes</CardDescription>
                        <CardTitle class="font-mono text-2xl font-semibold">
                            {{ formatCurrency(platform.month_total) }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-muted-foreground">
                        {{ platform.month_count }} facturas
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0"
                >
                    <div>
                        <CardTitle>Tiendas</CardTitle>
                        <CardDescription>
                            {{ platform.cashiers_total }} de
                            {{ platform.cashier_limit_total }} cajeros usados en
                            total
                        </CardDescription>
                    </div>
                    <Link
                        href="/tiendas"
                        class="text-sm font-medium text-primary hover:underline"
                    >
                        Ver todas
                    </Link>
                </CardHeader>

                <CardContent class="p-0">
                    <p
                        v-if="platform.stores.length === 0"
                        class="p-6 text-sm text-muted-foreground"
                    >
                        Todavía no hay tiendas registradas.
                    </p>

                    <div v-else class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-y border-border bg-muted/50">
                                    <th
                                        class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Tienda
                                    </th>
                                    <th
                                        class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Estado
                                    </th>
                                    <th
                                        class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Cajeros
                                    </th>
                                    <th
                                        class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Usuarios
                                    </th>
                                    <th
                                        class="px-4 py-2 text-right text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Acciones
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr
                                    v-for="store in platform.stores"
                                    :key="store.id"
                                    class="hover:bg-muted/50"
                                >
                                    <td class="px-4 py-3 text-sm font-medium">
                                        {{ store.name }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <Badge
                                            :variant="
                                                store.is_active
                                                    ? 'secondary'
                                                    : 'destructive'
                                            "
                                        >
                                            {{
                                                store.is_active
                                                    ? 'Activa'
                                                    : 'Inactiva'
                                            }}
                                        </Badge>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        {{ store.cashiers_count }} /
                                        {{ store.max_cashiers }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        {{ store.users_count }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm">
                                        <Link
                                            :href="`/tiendas/${store.id}/edit`"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted"
                                            title="Editar tienda"
                                        >
                                            <Edit2 class="h-4 w-4" />
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </template>

        <!-- Panel de tienda (admin y cajero) -->
        <template v-else>
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">
                        Dashboard
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        Resumen de la actividad de tu tienda
                    </p>
                </div>
                <Button as-child>
                    <Link href="/punto-de-venta">
                        <ScanBarcode class="h-4 w-4" />
                        Abrir punto de venta
                    </Link>
                </Button>
            </div>

            <div class="grid auto-rows-min gap-4 md:grid-cols-2 xl:grid-cols-4">
                <Card>
                    <CardHeader>
                        <CardDescription>Ventas de hoy</CardDescription>
                        <CardTitle class="font-mono text-2xl font-semibold">
                            {{ formatCurrency(stats.today_total) }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-muted-foreground">
                        {{ stats.today_count }} facturas
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardDescription>Ventas del mes</CardDescription>
                        <CardTitle class="font-mono text-2xl font-semibold">
                            {{ formatCurrency(stats.month_total) }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-muted-foreground">
                        {{ stats.month_count }} facturas
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardDescription>Productos</CardDescription>
                        <CardTitle class="font-mono text-2xl font-semibold">
                            {{ stats.products_count }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-muted-foreground">
                        {{ stats.low_stock_count }} con stock bajo
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardDescription>Pendientes</CardDescription>
                        <CardTitle class="font-mono text-2xl font-semibold">
                            {{ stats.pending_count }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm text-muted-foreground">
                        {{ stats.customers_count }} clientes registrados
                    </CardContent>
                </Card>
            </div>

            <div class="grid gap-4 lg:grid-cols-3">
                <Card class="lg:col-span-2">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0"
                    >
                        <CardTitle>Últimas ventas</CardTitle>
                        <Link
                            href="/ventas"
                            class="text-sm font-medium text-primary hover:underline"
                        >
                            Ver todas
                        </Link>
                    </CardHeader>

                    <CardContent class="p-0">
                        <p
                            v-if="recentSales.length === 0"
                            class="p-6 text-sm text-muted-foreground"
                        >
                            Todavía no hay ventas registradas.
                        </p>

                        <div v-else class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr
                                        class="border-y border-border bg-muted/50"
                                    >
                                        <th
                                            class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                        >
                                            Factura
                                        </th>
                                        <th
                                            class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                        >
                                            Cliente
                                        </th>
                                        <th
                                            class="px-4 py-2 text-left text-xs font-medium text-muted-foreground uppercase"
                                        >
                                            Estado
                                        </th>
                                        <th
                                            class="px-4 py-2 text-right text-xs font-medium text-muted-foreground uppercase"
                                        >
                                            Total
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border">
                                    <tr
                                        v-for="sale in recentSales"
                                        :key="sale.id"
                                        class="hover:bg-muted/50"
                                    >
                                        <td class="px-4 py-3 text-sm">
                                            <Link
                                                :href="`/ventas/${sale.id}`"
                                                class="font-medium text-primary hover:underline"
                                            >
                                                {{ sale.invoice_number }}
                                            </Link>
                                            <div
                                                class="text-xs text-muted-foreground"
                                            >
                                                {{
                                                    formatDate(
                                                        sale.invoice_date,
                                                    )
                                                }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            {{ sale.customer }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <Badge
                                                :variant="
                                                    getStatusVariant(
                                                        sale.status,
                                                    )
                                                "
                                            >
                                                {{
                                                    getStatusLabel(sale.status)
                                                }}
                                            </Badge>
                                        </td>
                                        <td
                                            class="px-4 py-3 text-right text-sm font-medium"
                                        >
                                            {{ formatCurrency(sale.total) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Más vendidos del mes</CardTitle>
                    </CardHeader>
                    <CardContent class="p-0">
                        <p
                            v-if="topProducts.length === 0"
                            class="p-6 text-sm text-muted-foreground"
                        >
                            Sin ventas este mes.
                        </p>
                        <ul v-else class="divide-y divide-border">
                            <li
                                v-for="product in topProducts"
                                :key="product.name"
                                class="flex items-center justify-between px-4 py-3 text-sm"
                            >
                                <span class="truncate">{{ product.name }}</span>
                                <span class="ml-2 shrink-0 font-medium">
                                    {{ product.quantity }} u.
                                </span>
                            </li>
                        </ul>
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Productos con stock bajo</CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <p
                        v-if="lowStockProducts.length === 0"
                        class="p-6 text-sm text-muted-foreground"
                    >
                        Todos los productos tienen stock suficiente.
                    </p>
                    <ul v-else class="divide-y divide-border">
                        <li
                            v-for="product in lowStockProducts"
                            :key="product.id"
                            class="flex items-center justify-between px-4 py-3 text-sm"
                        >
                            <span>{{ product.name }}</span>
                            <span class="text-muted-foreground">
                                {{ product.stock }} / mín.
                                {{ product.min_stock }}
                            </span>
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </template>
    </div>
</template>
