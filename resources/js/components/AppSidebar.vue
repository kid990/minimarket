<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    Box,
    Boxes,
    Briefcase,
    FileText,
    LayoutGrid,
    Package,
    RotateCcw,
    ScanBarcode,
    ShoppingCart,
    Store,
    UserCog,
    Users,
    Wallet,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types/navigation';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const isSuperAdmin = computed(
    () => page.props.auth.user?.role === 'superadmin',
);
const isAdmin = computed(() => page.props.auth.user?.role === 'admin');

const platformNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Tiendas',
        href: '/tiendas',
        icon: Store,
    },
];

const adminNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Punto de Venta',
        href: '/punto-de-venta',
        icon: ScanBarcode,
    },
    {
        title: 'Caja',
        href: '/caja',
        icon: Wallet,
    },
    {
        title: 'Ventas',
        href: '/ventas',
        icon: FileText,
    },
    {
        title: 'Devoluciones',
        href: '/devoluciones',
        icon: RotateCcw,
    },
    {
        title: 'Productos',
        href: '/productos',
        icon: Package,
    },
    {
        title: 'Inventario',
        href: '/inventario',
        icon: Boxes,
    },
    {
        title: 'Categorías',
        href: '/categorias',
        icon: Box,
    },
    {
        title: 'Compras',
        href: '/compras',
        icon: ShoppingCart,
    },
    {
        title: 'Proveedores',
        href: '/proveedores',
        icon: Briefcase,
    },
    {
        title: 'Clientes',
        href: '/clientes',
        icon: Users,
    },
    {
        title: 'Reportes',
        href: '/reportes',
        icon: BarChart3,
    },
    {
        title: 'Usuarios',
        href: '/usuarios',
        icon: UserCog,
    },
    {
        title: 'Mi Tienda',
        href: '/mi-tienda',
        icon: Store,
    },
];

const cashierNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Punto de Venta',
        href: '/punto-de-venta',
        icon: ScanBarcode,
    },
    {
        title: 'Caja',
        href: '/caja',
        icon: Wallet,
    },
    {
        title: 'Ventas',
        href: '/ventas',
        icon: FileText,
    },
    {
        title: 'Devoluciones',
        href: '/devoluciones',
        icon: RotateCcw,
    },
];

const mainNavItems = computed(() => {
    if (isSuperAdmin.value) {
        return platformNavItems;
    }

    return isAdmin.value ? adminNavItems : cashierNavItems;
});

const groupLabel = computed(() =>
    isSuperAdmin.value ? 'Plataforma' : 'Tienda',
);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" :label="groupLabel" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
