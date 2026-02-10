<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineProps<{
    status?: string;
}>();
</script>

<template>
    <AuthLayout
        title="Recuperar Contraseña"
        description="Ingresa tu correo para recibir un enlace de recuperación"
    >
        <Head title="Recuperar Contraseña" />

        <div
            v-if="status"
            class="mb-4 text-center text-sm font-medium text-[#30ae81]"
        >
            {{ status }}
        </div>

        <div class="space-y-6">
            <Form v-bind="email.form()" v-slot="{ errors, processing }">
                <div class="grid gap-2">
                    <Label for="email" class="text-gray-700">Correo Electrónico</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        autocomplete="off"
                        autofocus
                        placeholder="correo@ejemplo.com"
                        class="focus-visible:ring-[#30ae81] focus-visible:ring-2"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="my-6 flex items-center justify-start">
                    <Button
                        class="w-full bg-[#30ae81] hover:bg-[#268d6a] text-white"
                        :disabled="processing"
                        data-test="email-password-reset-link-button"
                    >
                        <Spinner v-if="processing" />
                        Enviar Enlace de Recuperación
                    </Button>
                </div>
            </Form>

            <div class="space-x-1 text-center text-sm text-gray-600">
                <span>O regresa a</span>
                <TextLink 
                    :href="login()"
                    class="text-[#30ae81] hover:text-[#268d6a] font-medium"
                >
                    iniciar sesión
                </TextLink>
            </div>
        </div>
    </AuthLayout>
</template>
