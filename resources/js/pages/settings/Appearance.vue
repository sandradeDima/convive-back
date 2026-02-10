<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { edit } from '@/routes/appearance';
import { type BreadcrumbItem } from '@/types';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Configuración de Apariencia',
        href: edit().url,
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Configuración de Apariencia" />

        <h1 class="sr-only">Configuración de Apariencia</h1>

        <SettingsLayout>
            <div class="space-y-6">
                <Heading
                    variant="small"
                    title="Configuración de Apariencia"
                    description="Personaliza la apariencia de tu cuenta"
                />
                
                <!-- Mensaje informativo sobre modo claro forzado -->
                <div class="rounded-lg border border-gray-200 bg-white p-6">
                    <div class="flex items-start gap-4">
                        <div class="rounded-lg bg-green-50 p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-[#30ae81]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-lg font-semibold text-gray-900 mb-2">
                                Modo Claro Activado
                            </h3>
                            <p class="text-gray-600">
                                Condolink utiliza un tema claro optimizado para ofrecer la mejor experiencia visual. 
                                Nuestro diseño está cuidadosamente calibrado con colores y contrastes que facilitan 
                                la lectura y navegación en todo momento.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
