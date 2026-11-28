<script setup lang="ts">
import { computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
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
} from "@lucide/vue";
import { Toaster } from "vue-sonner";
import type { PageProps, User, Tenant } from "@/types";
import { ref } from "vue";

const page = usePage<PageProps>();
const sidebarOpen = ref(false);

const user = computed(() => page.props.auth.user);
const tenant = computed(() => page.props.auth.tenant);
const flashMessage = computed(() => page.props.flash);
const isAdmin = computed(() => user.value?.role === "admin");
const isSuperAdmin = computed(() => user.value?.role === "superadmin");
</script>

<template>
    <div class="min-h-screen bg-background">
        <!-- Mobile sidebar toggle -->
        <button
            @click="sidebarOpen = !sidebarOpen"
            class="fixed top-4 left-4 z-50 md:hidden p-2 rounded-lg bg-card shadow-lg"
        >
            <Menu v-if="!sidebarOpen" class="w-6 h-6" />
            <X v-else class="w-6 h-6" />
        </button>

        <!-- Sidebar -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 w-64 bg-card shadow-lg z-40 transition-transform md:translate-x-0',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="flex flex-col h-full">
                <!-- Logo/Tenant -->
                <div class="flex items-center gap-3 p-6 border-b">
                    <div
                        v-if="tenant?.logo_url"
                        class="w-10 h-10 rounded-lg bg-muted overflow-hidden"
                    >
                        <img
                            :src="tenant.logo_url"
                            :alt="tenant.name"
                            class="w-full h-full object-cover"
                        />
                    </div>
                    <div
                        v-else
                        class="w-10 h-10 rounded-lg bg-primary flex items-center justify-center"
                    >
                        <span class="text-primary-foreground font-bold text-sm">{{
                            (tenant?.name ?? "Plataforma")
                                .charAt(0)
                                .toUpperCase()
                        }}</span>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-sm font-bold text-foreground truncate">
                            {{ tenant?.name ?? "Plataforma" }}
                        </h1>
                        <p class="text-xs text-muted-foreground truncate">
                            {{ user.email }}
                        </p>
                    </div>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 overflow-y-auto p-4 space-y-1">
                    <template v-if="isSuperAdmin">
                        <Link
                            href="/dashboard"
                            :class="[
                                'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                                $page.url === '/dashboard'
                                    ? 'bg-accent text-primary font-medium'
                                    : 'text-foreground/80 hover:bg-muted',
                            ]"
                        >
                            <Home class="w-5 h-5" />
                            <span>Dashboard</span>
                        </Link>

                        <Link
                            href="/tiendas"
                            :class="[
                                'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                                $page.url.startsWith('/tiendas')
                                    ? 'bg-accent text-primary font-medium'
                                    : 'text-foreground/80 hover:bg-muted',
                            ]"
                        >
                            <Store class="w-5 h-5" />
                            <span>Tiendas</span>
                        </Link>
                    </template>

                    <Link
                        v-if="!isSuperAdmin"
                        href="/dashboard"
                        :class="[
                            'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                            $page.url === '/dashboard'
                                ? 'bg-accent text-primary font-medium'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <Home class="w-5 h-5" />
                        <span>Dashboard</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/categorias"
                        :class="[
                            'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                            $page.url.startsWith('/categorias')
                                ? 'bg-accent text-primary font-medium'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <Box class="w-5 h-5" />
                        <span>Categorías</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/clientes"
                        :class="[
                            'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                            $page.url.startsWith('/clientes')
                                ? 'bg-accent text-primary font-medium'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <Users class="w-5 h-5" />
                        <span>Clientes</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/proveedores"
                        :class="[
                            'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                            $page.url.startsWith('/proveedores')
                                ? 'bg-accent text-primary font-medium'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <Briefcase class="w-5 h-5" />
                        <span>Proveedores</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/productos"
                        :class="[
                            'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                            $page.url.startsWith('/productos')
                                ? 'bg-accent text-primary font-medium'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <Box class="w-5 h-5" />
                        <span>Productos</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/compras"
                        :class="[
                            'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                            $page.url.startsWith('/compras')
                                ? 'bg-accent text-primary font-medium'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <ShoppingCart class="w-5 h-5" />
                        <span>Compras</span>
                    </Link>

                    <Link
                        v-if="!isSuperAdmin"
                        href="/ventas"
                        :class="[
                            'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                            $page.url.startsWith('/ventas')
                                ? 'bg-accent text-primary font-medium'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <FileText class="w-5 h-5" />
                        <span>Ventas</span>
                    </Link>

                    <Link
                        v-if="!isSuperAdmin"
                        href="/punto-de-venta"
                        :class="[
                            'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                            $page.url.startsWith('/punto-de-venta')
                                ? 'bg-accent text-primary font-medium'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <ScanBarcode class="w-5 h-5" />
                        <span>Punto de Venta</span>
                    </Link>

                    <Link
                        v-if="!isSuperAdmin"
                        href="/devoluciones"
                        :class="[
                            'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                            $page.url.startsWith('/devoluciones')
                                ? 'bg-accent text-primary font-medium'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <RotateCcw class="w-5 h-5" />
                        <span>Devoluciones</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/reportes"
                        :class="[
                            'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                            $page.url.startsWith('/reportes')
                                ? 'bg-accent text-primary font-medium'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <BarChart3 class="w-5 h-5" />
                        <span>Reportes</span>
                    </Link>

                    <Link
                        v-if="isAdmin"
                        href="/usuarios"
                        :class="[
                            'flex items-center gap-3 px-4 py-2 rounded-lg transition-colors',
                            $page.url.startsWith('/usuarios')
                                ? 'bg-accent text-primary font-medium'
                                : 'text-foreground/80 hover:bg-muted',
                        ]"
                    >
                        <Users class="w-5 h-5" />
                        <span>Usuarios</span>
                    </Link>
                </nav>

                <!-- Bottom Actions -->
                <div class="border-t p-4 space-y-2">
                    <Link
                        v-if="isAdmin"
                        href="/mi-tienda"
                        class="flex items-center gap-3 px-4 py-2 rounded-lg text-foreground/80 hover:bg-muted transition-colors"
                    >
                        <Store class="w-5 h-5" />
                        <span>Mi Tienda</span>
                    </Link>

                    <Link
                        href="/settings"
                        class="flex items-center gap-3 px-4 py-2 rounded-lg text-foreground/80 hover:bg-muted transition-colors"
                    >
                        <Settings class="w-5 h-5" />
                        <span>Configuración</span>
                    </Link>

                    <Link
                        as="button"
                        method="post"
                        href="/logout"
                        class="w-full flex items-center gap-3 px-4 py-2 rounded-lg text-danger hover:bg-danger/10 transition-colors"
                    >
                        <LogOut class="w-5 h-5" />
                        <span>Cerrar sesión</span>
                    </Link>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="md:ml-64 p-4 md:p-8">
            <slot />
        </main>

        <!-- Toast Notifications -->
        <Toaster position="top-right" expand />
    </div>
</template>
