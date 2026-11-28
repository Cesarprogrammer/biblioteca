<template>
    <v-main class="d-flex align-center justify-center login-fondo">
        <v-container class="pa-4" style="max-width: 440px">
            <div class="text-center mb-6">
                <v-avatar color="primary" size="64" rounded="xl" class="mb-3">
                    <v-icon icon="mdi-bookshelf" size="36" />
                </v-avatar>
                <h1 class="text-h4 font-weight-bold font-display">{{ sitio.nombre }}</h1>
                <p class="text-medium-emphasis">Panel de la librería · acceso del personal</p>
            </div>

            <v-card class="pa-2" rounded="xl" elevation="3">
                <v-card-text>
                    <v-alert v-if="error" type="error" variant="tonal" density="compact" class="mb-4">
                        {{ error }}
                    </v-alert>

                    <v-form ref="form" @submit.prevent="entrar">
                        <v-text-field
                            v-model="credenciales.email"
                            label="Correo electrónico"
                            type="email"
                            prepend-inner-icon="mdi-email-outline"
                            autocomplete="username"
                            autofocus
                            :rules="[requerido, emailValido]"
                            :error-messages="errores.email"
                            class="mb-2"
                        />
                        <v-text-field
                            v-model="credenciales.password"
                            label="Contraseña"
                            :type="verPassword ? 'text' : 'password'"
                            prepend-inner-icon="mdi-lock-outline"
                            :append-inner-icon="verPassword ? 'mdi-eye-off' : 'mdi-eye'"
                            autocomplete="current-password"
                            :rules="[requerido]"
                            :error-messages="errores.password"
                            @click:append-inner="verPassword = !verPassword"
                        />
                        <v-checkbox v-model="credenciales.remember" label="Recordarme" density="compact" hide-details class="mb-4" />

                        <v-btn type="submit" color="primary" size="large" block :loading="cargando">
                            Entrar
                        </v-btn>
                    </v-form>
                </v-card-text>
            </v-card>

            <p class="text-center text-caption text-medium-emphasis mt-4">
                Demo: admin@biblioteca.com / password
            </p>
            <div class="text-center mt-2">
                <v-btn to="/" variant="text" size="small" prepend-icon="mdi-arrow-left">Volver a la web</v-btn>
            </div>
        </v-container>
    </v-main>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { erroresValidacion, mensajeError } from '@/api/http';
import sitio from '@/config/sitio';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const form = ref(null);
const credenciales = reactive({ email: '', password: '', remember: false });
const verPassword = ref(false);
const cargando = ref(false);
const error = ref('');
const errores = ref({});

const requerido = (v) => !!v || 'Campo obligatorio';
const emailValido = (v) => /.+@.+\..+/.test(v) || 'Correo no válido';

async function entrar() {
    const { valid } = await form.value.validate();
    if (!valid) return;

    cargando.value = true;
    error.value = '';
    errores.value = {};

    try {
        await auth.login(credenciales);
        router.replace(route.query.redirect || { name: 'dashboard' });
    } catch (e) {
        errores.value = erroresValidacion(e);
        if (!Object.keys(errores.value).length) {
            const estado = e.response?.status;
            error.value =
                estado === 429 ? 'Demasiados intentos seguidos. Espera un minuto y vuelve a probar.'
                : estado === 419 ? 'La sesión caducó. Recarga la página (Ctrl+F5) e inténtalo de nuevo.'
                : mensajeError(e, 'No se pudo iniciar sesión.');
        }
    } finally {
        cargando.value = false;
    }
}
</script>

<style scoped>
.login-fondo {
    min-height: 100vh;
    background: linear-gradient(135deg, rgb(var(--v-theme-primary), 0.12), rgb(var(--v-theme-secondary), 0.12));
}
</style>
