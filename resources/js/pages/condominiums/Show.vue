<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { 
    Building2, 
    Users, 
    Home, 
    Search, 
    ArrowLeft, 
    ShieldCheck, 
    ShieldAlert,
    Pencil,
    Trash2,
    CheckCircle2,
    DollarSign,
    TrendingUp,
    LayoutDashboard
} from 'lucide-vue-next';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { type BreadcrumbItem } from '@/types';
import condoRoutes from '@/routes/condominiums';

interface Unit {
    id: number;
    name: string;
    floor: string;
    type: string;
}

interface Admin {
    id: number;
    name: string;
    email: string;
}

interface Condominium {
    id: number;
    name: string;
    address: string;
    email: string;
    phone: string;
    logo_url: string | null;
    plan_type: string;
    is_active: boolean;
    units: Unit[];
    admins: Admin[];
    units_count: number;
    residents_count: number;
}

const props = defineProps<{
    condominium: Condominium;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Condominios',
        href: condoRoutes.index().url,
    },
    {
        title: props.condominium.name,
        href: '#',
    },
];
</script>

<template>
    <Head :title="`Dashboard - ${condominium.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col flex-1 gap-8 p-8 max-w-7xl w-full">
            
            <!-- Header Navegación Volver -->
            <div class="flex items-center gap-4">
                <Link :href="condoRoutes.index().url">
                    <Button variant="outline" size="icon" class="rounded-full h-10 w-10 border-gray-300 hover:bg-gray-100 transition-all">
                        <ArrowLeft class="w-5 h-5 text-gray-600" />
                    </Button>
                </Link>
                <div class="flex items-center gap-2 text-sm font-medium text-gray-500">
                    <LayoutDashboard class="w-4 h-4" />
                    Vista Administrativa de Cliente
                </div>
            </div>

            <!-- Perfil del Condominio (Contexto) -->
            <div class="bg-white rounded-3xl p-8 border border-gray-300 shadow-sm relative overflow-hidden group">
                <!-- Acento de Color Contextual (Verde) -->
                <div class="absolute top-0 left-0 w-2 h-full bg-[#30ae81]"></div>
                
                <div class="flex flex-col md:flex-row items-center gap-8 relative z-10">
                    <div class="w-24 h-24 rounded-2xl bg-white border border-gray-300 shadow-md flex items-center justify-center overflow-hidden flex-shrink-0">
                        <img v-if="condominium.logo_url" :src="condominium.logo_url" class="w-full h-full object-cover" />
                        <Building2 v-else class="w-10 h-10 text-[#30ae81]" />
                    </div>
                    
                    <div class="flex-1 text-center md:text-left">
                        <div class="flex flex-wrap items-center justify-center md:justify-start gap-3 mb-2">
                            <h1 class="text-3xl font-black text-gray-900 tracking-tight">{{ condominium.name }}</h1>
                            <Badge :variant="condominium.is_active ? 'default' : 'destructive'" class="px-3 py-1 text-[10px] font-black uppercase">
                                {{ condominium.is_active ? 'Activo' : 'Inactivo' }}
                            </Badge>
                            <Badge variant="outline" class="border-[#30ae81] text-[#30ae81] px-3 py-1 text-[10px] font-black uppercase bg-[#30ae81]/5">
                                {{ condominium.plan_type }}
                            </Badge>
                        </div>
                        <div class="flex flex-col md:flex-row md:items-center gap-4 md:gap-8 text-gray-500 font-medium">
                            <div class="flex items-center justify-center md:justify-start gap-2">
                                <Users class="w-4 h-4 text-[#30ae81]" />
                                <span class="text-sm">{{ condominium.residents_count }} Residentes</span>
                            </div>
                            <div class="flex items-center justify-center md:justify-start gap-2">
                                <Home class="w-4 h-4 text-[#30ae81]" />
                                <span class="text-sm">{{ condominium.units_count }} Unidades</span>
                            </div>
                            <div class="text-sm font-bold text-gray-400 italic">{{ condominium.address }}</div>
                        </div>
                    </div>

                    <div class="flex gap-3">
                        <Link :href="condoRoutes.edit(condominium.id).url">
                            <Button variant="outline" class="gap-2 border-gray-300 font-bold hover:bg-violet-50 hover:text-violet-600 hover:border-violet-200 transition-all">
                                <Pencil class="w-4 h-4" />
                                Configuración
                            </Button>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Dashboard de Tabs -->
            <Tabs default-value="summary" class="w-full space-y-6">
                <TabsList class="bg-gray-100 p-1 rounded-2xl border border-gray-200 h-14">
                    <TabsTrigger value="summary" class="rounded-xl px-8 font-bold data-[state=active]:bg-white data-[state=active]:text-[#30ae81] data-[state=active]:shadow-sm transition-all h-full">
                        Resumen Propietario
                    </TabsTrigger>
                    <TabsTrigger value="admins" class="rounded-xl px-8 font-bold data-[state=active]:bg-white data-[state=active]:text-[#30ae81] data-[state=active]:shadow-sm transition-all h-full">
                        Gestores Asignados
                    </TabsTrigger>
                    <TabsTrigger value="units" class="rounded-xl px-8 font-bold data-[state=active]:bg-white data-[state=active]:text-[#30ae81] data-[state=active]:shadow-sm transition-all h-full">
                        Listado de Unidades
                    </TabsTrigger>
                </TabsList>

                <!-- TAB: RESUMEN (KPIs Simulados) -->
                <TabsContent value="summary" class="space-y-6 animate-in fade-in zoom-in-95 duration-300">
                    <div class="grid gap-6 md:grid-cols-3">
                        <div class="bg-white p-6 rounded-3xl border border-gray-300 shadow-sm group hover:border-[#30ae81]/50 transition-all">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest">Estado de Cartera</h3>
                                <div class="w-10 h-10 rounded-2xl bg-red-50 text-red-500 flex items-center justify-center border border-red-100">
                                    <DollarSign class="w-5 h-5" />
                                </div>
                            </div>
                            <div class="text-3xl font-black text-gray-900 tracking-tight">$0.00</div>
                            <div class="flex items-center gap-2 mt-2">
                                <span class="text-xs font-bold text-red-500">Mora total</span>
                                <span class="text-[10px] text-gray-400 font-bold uppercase">(Simulado)</span>
                            </div>
                        </div>

                        <div class="bg-white p-6 rounded-3xl border border-gray-300 shadow-sm group hover:border-[#30ae81]/50 transition-all">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest">Ocupación</h3>
                                <div class="w-10 h-10 rounded-2xl bg-[#30ae81]/5 text-[#30ae81] flex items-center justify-center border border-[#30ae81]/10">
                                    <TrendingUp class="w-5 h-5" />
                                </div>
                            </div>
                            <div class="text-3xl font-black text-gray-900 tracking-tight">100%</div>
                            <div class="flex items-center gap-2 mt-2">
                                <span class="text-xs font-bold text-[#30ae81]">Unidades activas</span>
                                <span class="text-[10px] text-gray-400 font-bold uppercase">(Simulado)</span>
                            </div>
                        </div>

                        <div class="bg-white p-6 rounded-3xl border border-gray-300 shadow-sm group hover:border-[#30ae81]/50 transition-all">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest">Actividad Reciente</h3>
                                <div class="w-10 h-10 rounded-2xl bg-violet-50 text-violet-600 flex items-center justify-center border border-violet-100">
                                    <LayoutDashboard class="w-5 h-5" />
                                </div>
                            </div>
                            <div class="text-3xl font-black text-gray-900 tracking-tight">--</div>
                            <div class="flex items-center gap-2 mt-2">
                                <span class="text-xs font-bold text-violet-600">Eventos de sistema</span>
                                <span class="text-[10px] text-gray-400 font-bold uppercase">No data</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-[#30ae81]/5 border border-[#30ae81]/30 rounded-3xl p-8 flex items-start gap-4 shadow-inner">
                        <ShieldCheck class="w-6 h-6 text-[#30ae81] flex-shrink-0 mt-1" />
                        <div>
                            <h4 class="text-lg font-bold text-gray-900 mb-1">Contexto de Seguridad</h4>
                            <p class="text-gray-600 leading-relaxed text-sm">
                                Estas visualizando la información operativa bajo el rol de **Super Administrador**. 
                                Todos los cambios realizados se registrarán en el log de auditoría global de Condolink.
                            </p>
                        </div>
                    </div>
                </TabsContent>

                <!-- TAB: ADMINISTRADORES -->
                <TabsContent value="admins" class="animate-in fade-in zoom-in-95 duration-300">
                    <div class="bg-white rounded-3xl border border-gray-300 shadow-sm overflow-hidden">
                        <div class="p-6 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                            <h3 class="font-black text-gray-900 uppercase text-xs tracking-widest">Gestores con Acceso</h3>
                            <Link :href="condoRoutes.edit(condominium.id).url">
                                <Button variant="ghost" size="sm" class="text-[#30ae81] font-bold hover:bg-[#30ae81]/5">
                                    + Gestionar Accesos
                                </Button>
                            </Link>
                        </div>
                        <div class="p-0">
                            <Table>
                                <TableHeader>
                                    <TableRow class="bg-violet-500 hover:bg-violet-600 border-none">
                                        <TableHead class="text-white font-bold h-12">Nombre del Gestor</TableHead>
                                        <TableHead class="text-white font-bold h-12">Correo Electrónico</TableHead>
                                        <TableHead class="text-white font-bold h-12 text-right">Rol de Plataforma</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="(admin, index) in condominium.admins" :key="admin.id" :class="index % 2 === 0 ? 'bg-white' : 'bg-[#cbcbcb]'">
                                        <TableCell>
                                            <div class="flex items-center gap-3">
                                                <div class="w-8 h-8 rounded-full bg-violet-100 text-violet-600 flex items-center justify-center font-black text-xs border border-violet-200">
                                                    {{ admin.name.charAt(0).toUpperCase() }}
                                                </div>
                                                <span class="font-bold text-gray-900">{{ admin.name }}</span>
                                            </div>
                                        </TableCell>
                                        <TableCell class="font-medium text-gray-600 lowercase">{{ admin.email }}</TableCell>
                                        <TableCell class="text-right">
                                            <Badge class="bg-[#30ae81] text-white border-none font-black text-[10px] uppercase">Administrador de Condominio</Badge>
                                        </TableCell>
                                    </TableRow>
                                    <TableRow v-if="condominium.admins.length === 0">
                                        <TableCell colspan="3" class="h-32 text-center italic text-gray-400 font-medium">
                                            No hay administradores directos asignados a este condominio.
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </div>
                    </div>
                </TabsContent>

                <!-- TAB: UNIDADES -->
                <TabsContent value="units" class="animate-in fade-in zoom-in-95 duration-300">
                    <div class="bg-white rounded-3xl border border-gray-300 shadow-sm overflow-hidden">
                        <div class="p-6 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                            <h3 class="font-black text-gray-900 uppercase text-xs tracking-widest">Nomenclatura de Propiedades</h3>
                            <div class="text-xs font-bold text-gray-400">Total: {{ condominium.units.length }} Unidades</div>
                        </div>
                        <div class="p-0">
                            <Table>
                                <TableHeader>
                                    <TableRow class="bg-[#30ae81] hover:bg-[#268d6a] border-none">
                                        <TableHead class="text-white font-bold h-12">Identificador / Nombre</TableHead>
                                        <TableHead class="text-white font-bold h-12">Piso / Nivel</TableHead>
                                        <TableHead class="text-white font-bold h-12">Tipo</TableHead>
                                        <TableHead class="text-white font-bold h-12 text-right px-6">Estado</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="(unit, index) in condominium.units" :key="unit.id" :class="index % 2 === 0 ? 'bg-white' : 'bg-[#cbcbcb]'">
                                        <TableCell class="font-black text-gray-900 px-6">{{ unit.name }}</TableCell>
                                        <TableCell class="font-bold text-gray-600 uppercase text-xs">{{ unit.floor }}</TableCell>
                                        <TableCell>
                                            <Badge variant="outline" class="border-gray-400 text-gray-700 bg-white font-black text-[10px] uppercase">
                                                {{ unit.type }}
                                            </Badge>
                                        </TableCell>
                                        <TableCell class="text-right px-6">
                                            <div class="flex items-center justify-end gap-2 text-[#30ae81] font-black text-[10px]">
                                                <CheckCircle2 class="w-4 h-4" />
                                                VINCULADA
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                    <TableRow v-if="condominium.units.length === 0">
                                        <TableCell colspan="4" class="h-32 text-center flex flex-col items-center justify-center gap-2">
                                            <Home class="w-8 h-8 text-gray-200" />
                                            <p class="italic text-gray-400 font-medium">No se han registrado unidades en este condominio.</p>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </div>
                    </div>
                </TabsContent>
            </Tabs>
        </div>
    </AppLayout>
</template>
