<script setup lang="ts">
import { Head, useForm, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';
import { ArrowLeft, Save, Building2, Trash2, Plus, Loader2 } from 'lucide-vue-next';
import { ref } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { type BreadcrumbItem } from '@/types';
import condoRoutes from '@/routes/condominiums';
import { toast } from 'vue-sonner';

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
    administradores: {
        id: number;
        name: string;
        email: string;
    }[];
}

const props = defineProps<{
    condominium: Condominium;
    availableAdmins: {
        id: number;
        name: string;
        email: string;
    }[];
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
    {
        title: 'Editar',
        href: '#',
    },
];

const form = useForm({
    _method: 'PUT',
    name: props.condominium.name,
    address: props.condominium.address,
    email: props.condominium.email,
    phone: props.condominium.phone,
    logo: null as File | null,
    plan_type: props.condominium.plan_type,
    is_active: props.condominium.is_active,
});

const adminForm = useForm({
    admin_id: '' as number | string,
    name: '',
    email: '',
});

const showAdminDialog = ref(false);
const selectedAdminId = ref<number | string>('');

const handleFileChange = (e: Event) => {
    const target = e.target as HTMLInputElement;
    if (target.files?.length) {
        form.logo = target.files[0];
    }
};

const submit = () => {
    form.post(condoRoutes.update(props.condominium.id).url, {
        onSuccess: () => {
            // Inertia manejará la redirección
        },
    });
};

const assignAdmin = () => {
    const admin = props.availableAdmins.find(a => a.id === Number(selectedAdminId.value));
    if (!admin) return;

    adminForm.admin_id = admin.id;
    adminForm.name = admin.name;
    adminForm.email = admin.email;
    const url = `/condominiums/${props.condominium.id}/admins-assign`;

    adminForm.post(url, {
        onSuccess: () => {
            adminForm.reset();
            selectedAdminId.value = '';
            showAdminDialog.value = false;
        },
    });
};

const removeAdmin = (adminId: number) => {
    if (confirm('¿Estás seguro de que deseas remover a este administrador del condominio?')) {
        const url = `/condominiums/${props.condominium.id}/admins-remove/${adminId}`;
        router.delete(url);
    }
};
</script>

<template>
    <Head :title="`Editar Condominio - ${condominium.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-8 p-8 max-w-7xl">
            <div class="flex items-center gap-4">
                <Link :href="condoRoutes.index().url">
                    <Button variant="outline" size="icon" class="rounded-full">
                        <ArrowLeft class="w-4 h-4" />
                    </Button>
                </Link>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Editar Condominio</h1>
                    <p class="text-gray-500">Actualiza la información de la propiedad.</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-8 border border-gray-300 shadow-sm">
                <form @submit.prevent="submit" class="grid gap-6">
                    <div class="flex items-center gap-6 mb-4 pb-6 border-b border-gray-100">
                        <div class="w-20 h-20 rounded-2xl bg-white border border-gray-300 shadow-sm flex items-center justify-center overflow-hidden flex-shrink-0">
                            <img v-if="condominium.logo_url" :src="condominium.logo_url" class="w-full h-full object-cover" />
                            <Building2 v-else class="w-10 h-10 text-[#30ae81]" />
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-[#30ae81] uppercase tracking-tighter mb-1">PROPIEDAD SELECCIONADA</p>
                            <h2 class="text-2xl font-bold text-gray-900 truncate max-w-[400px]">{{ condominium.name }}</h2>
                            <p class="text-sm text-gray-500">{{ condominium.address }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="grid gap-2">
                            <Label for="name" class="text-sm font-semibold text-gray-700">Nombre del Condominio</Label>
                            <Input 
                                id="name" 
                                v-model="form.name" 
                                placeholder="Ej: Torres del Sol" 
                                required 
                                class="h-11 px-4 border-gray-400 focus:border-[#30ae81] focus:ring-[#30ae81]/20 transition-all"
                            />
                            <div v-if="form.errors.name" class="text-xs text-red-500 font-medium">{{ form.errors.name }}</div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="address" class="text-sm font-semibold text-gray-700">Dirección Completa</Label>
                            <Input 
                                id="address" 
                                v-model="form.address" 
                                placeholder="Av. Principal #123..." 
                                required 
                                class="h-11 px-4 border-gray-400 focus:border-[#30ae81] focus:ring-[#30ae81]/20 transition-all"
                            />
                            <div v-if="form.errors.address" class="text-xs text-red-500 font-medium">{{ form.errors.address }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="grid gap-2">
                            <Label for="email" class="text-sm font-semibold text-gray-700">Correo Electrónico</Label>
                            <Input 
                                id="email" 
                                type="email"
                                v-model="form.email" 
                                placeholder="admin@condo.com" 
                                required 
                                class="h-11 px-4 border-gray-400 focus:border-[#30ae81] focus:ring-[#30ae81]/20 transition-all"
                            />
                            <div v-if="form.errors.email" class="text-xs text-red-500 font-medium">{{ form.errors.email }}</div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="phone" class="text-sm font-semibold text-gray-700">Teléfono Directo</Label>
                            <Input 
                                id="phone" 
                                v-model="form.phone" 
                                placeholder="+58..." 
                                required 
                                class="h-11 px-4 border-gray-400 focus:border-[#30ae81] focus:ring-[#30ae81]/20 transition-all"
                            />
                            <div v-if="form.errors.phone" class="text-xs text-red-500 font-medium">{{ form.errors.phone }}</div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="logo" class="text-sm font-semibold text-gray-700">Actualizar Logo (Opcional)</Label>
                            <Input 
                                id="logo" 
                                type="file"
                                @change="handleFileChange"
                                accept="image/*"
                                class="h-11 border-gray-400 file:text-[#30ae81] file:font-semibold cursor-pointer"
                            />
                            <div v-if="form.errors.logo" class="text-xs text-red-500 font-medium">{{ form.errors.logo }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-6">
                        <div class="grid gap-2">
                            <Label for="plan_type" class="text-sm font-semibold text-gray-700">Tipo de Plan</Label>
                            <select 
                                id="plan_type" 
                                v-model="form.plan_type" 
                                class="flex h-11 w-full items-center justify-between rounded-md border border-gray-400 bg-white px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-[#30ae81]/20 focus:border-[#30ae81] transition-all"
                            >
                                <option value="free">Plan Gratuito</option>
                                <option value="pro">Plan Profesional</option>
                            </select>
                        </div>

                        <div class="grid gap-2">
                            <Label for="is_active" class="text-sm font-semibold text-gray-700">Estado del Sistema</Label>
                            <select 
                                id="is_active" 
                                v-model="form.is_active" 
                                class="flex h-11 w-full items-center justify-between rounded-md border border-gray-400 bg-white px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-[#30ae81]/20 focus:border-[#30ae81] transition-all font-medium"
                            >
                                <option :value="true">HABILITADO / ACTIVO</option>
                                <option :value="false">SUSPENDIDO / INACTIVO</option>
                            </select>
                        </div>
                    </div>

                    <div class="pt-6 mt-2 flex items-center justify-end gap-3 border-t border-gray-100">
                        <Link :href="condoRoutes.index().url">
                            <Button type="button" variant="ghost">
                                Cancelar
                            </Button>
                        </Link>
                        <Button 
                            type="submit" 
                            class="bg-[#30ae81] hover:bg-[#268d6a] text-white gap-2 px-8 h-11 shadow-md shadow-green-100 transition-all"
                            :disabled="form.processing"
                        >
                            <Save v-if="!form.processing" class="w-4 h-4" />
                            {{ form.processing ? 'Guardando cambios...' : 'Guardar Cambios' }}
                        </Button>
                    </div>
                </form>
            </div>

            <!-- Gestión de Administradores (Solo en Edición) -->
            <div class="bg-white rounded-2xl p-8 border border-gray-300 shadow-sm space-y-8">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900">Administradores Asignados</h2>
                    <p class="text-gray-500">Gestiona quién tiene acceso administrativo a este condominio.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div v-for="admin in condominium.admins" :key="admin.id" class="flex items-center justify-between p-4 rounded-2xl bg-gray-50 border border-gray-100 group hover:border-[#30ae81]/30 transition-all">
                        <div class="flex items-center gap-4">
                            <div class="w-10 h-10 rounded-full bg-violet-100 text-violet-600 flex items-center justify-center font-bold">
                                {{ admin.name.charAt(0) }}
                            </div>
                            <div>
                                <p class="text-sm font-bold text-gray-900 leading-tight">{{ admin.name }}</p>
                                <p class="text-[11px] text-gray-500 lowercase">{{ admin.email }}</p>
                            </div>
                        </div>
                        <Button 
                            variant="ghost" 
                            size="icon" 
                            class="text-red-400 hover:text-red-600 hover:bg-red-50 rounded-full"
                            title="Remover Administrador"
                            @click="removeAdmin(admin.id)"
                        >
                            <Trash2 class="w-4 h-4" />
                        </Button>
                    </div>

                    <!-- Card para Añadir Nuevo -->
                    <Dialog v-model:open="showAdminDialog">
                        <DialogTrigger as-child>
                            <div class="flex items-center justify-center p-6 rounded-2xl border-2 border-dashed border-gray-200 hover:border-[#30ae81] hover:bg-[#30ae81]/5 cursor-pointer transition-all group">
                                <div class="flex flex-col items-center gap-2">
                                    <div class="w-10 h-10 rounded-full bg-gray-50 group-hover:bg-[#30ae81]/10 flex items-center justify-center transition-colors">
                                        <Plus class="w-5 h-5 text-gray-400 group-hover:text-[#30ae81]" />
                                    </div>
                                    <span class="text-xs font-bold text-gray-400 group-hover:text-[#30ae81]">Añadir Administrador</span>
                                </div>
                            </div>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Asignar Administrador Existente</DialogTitle>
                                <DialogDescription>
                                    Selecciona un administrador de la base de datos para asignarlo a este condominio.
                                </DialogDescription>
                            </DialogHeader>
                            <form @submit.prevent="assignAdmin" class="grid gap-4 py-4">
                                <div class="grid gap-2">
                                    <Label for="admin_select">Seleccionar Administrador</Label>
                                    <select 
                                        id="admin_select" 
                                        v-model="selectedAdminId"
                                        class="flex h-11 w-full items-center justify-between rounded-md border border-gray-400 bg-white px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-[#30ae81]/20 focus:border-[#30ae81] transition-all"
                                        required
                                    >
                                        <option value="" disabled>Selecciona un administrador</option>
                                        <option v-for="admin in availableAdmins" :key="admin.id" :value="admin.id">
                                            {{ admin.name }} ({{ admin.email }})
                                        </option>
                                    </select>
                                    <div v-if="availableAdmins.length === 0" class="text-xs text-amber-600 font-medium">
                                        No hay más administradores disponibles para asignar.
                                    </div>
                                    <div v-if="adminForm.errors.email" class="text-xs text-red-500">{{ adminForm.errors.email }}</div>
                                </div>
                                <DialogFooter>
                                    <Button type="button" variant="ghost" @click="showAdminDialog = false">Cancelar</Button>
                                    <Button type="submit" class="bg-[#30ae81] hover:bg-[#268d6a]" :disabled="adminForm.processing || !selectedAdminId">
                                        {{ adminForm.processing ? 'Asignando...' : 'Asignar Administrador' }}
                                    </Button>
                                </DialogFooter>
                            </form>
                        </DialogContent>
                    </Dialog>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
