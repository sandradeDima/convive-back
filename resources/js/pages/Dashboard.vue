<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { 
    Building2, 
    CheckCircle, 
    Users, 
    Home, 
    TrendingUp,
    Activity,
    ArrowUpRight
} from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Centro de Comando',
        href: '/dashboard',
    },
];

interface RecentCondominium {
    id: number;
    name: string;
    plan_type: string;
    created_at: string;
    logo_url: string | null;
}

const props = defineProps<{
    total_condominiums: number;
    active_condominiums: number;
    total_users: number;
    total_units: number;
    recent_condominiums: RecentCondominium[];
}>();
</script>

<template>
    <Head title="Centro de Comando" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-8 p-8 max-w-7xl w-full">
            
            <!-- Header con Saludo -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-black text-gray-900 tracking-tight">Centro de Comando</h1>
                    <p class="text-gray-500 font-medium text-sm">Visión global de tu negocio SaaS</p>
                </div>
            </div>

            <!-- Nota informativa -->
            <div class="flex items-start gap-3 bg-amber-50 border border-amber-200 rounded-2xl px-5 py-4">
                <span class="text-amber-500 mt-0.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                </span>
                <p class="text-sm font-medium text-amber-800">
                    💡 Para una mejor administración, 
                    <Link href="/condominiums" class="font-black underline underline-offset-2 hover:text-amber-600 transition-colors">
                        agregue el administrador al condominio correspondiente.
                    </Link>
                </p>
            </div>

            <!-- Grid de KPIs (Command Center) -->
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                <!-- KPI: Total Condominios -->
                <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm relative overflow-hidden group hover:border-blue-200 transition-all">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-blue-50 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-10 h-10 rounded-xl bg-blue-100/50 text-blue-600 flex items-center justify-center border border-blue-200 shadow-sm">
                                <Building2 class="w-5 h-5" />
                            </div>
                            <span class="text-xs font-black text-blue-600 bg-blue-50 px-2 py-1 rounded-md uppercase tracking-wide">Total</span>
                        </div>
                        <div class="text-4xl font-black text-gray-900 tracking-tight mb-1">{{ total_condominiums }}</div>
                        <p class="text-sm font-medium text-gray-500">Condominios Registrados</p>
                    </div>
                </div>

                <!-- KPI: Condominios Activos -->
                <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm relative overflow-hidden group hover:border-[#30ae81]/50 transition-all">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-green-50 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-10 h-10 rounded-xl bg-[#30ae81]/10 text-[#30ae81] flex items-center justify-center border border-[#30ae81]/20 shadow-sm">
                                <CheckCircle class="w-5 h-5" />
                            </div>
                            <span class="text-xs font-black text-[#30ae81] bg-[#30ae81]/10 px-2 py-1 rounded-md uppercase tracking-wide">Activos</span>
                        </div>
                        <div class="text-4xl font-black text-gray-900 tracking-tight mb-1">{{ active_condominiums }}</div>
                        <p class="text-sm font-medium text-gray-500">Operando Ahora</p>
                    </div>
                </div>

                <!-- KPI: Total Usuarios -->
                <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm relative overflow-hidden group hover:border-indigo-200 transition-all">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-indigo-50 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-10 h-10 rounded-xl bg-indigo-100/50 text-indigo-600 flex items-center justify-center border border-indigo-200 shadow-sm">
                                <Users class="w-5 h-5" />
                            </div>
                            <span class="text-xs font-black text-indigo-600 bg-indigo-50 px-2 py-1 rounded-md uppercase tracking-wide">Usuarios</span>
                        </div>
                        <div class="text-4xl font-black text-gray-900 tracking-tight mb-1">{{ total_users }}</div>
                        <p class="text-sm font-medium text-gray-500">En Plataforma</p>
                    </div>
                </div>

                <!-- KPI: Total Unidades -->
                <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm relative overflow-hidden group hover:border-orange-200 transition-all">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-orange-50 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-10 h-10 rounded-xl bg-orange-100/50 text-orange-600 flex items-center justify-center border border-orange-200 shadow-sm">
                                <Home class="w-5 h-5" />
                            </div>
                            <span class="text-xs font-black text-orange-600 bg-orange-50 px-2 py-1 rounded-md uppercase tracking-wide">Hogares</span>
                        </div>
                        <div class="text-4xl font-black text-gray-900 tracking-tight mb-1">{{ total_units }}</div>
                        <p class="text-sm font-medium text-gray-500">Unidades Gestionadas</p>
                    </div>
                </div>
            </div>

            <!-- Sección Actividad Reciente -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Tabla de Recientes (Ocupa 2/3) -->
                <div class="lg:col-span-2 bg-white rounded-3xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                        <div class="flex items-center gap-2">
                            <Activity class="w-5 h-5 text-gray-400" />
                            <h3 class="font-black text-gray-900 text-sm tracking-wide">Últimos Condominios Registrados</h3>
                        </div>
                        <Link href="/condominiums">
                            <Button variant="ghost" size="sm" class="text-[#30ae81] font-bold hover:bg-[#30ae81]/5 text-xs">
                                Ver Todos
                                <ArrowUpRight class="w-4 h-4 ml-1" />
                            </Button>
                        </Link>
                    </div>
                    <div class="p-0 flex-1">
                        <Table>
                            <TableHeader>
                                <TableRow class="bg-gray-50/50 border-gray-100 hover:bg-gray-50/50">
                                    <TableHead class="font-black text-white text-xs h-10 w-[50%] px-6">CONDOMINIO</TableHead>
                                    <TableHead class="font-black text-white text-xs h-10">PLAN</TableHead>
                                    <TableHead class="font-black text-white text-xs h-10 text-right px-6">FECHA REGISTRO</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="condo in recent_condominiums" :key="condo.id" class="border-gray-50 hover:bg-gray-50">
                                    <TableCell class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-lg bg-gray-100 flex items-center justify-center flex-shrink-0 overflow-hidden border border-gray-200">
                                                <img v-if="condo.logo_url" :src="condo.logo_url" class="w-full h-full object-cover" />
                                                <Building2 v-else class="text-gray-400 w-4 h-4" />
                                            </div>
                                            <span class="font-bold text-gray-900 text-sm">{{ condo.name }}</span>
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <Badge variant="secondary" class="bg-violet-50 text-violet-700 hover:bg-violet-100 border-violet-100 font-bold text-[10px] uppercase tracking-wider">
                                            {{ condo.plan_type }}
                                        </Badge>
                                    </TableCell>
                                    <TableCell class="text-right px-6">
                                        <span class="text-xs font-medium text-gray-500">
                                            {{ new Date(condo.created_at).toLocaleDateString('es-ES', { month: 'short', day: 'numeric', year: 'numeric' }) }}
                                        </span>
                                    </TableCell>
                                </TableRow>
                                <TableRow v-if="recent_condominiums.length === 0">
                                    <TableCell colspan="3" class="h-40 text-center text-gray-400 italic font-medium">
                                        No hay actividad reciente para mostrar.
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                </div>

                <!-- Panel Lateral / Accesos Rápidos (Ocupa 1/3) -->
                <div class="bg-[#30ae81] rounded-3xl p-8 text-white relative overflow-hidden flex flex-col justify-between shadow-lg shadow-[#30ae81]/20 group">
                    <!-- Patrón de Fondo Decorativo -->
                    <div class="absolute inset-0 opacity-10 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-white via-transparent to-transparent"></div>
                    <div class="absolute -bottom-12 -right-12 w-48 h-48 bg-white/10 rounded-full blur-2xl group-hover:scale-150 transition-transform duration-700 ease-out"></div>
                    
                    <div class="relative z-10">
                        <div class="w-12 h-12 bg-white/20 backdrop-blur-sm rounded-2xl flex items-center justify-center mb-6 border border-white/10 shadow-inner">
                            <TrendingUp class="w-6 h-6 text-white" />
                        </div>
                        <h3 class="text-2xl font-black tracking-tight mb-2">Crecimiento Mensual</h3>
                        <p class="text-white/80 font-medium text-sm leading-relaxed mb-8">
                            Tu plataforma ha crecido un <span class="text-white font-black bg-white/20 px-1 rounded mx-1">+0%</span> este mes. 
                            Sigue añadiendo condominios para ver métricas de expansión.
                        </p>
                    </div>

                    <div class="relative z-10">
                        <Link href="/condominiums">
                            <Button class="w-full bg-white text-[#30ae81] hover:bg-green-50 font-bold border-none shadow-xl shadow-black/5">
                                Gestionar Condominios
                            </Button>
                        </Link>
                    </div>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
