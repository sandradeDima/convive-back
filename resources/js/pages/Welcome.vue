<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dashboard, login } from '@/routes';
import { LogIn } from 'lucide-vue-next';

defineProps<{
    canLogin: boolean;
}>();
</script>

<template>
    <Head title="Bienvenido - Condolink" />
    
    <div class="flex min-h-screen flex-col items-center justify-center bg-white">
        <!-- Contenedor Central -->
        <div class="w-full max-w-4xl px-6 py-12 text-center">
            <!-- Logo Condolink Verde -->
            <div class="mb-12 flex justify-center">
                <img 
                    src="/images/logo_green.png" 
                    alt="Condolink" 
                    class="h-24 w-auto"
                />
            </div>

            <!-- Título Principal -->
            <h1 class="mb-4 text-5xl font-bold text-gray-900">
                Bienvenido a Condolink
            </h1>
            
            <!-- Subtítulo -->
            <p class="mb-12 text-xl text-gray-600">
                La plataforma completa para la gestión inteligente de tu condominio
            </p>

            <!-- Botón de Iniciar Sesión -->
            <div class="flex justify-center gap-4">
                <Link
                    v-if="$page.props.auth.user"
                    :href="dashboard()"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#30ae81] px-8 py-4 text-lg font-semibold text-white shadow-lg transition-all hover:bg-[#268d6a] hover:shadow-xl"
                >
                    <LogIn class="h-5 w-5" />
                    Ir al Dashboard
                </Link>
                <Link
                    v-else
                    :href="login()"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#30ae81] px-8 py-4 text-lg font-semibold text-white shadow-lg transition-all hover:bg-[#268d6a] hover:shadow-xl"
                >
                    <LogIn class="h-5 w-5" />
                    Iniciar Sesión
                </Link>
            </div>

            <!-- Características -->
            <div class="mt-20 grid grid-cols-1 gap-8 md:grid-cols-3">
                <div class="rounded-lg border border-gray-200 p-6 transition-shadow hover:shadow-md">
                    <div class="mb-4 flex justify-center">
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-green-100">
                            <svg class="h-6 w-6 text-[#30ae81]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                    </div>
                    <h3 class="mb-2 text-lg font-semibold text-gray-900">Gestión de Residentes</h3>
                    <p class="text-sm text-gray-600">
                        Administra de forma eficiente la información de todos los residentes
                    </p>
                </div>

                <div class="rounded-lg border border-gray-200 p-6 transition-shadow hover:shadow-md">
                    <div class="mb-4 flex justify-center">
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-green-100">
                            <svg class="h-6 w-6 text-[#30ae81]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                    </div>
                    <h3 class="mb-2 text-lg font-semibold text-gray-900">Documentos Centralizados</h3>
                    <p class="text-sm text-gray-600">
                        Accede a todos los documentos importantes en un solo lugar
                    </p>
                </div>

                <div class="rounded-lg border border-gray-200 p-6 transition-shadow hover:shadow-md">
                    <div class="mb-4 flex justify-center">
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-green-100">
                            <svg class="h-6 w-6 text-[#30ae81]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        </div>
                    </div>
                    <h3 class="mb-2 text-lg font-semibold text-gray-900">Comunicación Efectiva</h3>
                    <p class="text-sm text-gray-600">
                        Mantén informada a toda la comunidad con avisos y notificaciones
                    </p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="mt-auto py-8 text-center text-sm text-gray-500">
            <p>&copy; {{ new Date().getFullYear() }} Condolink. Todos los derechos reservados.</p>
        </footer>
    </div>
</template>
