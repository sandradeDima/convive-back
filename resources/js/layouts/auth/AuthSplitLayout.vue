<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="relative grid min-h-dvh flex-col items-center justify-center lg:max-w-none lg:grid-cols-2 lg:px-0"
    >
        <!-- Panel Izquierdo - Branding Condolink -->
        <div
            class="relative hidden h-full flex-col justify-center p-10 text-white lg:flex"
            style="background: linear-gradient(135deg, #30ae81 0%, #268d6a 100%)"
        >
            <div class="relative z-20 flex flex-col items-center justify-center h-full space-y-6">
                <!-- Logo Blanco Grande -->
                <Link
                    :href="home()"
                    class="flex flex-col items-center gap-6"
                >
                    <img 
                        src="/images/logo_white.png" 
                        alt="Condolink" 
                        class="h-24 w-auto"
                    />
                </Link>
                
                <!-- Texto de Bienvenida -->
                <div class="text-center space-y-2 max-w-md">
                    <h1 class="text-3xl font-bold">
                        Gestión inteligente para tu condominio
                    </h1>
                    <p class="text-green-50 text-lg">
                        La plataforma completa para administrar tu comunidad de forma eficiente
                    </p>
                </div>
            </div>
        </div>

        <!-- Panel Derecho - Formulario -->
        <div class="flex items-center justify-center p-8 bg-gray-50">
            <div
                class="mx-auto flex w-full flex-col justify-center space-y-6 sm:w-[400px] bg-white rounded-lg shadow-sm p-8"
            >
                <!-- Logo Verde - Solo móvil -->
                <div class="flex justify-center lg:hidden mb-4">
                    <Link :href="home()">
                        <img 
                            src="/images/logo_green.png" 
                            alt="Condolink" 
                            class="h-16 w-auto"
                        />
                    </Link>
                </div>

                <!-- Título y Descripción -->
                <div class="flex flex-col space-y-2 text-center" v-if="title || description">
                    <h1 class="text-2xl font-semibold tracking-tight text-gray-900" v-if="title">
                        {{ title }}
                    </h1>
                    <p class="text-sm text-gray-600" v-if="description">
                        {{ description }}
                    </p>
                </div>

                <!-- Contenido del Slot (Formulario) -->
                <slot />
            </div>
        </div>
    </div>
</template>
