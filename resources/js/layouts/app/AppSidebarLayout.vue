<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { LayoutGrid, Building2, Home, LogOut, ShieldCheck, Tags } from 'lucide-vue-next';
import type { BreadcrumbItem } from '@/types';
import { dashboard, logout } from '@/routes';
import condoRoutes from '@/routes/condominiums';
import condoAdminRoutes from '@/routes/condo-admins';
import spCategoryRoutes from '@/routes/service-provider-categories';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const menuItems = [
    { name: 'Inicio', icon: LayoutGrid, href: dashboard() },
    { name: 'Condominios', icon: Building2, href: condoRoutes.index() },
    { name: 'Gestores', icon: ShieldCheck, href: condoAdminRoutes.index() },
    { name: 'Categorías Proveedores', icon: Tags, href: spCategoryRoutes.index() },
];

const handleLogout = () => {
    router.post(logout().url);
};
</script>

<template>
    <div class="flex h-screen bg-gray-50">
        <!-- Sidebar Lateral Fijo Verde -->
        <aside class="fixed inset-y-0 left-0 w-64 bg-[#30ae81] text-white flex flex-col shadow-lg z-50">
            <!-- Logo -->
            <div class="flex items-center justify-center h-20 border-b border-green-600 px-4">
                <Link :href="dashboard()" class="flex flex-col items-center">
                    <img 
                        src="/images/logo_white.png" 
                        alt="Condolink" 
                        class="h-12 w-auto mb-1"
                    />
                    <span class="text-sm font-light tracking-wider">CONDOLINK</span>
                </Link>
            </div>

            <!-- Menú de Navegación -->
            <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
                <Link
                    v-for="item in menuItems"
                    :key="item.name"
                    :href="item.href"
                    class="flex items-center gap-3 px-4 py-3 rounded-lg text-white hover:bg-green-700 transition-colors duration-200 group"
                    :class="{
                        'bg-green-700': $page.url === item.href.url
                    }"
                >
                    <component 
                        :is="item.icon" 
                        class="w-5 h-5 flex-shrink-0"
                    />
                    <span class="font-medium">{{ item.name }}</span>
                </Link>
            </nav>

            <!-- Usuario -->
            <div class="border-t border-green-600 p-4">
                <div class="flex items-center gap-3 px-4 py-3 rounded-lg mb-2">
                    <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center text-sm font-semibold">
                        {{ $page.props.auth.user?.name?.charAt(0).toUpperCase() || 'U' }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-white truncate">
                            {{ $page.props.auth.user?.name || 'Usuario' }}
                        </p>
                        <p class="text-xs text-green-100 truncate">
                            {{ $page.props.auth.user?.email }}
                        </p>
                    </div>
                </div>
                
                <!-- Botón de Cerrar Sesión -->
                <button
                    @click="handleLogout"
                    class="w-full flex items-center gap-3 px-4 py-3 rounded-lg text-white hover:bg-red-600 transition-colors duration-200"
                >
                    <LogOut class="w-5 h-5 flex-shrink-0" />
                    <span class="font-medium">Cerrar Sesión</span>
                </button>
            </div>
        </aside>

        <!-- Contenido Principal -->
        <main class="flex-1 ml-64 overflow-y-auto">
            <!-- Header con Breadcrumbs -->
            <header class="bg-white border-b border-gray-200 sticky top-0 z-40">
                <div class="px-8 py-4">
                    <nav v-if="breadcrumbs.length > 0" class="flex items-center space-x-2 text-sm text-gray-500">
                        <Link :href="dashboard()" class="hover:text-[#30ae81] transition-colors">
                            <Home class="w-4 h-4" />
                        </Link>
                        <template v-for="(crumb, index) in breadcrumbs" :key="index">
                            <span class="text-gray-400">/</span>
                            <Link 
                                v-if="crumb.href" 
                                :href="crumb.href"
                                class="hover:text-[#30ae81] transition-colors"
                            >
                                {{ crumb.title }}
                            </Link>
                            <span v-else class="text-gray-700 font-medium">
                                {{ crumb.title }}
                            </span>
                        </template>
                    </nav>
                </div>
            </header>

            <!-- Área de Contenido -->
            <div class="p-8">
                <slot />
            </div>
        </main>
    </div>
</template>
