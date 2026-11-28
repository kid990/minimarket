<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Menu,
    X,
    LogOut,
    Settings,
    Home,
    Box,
    Users,
    Briefcase,
    ShoppingCart,
    FileText,
    ScanBarcode,
    RotateCcw,
    BarChart3,
    Store,
} from '@lucide/vue';
import { Toaster } from 'vue-sonner';
import type { PageProps, User, Tenant } from '@/types';
import { ref } from 'vue';

const page = usePage<PageProps>();
const sidebarOpen = ref(false);

const user = computed(() => page.props.auth.user);
const tenant = computed(() => page.props.auth.tenant);
const flashMessage = computed(() => page.props.flash);
const isAdmin = computed(() => user.value?.role === 'admin');
const isSuperAdmin = computed(() => user.value?.role === 'superadmin');
</script>

<template>
    <div class="min-h-screen bg-background">
        <!-- Mobile sidebar toggle -->
        <button
            @click="sidebarOpen = !sidebarOpen"
            class="fixed top-4 left-4 z-50 rounded-lg bg-card p-2 shadow-lg md:hidden"
        >
            <Menu v-if="!sidebarOpen" class="h-6 w-6" />
            <X v-else class="h-6 w-6" />
        </button>

        <!-- Sidebar -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-40 w-64 bg-card shadow-lg transition-transform md:translate-x-0',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="flex h-full flex-col">
                <!-- Logo/Tenant -->
                <div class="flex items-center gap-3 border-b p-6">
                    <div
                        v-if="tenant?.logo_url"
                        class="h-10 w-10 overflow-hidden rounded-lg bg-muted"
                    >
                        <img
                            :src="tenant.logo_url"
                            :alt="tenant.name"
                            class="h-full w-full object-cover"
                        />
                    </div>
                    <div
                        v-else
                        class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary"
                    >
                        <span
                            class="text-sm font-bold text-primary-foreground"
                            >{{
                                (tenant?.name ?? 'Plataforma')
                                    .charAt(0)
                                    .toUpperCase()
                            }}</span
                        >
                    </div>
                    <div class="min-w-0">
                        <h1 class="truncate text-sm font-bold text-foreground">
                            {{ tenant?.name ?? 'Plataforma' }}
                        </h1>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ user.email }}
                        </p>
                    </div>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 space-y-1 overflow-y-auto p-4">
                    <template v-if="isSuperAdmin">
                        <Link
                            href="/dashboard"
                            :class="[
                                'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                                $page.url === '/dashboard'
                                    ? 'bg-accent font-medium text-primary'
                                    : 'text-foreground/80 hover:bg-muted',
                            ]"
                        >
                            <Home class="h-5 w-5" />
                            <span>Dashboard</span>
                        </Link>

                        <Link
                            href="/tiendas"
                            :class="[
                                'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                                $page.url.startsWith('/tiendas')
                                    ? 'bg-accent font-medium text-primary'
                                    : 'text-foreground/80 hover:bg-muted',
                            ]"
                        >
                            <Store class="h-5 w-5" />
                            <span>Tiendas</span>
                        </Link>
                    </template>

                    <Link
                        v-if="!isSuperAdmin"
                        href="/dashboard"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                            $page.url === '/dashboard'
                                ? 'bg-accent font-medium text-primary'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <Home class="h-5 w-5" />
                        <span>Dashboard</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/categorias"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                            $page.url.startsWith('/categorias')
                                ? 'bg-accent font-medium text-primary'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <Box class="h-5 w-5" />
                        <span>Categorías</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/clientes"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                            $page.url.startsWith('/clientes')
                                ? 'bg-accent font-medium text-primary'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <Users class="h-5 w-5" />
                        <span>Clientes</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/proveedores"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                            $page.url.startsWith('/proveedores')
                                ? 'bg-accent font-medium text-primary'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <Briefcase class="h-5 w-5" />
                        <span>Proveedores</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/productos"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                            $page.url.startsWith('/productos')
                                ? 'bg-accent font-medium text-primary'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <Box class="h-5 w-5" />
                        <span>Productos</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/compras"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                            $page.url.startsWith('/compras')
                                ? 'bg-accent font-medium text-primary'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <ShoppingCart class="h-5 w-5" />
                        <span>Compras</span>
                    </Link>

                    <Link
                        v-if="!isSuperAdmin"
                        href="/ventas"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                            $page.url.startsWith('/ventas')
                                ? 'bg-accent font-medium text-primary'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <FileText class="h-5 w-5" />
                        <span>Ventas</span>
                    </Link>

                    <Link
                        v-if="!isSuperAdmin"
                        href="/punto-de-venta"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                            $page.url.startsWith('/punto-de-venta')
                                ? 'bg-accent font-medium text-primary'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <ScanBarcode class="h-5 w-5" />
                        <span>Punto de Venta</span>
                    </Link>

                    <Link
                        v-if="!isSuperAdmin"
                        href="/devoluciones"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                            $page.url.startsWith('/devoluciones')
                                ? 'bg-accent font-medium text-primary'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <RotateCcw class="h-5 w-5" />
                        <span>Devoluciones</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/reportes"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                            $page.url.startsWith('/reportes')
                                ? 'bg-accent font-medium text-primary'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <BarChart3 class="h-5 w-5" />
                        <span>Reportes</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/usuarios"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-4 py-2 transition-colors',
                            $page.url.startsWith('/usuarios')
                                ? 'bg-accent font-medium text-primary'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <Users class="h-5 w-5" />
                        <span>Usuarios</span>
                    </Link>
                </nav>

                <!-- Bottom Actions -->
                <div class="space-y-2 border-t p-4">
                    <Link
                        v-if="isAdmin"
                        href="/mi-tienda"
                        class="flex items-center gap-3 rounded-lg px-4 py-2 text-foreground/80 transition-colors hover:bg-muted"
                    >
                        <Store class="h-5 w-5" />
                        <span>Mi Tienda</span>
                    </Link>

                    <Link
                        href="/settings"
                        class="flex items-center gap-3 rounded-lg px-4 py-2 text-foreground/80 transition-colors hover:bg-muted"
                    >
                        <Settings class="h-5 w-5" />
                        <span>Configuración</span>
                    </Link>

                    <Link
                        as="button"
                        method="post"
                        href="/logout"
                        class="flex w-full items-center gap-3 rounded-lg px-4 py-2 text-danger transition-colors hover:bg-danger/10"
                    >
                        <LogOut class="h-5 w-5" />
                        <span>Cerrar sesión</span>
                    </Link>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="p-4 md:ml-64 md:p-8">
            <slot />
        </main>

        <!-- Toast Notifications -->
        <Toaster position="top-right" expand />
    </div>
</template>
