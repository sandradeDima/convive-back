<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, useForm, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';
import condoAdminRoutes from '@/routes/condo-admins';
import axios from 'axios';
import Swal from 'sweetalert2';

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
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { ShieldCheck, Plus, Search, User, Trash2, CheckCircle2, Pencil } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface Condominium {
    id: number;
    name: string;
}

interface AdminUser {
    id: number;
    name: string;
    email: string;
    condominiums: Condominium[];
    created_at: string;
}

const props = defineProps<{
    admins: any; // Ahora es un objeto de paginación de Laravel
    filters: { search: string };
    condominiums: Array<any>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Gestores de Condominio',
        href: condoAdminRoutes.index().url,
    },
];

const isCreateModalOpen = ref(false);
const isEditModalOpen = ref(false);
const selectedAdminId = ref<number | null>(null);

const searchQuery = ref(props.filters.search || '');

// Observador para búsqueda en tiempo real (lado del servidor)
watch(searchQuery, (value) => {
    router.get(condoAdminRoutes.index().url, { search: value }, {
        preserveState: true,
        replace: true
    });
});


const form = useForm({
    name: '',
    email: '',
    condominium_ids: [] as number[],
});

const editForm = useForm({
    name: '',
    email: '',
    condominium_ids: [] as number[],
});

const toggleCondominium = (formType: 'create' | 'edit', id: number) => {
    const targetForm = formType === 'create' ? form : editForm;
    const index = targetForm.condominium_ids.indexOf(id);
    if (index > -1) {
        targetForm.condominium_ids.splice(index, 1);
    } else {
        targetForm.condominium_ids.push(id);
    }
};


const submit = async () => {
    // Check if any condominiums are selected
    const hasCondominiums = form.condominium_ids && form.condominium_ids.length > 0;

    // CASE A: No condominiums selected -> Save directly without invitation
    if (!hasCondominiums) {
        form.post(condoAdminRoutes.store().url, {
            onSuccess: () => {
                isCreateModalOpen.value = false;
                form.reset();
            },
        });
        return;
    }

    // CASE B: Condominiums selected -> Check if invitation is needed
    try {
        // Check if user needs invitation
        const response = await axios.post('/check-admin-status', { email: form.email });
        
        if (response.data.needs_invite) {
            // Show confirmation dialog
            const result = await Swal.fire({
                title: 'Usuario Nuevo',
                text: 'Este administrador no tiene contraseña establecida. Se enviará un correo de invitación automática. ¿Continuar?',
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#30ae81',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Enviar Invitación y Asignar',
                cancelButtonText: 'Cancelar',
                target: 'body',
            });

            if (!result.isConfirmed) {
                return; // User cancelled
            }
        }

        // Proceed with form submission
        form.post(condoAdminRoutes.store().url, {
            onSuccess: () => {
                isCreateModalOpen.value = false;
                form.reset();
            },
        });
    } catch (error) {
        console.error('Error checking admin status:', error);
        // If check fails, proceed anyway
        form.post(condoAdminRoutes.store().url, {
            onSuccess: () => {
                isCreateModalOpen.value = false;
                form.reset();
            },
        });
    }
};

const openEditModal = (admin: AdminUser) => {
    selectedAdminId.value = admin.id;
    editForm.name = admin.name;
    editForm.email = admin.email;
    editForm.condominium_ids = admin.condominiums.map(c => c.id);
    isEditModalOpen.value = true;
};


const updateAdmin = async () => {
    if (!selectedAdminId.value) return;
    
    // Check if any condominiums are selected
    const hasCondominiums = editForm.condominium_ids && editForm.condominium_ids.length > 0;

    // CASE A: No condominiums selected -> Save directly without invitation
    if (!hasCondominiums) {
        editForm.put(condoAdminRoutes.update(selectedAdminId.value).url, {
            onSuccess: () => {
                isEditModalOpen.value = false;
                editForm.reset();
            },
        });
        return;
    }

    // CASE B: Condominiums selected -> Check if invitation is needed
    try {
        // Check if user needs invitation
        const response = await axios.post('/check-admin-status', { email: editForm.email });
        
        if (response.data.needs_invite) {
            // Show confirmation dialog
            const result = await Swal.fire({
                title: 'Usuario Nuevo',
                text: 'Este administrador no tiene contraseña establecida. Se enviará un correo de invitación automática. ¿Continuar?',
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#30ae81',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Enviar Invitación y Asignar',
                cancelButtonText: 'Cancelar',
                target: 'body',
            });

            if (!result.isConfirmed) {
                return; // User cancelled
            }
        }

        // Proceed with form submission
        editForm.put(condoAdminRoutes.update(selectedAdminId.value).url, {
            onSuccess: () => {
                isEditModalOpen.value = false;
                editForm.reset();
            },
        });
    } catch (error) {
        console.error('Error checking admin status:', error);
        // If check fails, proceed anyway
        editForm.put(condoAdminRoutes.update(selectedAdminId.value).url, {
            onSuccess: () => {
                isEditModalOpen.value = false;
                editForm.reset();
            },
        });
    }
};

const deleteAdmin = (id: number) => {
    if (confirm('¿Estás seguro de remover los accesos de este administrador?')) {
        router.delete(condoAdminRoutes.destroy(id).url);
    }
};

const validaeIsAdmin = (email: string) => {
    return props.admins.data.find((admin: AdminUser) => admin.email === email)?.is_platform_admin;
};

</script>

<template>
    <Head title="Gestión de Administradores" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
            <!-- Header con Acciones -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-1">Gestores de Condominio</h1>
                    <p class="text-gray-500 text-sm">Gestiona el personal con acceso administrativo a los condominios.</p>
                </div>

                <Dialog v-model:open="isCreateModalOpen">
                    <DialogTrigger as-child>
                        <Button class="bg-[#30ae81] hover:bg-[#268d6a] text-white gap-2 shadow-md shadow-green-100">
                            <Plus class="w-4 h-4" />
                            Nuevo Administrador
                        </Button>
                    </DialogTrigger>
                    <DialogContent class="sm:max-w-[550px] border border-gray-300">
                        <DialogHeader>
                            <DialogTitle class="text-xl font-bold">Registrar Administrador</DialogTitle>
                            <DialogDescription>
                                Se creará un acceso global. Podrás asignarlo a múltiples propiedades.
                            </DialogDescription>
                        </DialogHeader>
                        <form @submit.prevent="submit" class="grid gap-6 py-4">
                            <div class="grid gap-2">
                                <Label for="name" class="font-bold text-gray-700">Nombre Completo</Label>
                                <Input id="name" v-model="form.name" placeholder="Ej: Juan Pérez" required class="border-gray-400" />
                                <div v-if="form.errors.name" class="text-xs text-red-500 font-medium">{{ form.errors.name }}</div>
                            </div>
                            <div class="grid gap-2">
                                <Label for="email" class="font-bold text-gray-700">Correo Electrónico</Label>
                                <Input id="email" type="email" v-model="form.email" placeholder="admin@ejemplo.com" required class="border-gray-400" />
                                <div v-if="form.errors.email" class="text-xs text-red-500 font-medium">{{ form.errors.email }}</div>
                            </div>
                            
                            <div class="grid gap-3">
                                <Label class="font-bold text-gray-700">Asignar Propiedades</Label>
                                <div class="grid grid-cols-2 gap-2 max-h-[200px] overflow-y-auto p-3 bg-gray-50 rounded-xl border border-gray-200">
                                    <div 
                                        v-for="condo in condominiums" 
                                        :key="condo.id"
                                        @click="toggleCondominium('create', condo.id)"
                                        class="flex items-center gap-2 p-2 rounded-lg border cursor-pointer transition-all"
                                        :class="form.condominium_ids.includes(condo.id) 
                                            ? 'bg-green-50 border-[#30ae81] text-[#30ae81]' 
                                            : 'bg-white border-gray-200 text-gray-600 hover:border-gray-400'"
                                    >
                                        <CheckCircle2 v-if="form.condominium_ids.includes(condo.id)" class="w-4 h-4" />
                                        <div v-else class="w-4 h-4 rounded-full border border-gray-300"></div>
                                        <span class="text-xs font-bold truncate">{{ condo.name }}</span>
                                    </div>
                                </div>
                                <div v-if="form.errors.condominium_ids" class="text-xs text-red-500 font-medium">{{ form.errors.condominium_ids }}</div>
                            </div>

                            <DialogFooter class="bg-gray-50 -mx-6 -mb-6 p-6 mt-2 border-t border-gray-100">
                                <Button type="button" variant="outline" @click="isCreateModalOpen = false">Cancelar</Button>
                                <Button type="submit" class="bg-[#30ae81] hover:bg-[#268d6a] text-white px-8 font-bold" :disabled="form.processing">
                                    {{ form.processing ? 'Procesando...' : 'Crear Acceso' }}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>

                <!-- Modal de Edición -->
                <Dialog v-model:open="isEditModalOpen">
                    <DialogContent 
                        @openAutoFocus.prevent
                        class="sm:max-w-[550px] border border-gray-300">
                        <DialogHeader>
                            <DialogTitle class="text-xl font-bold">Editar Gestor</DialogTitle>
                            <DialogDescription>
                                Actualiza la información del administrador y sus propiedades asignadas.
                            </DialogDescription>
                        </DialogHeader>
                        <form @submit.prevent="updateAdmin" class="grid gap-6 py-4">
                            <div class="grid gap-2">
                                <Label for="edit-name" class="font-bold text-gray-700">Nombre Completo</Label>
                                <Input id="edit-name" v-model="editForm.name" placeholder="Ej: Juan Pérez" required class="border-gray-400" />
                                <div v-if="editForm.errors.name" class="text-xs text-red-500 font-medium">{{ editForm.errors.name }}</div>
                            </div>
                            <div class="grid gap-2">
                                <Label for="edit-email" class="font-bold text-gray-700">Correo Electrónico</Label>
                                <Input id="edit-email" type="email" v-model="editForm.email" placeholder="admin@ejemplo.com" required class="border-gray-400" :disabled="validaeIsAdmin(editForm.email)" />
                                <div v-if="editForm.errors.email" class="text-xs text-red-500 font-medium">{{ editForm.errors.email }}</div>
                            </div>
                            
                            <div class="grid gap-3">
                                <Label class="font-bold text-gray-700">Asignar Propiedades</Label>
                                <div class="grid grid-cols-2 gap-2 max-h-[200px] overflow-y-auto p-3 bg-gray-50 rounded-xl border border-gray-200">
                                    <div 
                                        v-for="condo in condominiums" 
                                        :key="condo.id"
                                        @click="toggleCondominium('edit', condo.id)"
                                        class="flex items-center gap-2 p-2 rounded-lg border cursor-pointer transition-all"
                                        :class="editForm.condominium_ids.includes(condo.id) 
                                            ? 'bg-green-50 border-[#30ae81] text-[#30ae81]' 
                                            : 'bg-white border-gray-200 text-gray-600 hover:border-gray-400'"
                                    >
                                        <CheckCircle2 v-if="editForm.condominium_ids.includes(condo.id)" class="w-4 h-4" />
                                        <div v-else class="w-4 h-4 rounded-full border border-gray-300"></div>
                                        <span class="text-xs font-bold truncate">{{ condo.name }}</span>
                                    </div>
                                </div>
                                <div v-if="editForm.errors.condominium_ids" class="text-xs text-red-500 font-medium">{{ editForm.errors.condominium_ids }}</div>
                            </div>

                            <DialogFooter class="bg-gray-50 -mx-6 -mb-6 p-6 mt-2 border-t border-gray-100">
                                <Button type="button" variant="outline" @click="isEditModalOpen = false">Cancelar</Button>
                                <Button type="submit" class="bg-violet-600 hover:bg-violet-700 text-white px-8 font-bold" :disabled="editForm.processing">
                                    {{ editForm.processing ? 'Guardando...' : 'Guardar Cambios' }}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            </div>

            <!-- Tabla de Administradores -->
            <div class="bg-white rounded-xl border border-gray-300 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-gray-100 flex items-center gap-4">
                    <div class="relative flex-1 max-w-sm">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                        <Input v-model="searchQuery" placeholder="Buscar por nombre o email..." class="pl-10 border-gray-400" />
                    </div>
                </div>
                <div class="p-4">
                    <Table>
                        <TableHeader>
                            <TableRow class="bg-violet-500 hover:bg-violet-600 border-none rounded-t-lg">
                                <TableHead class="text-white font-bold rounded-tl-lg">Administrador</TableHead>
                                <TableHead class="text-white font-bold">Propiedades asignadas</TableHead>
                                <TableHead class="text-white font-bold">Fecha Registro</TableHead>
                                <TableHead class="text-white font-bold text-right rounded-tr-lg">Acciones</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow 
                                v-for="(admin, index) in admins.data" 
                                :key="admin.id"
                                :class="index % 2 === 0 ? 'bg-white' : 'bg-[#cbcbcb]'"
                            >
                                <TableCell>
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-violet-100 text-violet-600 flex items-center justify-center font-bold border border-violet-200">
                                            {{ admin.name.charAt(0).toUpperCase() }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-gray-900 leading-tight">{{ admin.name }}</div>
                                            <div class="text-xs text-gray-500 lowercase">{{ admin.email }}</div>
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <div class="flex flex-wrap gap-1.5 max-w-[400px]">
                                        <Badge 
                                            v-for="condo in admin.condominiums" 
                                            :key="condo.id"
                                            variant="outline"
                                            class="bg-white text-[10px] font-bold border-gray-400 px-2 py-0.5 whitespace-nowrap text-[#30ae81]"
                                        >
                                            {{ condo.name }}
                                        </Badge>
                                        <span v-if="admin.condominiums.length === 0" class="text-xs italic text-gray-400 font-medium">Sin propiedades</span>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <span class="text-xs font-bold text-gray-600 uppercase">
                                        {{ new Date(admin.created_at).toLocaleDateString('es-ES') }}
                                    </span>
                                </TableCell>
                                <TableCell class="text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <Button 
                                            variant="ghost" 
                                            size="sm" 
                                            class="h-8 gap-1.5 text-violet-600 hover:bg-violet-50 hover:text-violet-700 rounded-lg cursor-pointer transition-all px-3"
                                            @click="openEditModal(admin)"
                                        >
                                            <Pencil class="w-4 h-4" />
                                            <span class="text-xs">Editar</span>
                                        </Button>
                                        <Button  v-if="!admin.is_platform_admin"
                                            variant="ghost" 
                                            size="sm" 
                                            class="h-8 w-8 p-0 text-red-500 hover:bg-red-50 hover:text-red-700 rounded-lg cursor-pointer transition-all"
                                            @click="deleteAdmin(admin.id)"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>

                            <TableRow v-if="admins.data.length === 0">
                                <TableCell colspan="4" class="h-64 text-center">
                                    <div class="flex flex-col items-center justify-center text-gray-500">
                                        <User class="w-12 h-12 text-gray-200 mb-4" />
                                        <p class="text-lg font-bold text-gray-900">No hay administradores registrados</p>
                                        <p class="text-sm">Añade el primero para comenzar la gestión global.</p>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>

                    <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between bg-gray-50/50 rounded-b-xl">
                        <p class="text-sm text-gray-600 font-medium">
                            Mostrando <span class="font-bold text-gray-900">{{ admins.from || 0 }}</span> - 
                            <span class="font-bold text-gray-900">{{ admins.to || 0 }}</span> de 
                            <span class="font-bold text-gray-900">{{ admins.total }}</span> administradores
                        </p>
                        
                        <nav class="flex gap-1">
                            <template v-for="(link, k) in admins.links" :key="k">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    v-html="link.label"
                                    class="px-3 py-1.5 text-xs font-bold rounded-lg border transition-all min-w-[32px] text-center"
                                    :class="{
                                        'bg-[#30ae81] text-white border-[#30ae81] shadow-sm': link.active,
                                        'bg-white text-gray-700 border-gray-300 hover:bg-gray-50': !link.active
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
        </div>
    </AppLayout>
</template>
