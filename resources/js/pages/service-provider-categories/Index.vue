<script setup lang="ts">
import { Head, useForm, router,Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { ref, watch } from 'vue';
import { Tags, Plus, Pencil, Trash2, Wrench } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { dashboard } from '@/routes';
import spCategoryRoutes from '@/routes/service-provider-categories';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Categorías de Proveedores', href: spCategoryRoutes.index().url },
];

interface Category {
    id: number;
    name: string;
    icon: string;
    providers_count: number;
}
interface PaginationLinks {
    url: string | null;
    label: string;
    active: boolean;
}
interface CategoriesResponse {
    data: Category[];
    links: PaginationLinks[];
    from: number;
    to: number;
    total: number;
}


const props = defineProps<{
    categories: CategoriesResponse; // Cambiado de array a objeto de respuesta
    filters: { search: string };
}>();

// ── Form state ──────────────────────────────────────
const showDialog = ref(false);
const editingCategory = ref<Category | null>(null);

const form = useForm({
    name: '',
    icon: 'build',
});

const searchQuery = ref(props.filters.search || '');

// Watcher para buscar en tiempo real
watch(searchQuery, (value) => {
    router.get(spCategoryRoutes.index().url, { search: value }, {
        preserveState: true,
        replace: true
    });
})

const availableIcons = [
    { value: 'electrical_services', label: 'Electricidad' },
    { value: 'plumbing', label: 'Plomería' },
    { value: 'format_paint', label: 'Pintura' },
    { value: 'lock', label: 'Cerrajería' },
    { value: 'ac_unit', label: 'Aire Acondicionado' },
    { value: 'grass', label: 'Jardinería' },
    { value: 'build', label: 'General' },
    { value: 'cleaning_services', label: 'Limpieza' },
    { value: 'pest_control', label: 'Fumigación' },
    { value: 'local_shipping', label: 'Mudanzas' },
    { value: 'roofing', label: 'Techos' },
    { value: 'carpenter', label: 'Carpintería' },
];

function openCreate() {
    editingCategory.value = null;
    form.reset();
    showDialog.value = true;
}

function openEdit(category: Category) {
    editingCategory.value = category;
    form.name = category.name;
    form.icon = category.icon;
    showDialog.value = true;
}

function submitForm() {
    if (editingCategory.value) {
        form.put(spCategoryRoutes.update(editingCategory.value.id).url, {
            onSuccess: () => {
                showDialog.value = false;
                form.reset();
            },
        });
    } else {
        form.post(spCategoryRoutes.store().url, {
            onSuccess: () => {
                showDialog.value = false;
                form.reset();
            },
        });
    }
}

function deleteCategory(category: Category) {
    if (!confirm(`¿Estás seguro de eliminar la categoría "${category.name}"?`)) return;
    router.delete(spCategoryRoutes.destroy(category.id).url);
}


</script>

<template>
    <Head title="Categorías de Proveedores" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-8 p-8 max-w-5xl w-full">

            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-black text-gray-900 tracking-tight">Categorías de Proveedores</h1>
                    <p class="text-gray-500 font-medium text-sm">Gestiona las categorías disponibles para todos los condominios</p>
                </div>
               <div class="flex items-center gap-3">
                    <Input 
                        v-model="searchQuery"
                        placeholder="Buscar categoría..." 
                        class="max-w-xs bg-white border-gray-200"
                    />
                    <Button @click="openCreate" class="bg-[#30ae81] hover:bg-[#279a72] text-white font-bold gap-2 shrink-0">
                        <Plus class="w-4 h-4" />
                        Nueva Categoría
                    </Button>
                </div>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-3xl border border-gray-200 shadow-sm overflow-hidden">
              
                <Table>
                    <TableHeader>
                        <TableRow class="bg-gray-50/50 text-white border-gray-100 hover:bg-gray-50/50">
                            <TableHead class="font-black text-white text-xs h-10 px-6 w-[10%]">ICONO</TableHead>
                            <TableHead class="font-black text-white text-xs h-10 w-[45%]">NOMBRE</TableHead>
                            <TableHead class="font-black text-white text-xs h-10 w-[25%]">PROVEEDORES</TableHead>
                            <TableHead class="font-black text-white text-xs h-10 text-right px-6 w-[20%]">ACCIONES</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="category in categories.data" :key="category.id" class="border-gray-50 hover:bg-gray-50">
                            <TableCell class="px-6 py-4">
                                <div class="w-9 h-9 rounded-xl bg-[#30ae81]/10 text-[#30ae81] flex items-center justify-center border border-[#30ae81]/20">
                                    <Wrench class="w-4 h-4" />
                                </div>
                            </TableCell>
                            <TableCell>
                                <span class="font-bold text-gray-900 text-sm">{{ category.name }}</span>
                            </TableCell>
                            <TableCell>
                                <span class="text-xs font-bold text-gray-500 bg-gray-100 px-2 py-1 rounded-md">
                                    {{ category.providers_count }} proveedor(es)
                                </span>
                            </TableCell>
                            <TableCell class="text-right px-6">
                                <div class="flex items-center justify-end gap-2">
                                    <Button variant="ghost" size="sm" @click="openEdit(category)" class="text-blue-600 hover:bg-blue-50 h-8 w-8 p-0">
                                        <Pencil class="w-4 h-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        @click="deleteCategory(category)"
                                        class="text-red-500 hover:bg-red-50 h-8 w-8 p-0"
                                        :disabled="category.providers_count > 0"
                                    >
                                        <Trash2 class="w-4 h-4" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="categories.data.length === 0">
                            <TableCell colspan="4" class="h-40 text-center text-gray-400 italic font-medium">
                                No hay categorías registradas. Crea la primera.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>

                
                <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between bg-gray-50/50">
                        <p class="text-sm text-gray-600 font-medium">
                            Mostrando <span class="font-bold text-gray-900">{{ categories.from || 0 }}</span> - 
                            <span class="font-bold text-gray-900">{{ categories.to || 0 }}</span> de 
                            <span class="font-bold text-gray-900">{{ categories.total }}</span> registros
                        </p>
                        
                        <nav class="flex gap-1" aria-label="Paginación">
                            <template v-for="(link, k) in categories.links" :key="k">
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

        <!-- Create/Edit Dialog -->
        <Dialog v-model:open="showDialog">
            <DialogContent @openAutoFocus.prevent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="text-lg font-black">
                        {{ editingCategory ? 'Editar Categoría' : 'Nueva Categoría' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ editingCategory ? 'Modifica los datos de la categoría.' : 'Agrega una nueva categoría de proveedor de servicios.' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="space-y-5 py-2">
                    <div class="space-y-2">
                        <Label for="name" class="font-bold text-sm">Nombre</Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            placeholder="Ej: Electricidad, Plomería..."
                            :class="{ 'border-red-400': form.errors.name }"
                        />
                        <p v-if="form.errors.name" class="text-red-500 text-xs font-medium">{{ form.errors.name }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label class="font-bold text-sm">Icono</Label>
                        <div class="grid grid-cols-4 gap-2">
                            <button
                                v-for="icon in availableIcons"
                                :key="icon.value"
                                type="button"
                                @click="form.icon = icon.value"
                                :class="[
                                    'p-3 rounded-xl border-2 text-center text-xs font-medium transition-all',
                                    form.icon === icon.value
                                        ? 'border-[#30ae81] bg-[#30ae81]/10 text-[#30ae81]'
                                        : 'border-gray-200 text-gray-500 hover:border-gray-300'
                                ]"
                            >
                                {{ icon.label }}
                            </button>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="showDialog = false" class="font-bold">
                            Cancelar
                        </Button>
                        <Button type="submit" :disabled="form.processing" class="bg-[#30ae81] hover:bg-[#279a72] text-white font-bold">
                            {{ form.processing ? 'Guardando...' : (editingCategory ? 'Actualizar' : 'Crear') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
