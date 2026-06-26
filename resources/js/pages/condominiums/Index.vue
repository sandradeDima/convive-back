<script setup lang="ts">
import { ref, computed,watch } from 'vue';
import { Head, useForm, Link ,router} from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';


import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Building2, Plus, Search, MoreHorizontal, Eye, Pencil, MapPin, Calendar, ShieldCheck, ShieldAlert } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import condoRoutes from '@/routes/condominiums';

interface Condominium {
    id: number;
    name: string;
    address: string;
    email: string;
    phone: string;
    logo_path: string | null;
    logo_url: string | null;
    plan_type: 'free' | 'pro';
    is_active: boolean;
    created_at: string;
    admins: {
        id: number;
        name: string;
        email: string;
    }[];
}

const props = defineProps<{
    condominiums: any; // Cambiamos a any o interface de Paginación
    filters: { search: string };
}>();

const searchQuery = ref(props.filters.search || '');

// En lugar de computed, usamos watch para buscar en el servidor
watch(searchQuery, (value) => {
    router.get(condoRoutes.index().url, { search: value }, {
        preserveState: true,
        replace: true
    });
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Condominios',
        href: condoRoutes.index().url,
    },
];

const isCreateModalOpen = ref(false);
const isViewModalOpen = ref(false);
const selectedCondo = ref<Condominium | null>(null);

// const searchQuery = ref('');

// const filteredCondominiums = computed(() => {
//     if (!searchQuery.value) return props.condominiums;
//     const query = searchQuery.value.toLowerCase();
//     return props.condominiums.filter(condo => 
//         condo.name.toLowerCase().includes(query) || 
//         (condo.address && condo.address.toLowerCase().includes(query))
//     );
// });

const openViewModal = (condo: Condominium) => {
    selectedCondo.value = condo;
    isViewModalOpen.value = true;
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

const form = useForm({
    name: '',
    address: '',
    email: '',
    phone: '',
    logo: null as File | null,
    plan_type: 'free',
    is_active: true,
});

const handleFileChange = (e: Event) => {
    const target = e.target as HTMLInputElement;
    if (target.files?.length) {
        form.logo = target.files[0];
    }
};

const adminForm = useForm({
    name: '',
    email: '',
});

const handleAddAdmin = () => {
    if (!selectedCondo.value) return;
    
    adminForm.post(window.route('condominiums.admins.store', selectedCondo.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            adminForm.reset();
        },
    });
};

const submit = () => {
    form.post(condoRoutes.store().url, {
        onSuccess: () => {
            isCreateModalOpen.value = false;
            form.reset();
        },
    });
};

console.log("update 26-06v3_update3");  
</script>

<template>
    <Head title="Condominios" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
            <!-- Header con Acciones -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-1">Listado de Condominios</h1>
                    <p class="text-gray-500 text-sm">Gestiona todos los edificios y comunidades registrados.</p>
                </div>

                <Dialog v-model:open="isCreateModalOpen">
                    <DialogTrigger as-child>
                        <Button class="bg-[#30ae81] hover:bg-[#268d6a] text-white gap-2">
                            <Plus class="w-4 h-4" />
                            Nuevo Condominio
                        </Button>
                    </DialogTrigger>
                    <DialogContent class="sm:max-w-[500px]">
                        <DialogHeader>
                            <DialogTitle>Registrar Condominio</DialogTitle>
                            <DialogDescription>
                                Completa el formulario para dar de alta un nuevo condominio en la plataforma.
                            </DialogDescription>
                        </DialogHeader>
                        <form @submit.prevent="submit" class="grid gap-4 py-4">
                            <div class="grid gap-2">
                                <Label for="name">Nombre del Condominio</Label>
                                <Input id="name" v-model="form.name" placeholder="Ej: Torres del Sol" required />
                                <div v-if="form.errors.name" class="text-xs text-red-500 font-medium">{{ form.errors.name }}</div>
                            </div>
                            <div class="grid gap-2">
                                <Label for="address">Dirección Completa</Label>
                                <Input id="address" v-model="form.address" placeholder="Av. Principal #123..." required />
                                <div v-if="form.errors.address" class="text-xs text-red-500 font-medium">{{ form.errors.address }}</div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="grid gap-2">
                                    <Label for="email">Correo Electrónico</Label>
                                    <Input id="email" type="email" v-model="form.email" placeholder="admin@condo.com" required />
                                    <div v-if="form.errors.email" class="text-xs text-red-500 font-medium">{{ form.errors.email }}</div>
                                </div>
                                <div class="grid gap-2">
                                    <Label for="phone">Teléfono</Label>
                                    <Input id="phone" v-model="form.phone" placeholder="+58..." required />
                                    <div v-if="form.errors.phone" class="text-xs text-red-500 font-medium">{{ form.errors.phone }}</div>
                                </div>
                            </div>
                            <div class="grid gap-2">
                                <Label for="logo">Logo del Condominio</Label>
                                <Input id="logo" type="file" @change="handleFileChange" accept="image/*" class="cursor-pointer file:text-[#30ae81] file:font-semibold" />
                                <div v-if="form.errors.logo" class="text-xs text-red-500 font-medium">{{ form.errors.logo }}</div>
                            </div>
                            <div class="grid gap-2">
                                <Label for="plan_type">Tipo de Plan</Label>
                                <select 
                                    id="plan_type" 
                                    v-model="form.plan_type" 
                                    class="flex h-10 w-full items-center justify-between whitespace-nowrap rounded-md border border-gray-400 bg-white px-3 py-2 text-sm shadow-sm ring-offset-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-[#30ae81]/20 focus:border-[#30ae81] disabled:cursor-not-allowed disabled:opacity-50 transition-all font-medium"
                                >
                                    <option value="free">Plan Gratuito</option>
                                    <option value="pro">Plan Profesional</option>
                                </select>
                            </div>
                            <DialogFooter class="mt-4">
                                <Button type="button" variant="outline" @click="isCreateModalOpen = false">Cancelar</Button>
                                <Button type="submit" class="bg-[#30ae81] hover:bg-[#268d6a] text-white" :disabled="form.processing">
                                    {{ form.processing ? 'Guardando...' : 'Guardar Condominio' }}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            </div>

            <!-- Tabla de Datos -->
            <div class="bg-white rounded-xl border border-gray-300 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-gray-100 flex items-center gap-4">
                    <div class="relative flex-1 max-w-sm">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                        <Input v-model="searchQuery" placeholder="Buscar por nombre o dirección..." class="pl-10" />
                    </div>
                </div>
                <div class="p-4">
                    <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-[300px]">Condominio</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Teléfono</TableHead>
                            <TableHead>Plan</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="condo in condominiums.data" :key="condo.id">
                            <TableCell>
                                    <Link :href="condoRoutes.show(condo.id).url" class="flex items-center gap-3 group/name">
                                        <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center flex-shrink-0 overflow-hidden group-hover/name:ring-2 group-hover/name:ring-[#30ae81]/30 transition-all">
                                            <img v-if="condo.logo_url" :src="condo.logo_url" class="w-full h-full object-cover" />
                                            <Building2 v-else class="text-gray-400 w-5 h-5" />
                                        </div>
                                        <div>
                                            <div class="font-bold text-gray-900 line-clamp-1 group-hover/name:text-[#30ae81] transition-colors">{{ condo.name }}</div>
                                            <div class="text-xs text-gray-500 line-clamp-1 max-w-[200px]">{{ condo.address }}</div>
                                        </div>
                                    </Link>
                            </TableCell>
                            <TableCell class="text-xs font-medium text-gray-900">
                                {{ condo.email }}
                            </TableCell>
                            <TableCell class="text-xs text-gray-500 font-medium whitespace-nowrap">
                                {{ condo.phone }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="condo.plan_type === 'pro' ? 'default' : 'secondary'" class="capitalize text-dark font-bold border-gray-400">
                                    {{ condo.plan_type }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full" :class="condo.is_active ? 'bg-green-500' : 'bg-red-500'"></span>
                                    <span class="text-xs font-bold" :class="condo.is_active ? 'text-green-700' : 'text-red-700'">
                                        {{ condo.is_active ? 'ACTIVO' : 'INACTIVO' }}
                                    </span>
                                </div>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <Link :href="condoRoutes.show(condo.id).url">
                                        <Button 
                                            variant="ghost" 
                                            size="sm" 
                                            class="h-8 gap-1.5 text-gray-500 hover:text-[#30ae81] border-transparent hover:border-[#30ae81]/20 hover:bg-[#30ae81]/5 shadow-none"
                                        >
                                            <Eye class="w-4 h-4" />
                                            <span class="text-xs">Ver</span>
                                        </Button>
                                    </Link>
                                    <Link :href="condoRoutes.edit(condo.id).url">
                                        <Button variant="ghost" size="sm" class="h-8 gap-1.5 text-violet-600 hover:bg-violet-50 hover:text-violet-700 border-transparent shadow-none transition-all">
                                            <Pencil class="w-4 h-4" />
                                            <span class="text-xs">Editar</span>
                                        </Button>
                                    </Link>
                                </div>
                            </TableCell>
                        </TableRow>

                        <TableRow v-if="condominiums.data.length === 0">
                            <TableCell colspan="5" class="h-64 text-center">
                                <div class="flex flex-col items-center justify-center text-gray-500">
                                    <Building2 class="w-12 h-12 text-gray-200 mb-4" />
                                    <p class="text-lg font-medium text-gray-900">No hay condominios registrados</p>
                                    <p class="text-sm">Comienza agregando el primero con el botón superior.</p>
                                </div>
                            </TableCell>
                        </TableRow>

                        

                    </TableBody>
                    <!-- <TableFooter>
                        <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between bg-gray-50/50">
                            <p class="text-sm text-gray-600 font-medium">
                                Mostrando {{ condominiums.from || 0 }} - {{ condominiums.to || 0 }} de {{ condominiums.total }} registros
                            </p>
                            <div class="flex gap-1">
                                <template v-for="(link, k) in condominiums.links" :key="k">
                                    <Link
                                        v-if="link.url"
                                        :href="link.url"
                                        v-html="link.label"
                                        class="px-3 py-1.5 text-xs font-bold rounded-lg border transition-all"
                                        :class="{
                                            'bg-[#30ae81] text-white border-[#30ae81] shadow-sm': link.active,
                                            'bg-white text-gray-700 border-gray-300 hover:bg-gray-50': !link.active
                                        }"
                                    />
                                    <span 
                                        v-else 
                                        v-html="link.label" 
                                        class="px-3 py-1.5 text-xs font-bold text-gray-400 bg-gray-50 border border-gray-200 rounded-lg cursor-not-allowed"
                                    ></span>
                                </template>
                            </div>
                        </div>

                    </TableFooter> -->
                </Table>
                    <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between bg-gray-50/50">
                        <p class="text-sm text-gray-600 font-medium">
                            Mostrando <span class="font-bold text-gray-900">{{ condominiums.from || 0 }}</span> - 
                            <span class="font-bold text-gray-900">{{ condominiums.to || 0 }}</span> de 
                            <span class="font-bold text-gray-900">{{ condominiums.total }}</span> registros
                        </p>
                        
                        <nav class="flex gap-1" aria-label="Paginación">
                            <template v-for="(link, k) in condominiums.links" :key="k">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    v-html="link.label"
                                    class="px-3 py-1.5 text-xs font-bold rounded-lg border transition-all min-w-[32px] text-center"
                                    :class="{
                                        'bg-[#30ae81] text-white border-[#30ae81] shadow-sm': link.active,
                                        'bg-white text-gray-700 border-gray-300 hover:bg-gray-50 hover:border-gray-400': !link.active
                                    }"
                                />
                                <span 
                                    v-else 
                                    v-html="link.label" 
                                    class="px-3 py-1.5 text-xs font-bold text-gray-400 bg-gray-50 border border-gray-200 rounded-lg cursor-not-allowed min-w-[32px] text-center"
                                ></span>
                            </template>
                        </nav>
                    </div>

            </div>
            </div>

            <!-- Modal de Visualización -->
            <Dialog v-model:open="isViewModalOpen">
                <DialogContent class="sm:max-w-[700px] p-0 overflow-hidden border border-gray-300 shadow-2xl">
                    <div v-if="selectedCondo" class="flex flex-col">
                        <!-- Header del Modal -->
                        <div class="bg-gray-50/50 p-8 border-b border-gray-100 flex items-center justify-between">
                            <div class="flex items-center gap-4">
                                <div class="w-14 h-14 rounded-2xl bg-white border border-gray-300 flex items-center justify-center overflow-hidden flex-shrink-0">
                                    <img v-if="selectedCondo.logo_url" :src="selectedCondo.logo_url" class="w-full h-full object-cover" />
                                    <Building2 v-else class="w-7 h-7 text-[#30ae81]" />
                                </div>
                                <div>
                                    <DialogTitle class="text-2xl font-bold text-gray-900 line-clamp-1">{{ selectedCondo.name }}</DialogTitle>
                                    <DialogDescription class="text-gray-500">Detalles de registro y contacto.</DialogDescription>
                                </div>
                            </div>
                            <Badge :variant="selectedCondo.plan_type === 'pro' ? 'default' : 'secondary'" class="capitalize px-3 py-1 text-xs border-gray-400">
                                {{ selectedCondo.plan_type }}
                            </Badge>
                        </div>

                        <!-- Contenido del Modal -->
                        <div class="p-8 grid grid-cols-1 md:grid-cols-2 gap-8 bg-white">
                            <div class="space-y-6">
                                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b pb-2">Administradores Asignados</h3>
                                
                                <div v-if="selectedCondo.admins && selectedCondo.admins.length > 0" class="space-y-3">
                                    <div v-for="admin in selectedCondo.admins" :key="admin.id" class="flex items-center justify-between p-3 rounded-xl bg-gray-50 border border-gray-100 group">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-full bg-violet-100 text-violet-600 flex items-center justify-center font-bold text-xs">
                                                {{ admin.name.charAt(0) }}
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-gray-900 leading-tight">{{ admin.name }}</p>
                                                <p class="text-[10px] text-gray-500 lowercase">{{ admin.email }}</p>
                                            </div>
                                        </div>
                                        <Button variant="ghost" size="sm" class="opacity-0 group-hover:opacity-100 h-7 w-7 p-0 text-red-500">
                                            <Plus class="w-3.5 h-3.5 rotate-45" />
                                        </Button>
                                    </div>
                                </div>
                                <div v-else class="p-4 rounded-xl bg-gray-50 border border-dashed border-gray-300 text-center">
                                    <p class="text-xs text-gray-500 font-medium italic">Sin administradores asignados.</p>
                                </div>

                                <div class="p-5 rounded-2xl bg-[#30ae81]/5 border border-[#30ae81]/20 space-y-4 shadow-sm">
                                    <h4 class="text-[10px] font-black text-[#30ae81] uppercase tracking-tighter">Añadir Administrador</h4>
                                    <div class="grid gap-3">
                                        <Input v-model="adminForm.name" placeholder="Nombre completo" class="h-9 text-xs border-gray-300 bg-white" required />
                                        <Input v-model="adminForm.email" type="email" placeholder="Correo electrónico" class="h-9 text-xs border-gray-300 bg-white" required />
                                        <Button 
                                            class="h-9 w-full bg-[#30ae81] hover:bg-[#268d6a] text-white text-xs gap-2 font-bold shadow-md shadow-green-100" 
                                            @click="handleAddAdmin"
                                            :disabled="adminForm.processing"
                                        >
                                            <Plus class="w-3.5 h-3.5" />
                                            Asignar Ahora
                                        </Button>
                                    </div>
                                    <div v-if="adminForm.errors.email" class="text-[10px] text-red-500 font-bold bg-white px-2 py-1 rounded border border-red-100">{{ adminForm.errors.email }}</div>
                                </div>
                            </div>

                            <div class="space-y-6">
                                <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Estado Operativo</h3>
                                
                                <div class="p-4 rounded-xl bg-gray-50 border border-gray-100 space-y-4 shadow-inner">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs text-gray-500 font-bold uppercase">Estado</span>
                                        <div class="flex items-center gap-2">
                                            <span class="w-2.5 h-2.5 rounded-full" :class="selectedCondo.is_active ? 'bg-green-500' : 'bg-red-500'"></span>
                                            <span class="text-[10px] font-black tracking-tighter" :class="selectedCondo.is_active ? 'text-green-700' : 'text-red-700'">
                                                {{ selectedCondo.is_active ? 'HABILITADO' : 'SUSPENDIDO' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs text-gray-500 font-medium">Capacidad</span>
                                        <span class="text-xs font-bold text-gray-900">Ilimitada</span>
                                    </div>
                                </div>

                                <div v-if="selectedCondo.plan_type === 'pro'" class="p-4 bg-green-50 border border-green-100 rounded-xl flex gap-3">
                                    <ShieldCheck class="w-5 h-5 text-green-600 flex-shrink-0" />
                                    <p class="text-[11px] text-green-800 leading-normal">Este condominio tiene acceso a todas las funciones **Professional** habilitadas.</p>
                                </div>
                                <div v-else class="p-4 bg-yellow-50 border border-yellow-100 rounded-xl flex gap-3">
                                    <ShieldAlert class="w-5 h-5 text-yellow-600 flex-shrink-0" />
                                    <p class="text-[11px] text-yellow-800 leading-normal">Plan **Gratuito**. Algunas métricas avanzadas y Reportes PDF no están disponibles.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="p-6 bg-gray-50/50 border-t border-gray-100 flex items-center justify-end gap-3">
                            <Button variant="outline" @click="isViewModalOpen = false">Cerrar</Button>
                            <Link :href="condoRoutes.edit(selectedCondo.id).url">
                                <Button class="bg-[#30ae81] hover:bg-[#268d6a] text-white">Editar Información</Button>
                            </Link>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>
        </div>
    </AppLayout>
</template>
