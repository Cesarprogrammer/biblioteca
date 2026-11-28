<template>
    <section class="acceso">
        <div class="contenedor acceso__grid">
            <!-- Lado editorial -->
            <div class="acceso__intro" v-revelar>
                <span class="eyebrow">Club de lectores</span>
                <h1 class="acceso__titulo font-display">
                    <template v-if="registro">Tu próxima historia<br /><em>empieza aquí.</em></template>
                    <template v-else>Hola de nuevo,<br /><em>lector.</em></template>
                </h1>
                <p class="acceso__texto">
                    Guarda tus favoritos, sigue tus pedidos y gana puntos con cada compra, cada reseña
                    y cada partida de «Primeras líneas».
                </p>

                <ul class="ventajas">
                    <li v-for="v in ventajas" :key="v.titulo">
                        <span class="ventajas__icono"><v-icon :icon="v.icono" size="20" /></span>
                        <div>
                            <strong>{{ v.titulo }}</strong>
                            <span>{{ v.texto }}</span>
                        </div>
                    </li>
                </ul>
            </div>

            <!-- Formulario -->
            <div class="tarjeta" v-revelar="120">
                <div class="selector" role="tablist">
                    <button type="button" role="tab" :aria-selected="!registro" :class="{ activo: !registro }" @click="cambiarModo(false)">Entrar</button>
                    <button type="button" role="tab" :aria-selected="registro" :class="{ activo: registro }" @click="cambiarModo(true)">
                        Crear cuenta <span class="selector__regalo">+50</span>
                    </button>
                </div>

                <v-alert v-if="esPersonal" type="info" variant="tonal" class="mb-4" rounded="lg">
                    <strong>Esa es una cuenta del personal.</strong>
                    Este acceso es para clientes de la tienda; el panel de gestión tiene su propia entrada.
                    <v-btn to="/login" color="primary" variant="flat" rounded="pill" size="small" class="mt-3 d-flex" prepend-icon="mdi-view-dashboard-outline">
                        Ir al acceso del personal
                    </v-btn>
                </v-alert>
                <v-alert v-else-if="error" type="error" variant="tonal" density="compact" class="mb-4" rounded="lg">{{ error }}</v-alert>

                <!-- Entrar -->
                <v-form v-if="!registro" ref="form" @submit.prevent="entrar">
                    <v-text-field
                        v-model="credenciales.usuario"
                        label="Correo electrónico"
                        type="email"
                        prepend-inner-icon="mdi-email-outline"
                        autocomplete="username"
                        variant="outlined"
                        rounded="lg"
                        autofocus
                        :rules="[requerido]"
                        :error-messages="errores.usuario"
                        class="mb-2"
                        @update:model-value="errores = {}"
                    />
                    <v-text-field
                        v-model="credenciales.password"
                        label="Contraseña"
                        :type="ver ? 'text' : 'password'"
                        prepend-inner-icon="mdi-lock-outline"
                        :append-inner-icon="ver ? 'mdi-eye-off' : 'mdi-eye'"
                        autocomplete="current-password"
                        variant="outlined"
                        rounded="lg"
                        :rules="[requerido]"
                        :error-messages="errores.password"
                        @click:append-inner="ver = !ver"
                    />
                    <v-checkbox v-model="credenciales.remember" label="Mantener la sesión iniciada" density="compact" hide-details class="mb-4" />
                    <v-btn type="submit" color="primary" size="x-large" block rounded="pill" :loading="cargando" append-icon="mdi-arrow-right">
                        Entrar
                    </v-btn>
                    <p class="demo">Demo: <code>ana.garcia@example.com</code> / <code>password</code></p>
                </v-form>

                <!-- Registro -->
                <v-form v-else ref="form" @submit.prevent="registrarse">
                    <v-row dense>
                        <v-col cols="12" sm="6">
                            <v-text-field v-model="nuevo.nombre" label="Nombre" variant="outlined" rounded="lg" autocomplete="given-name" autofocus
                                :rules="[requerido]" :error-messages="errores.nombre" />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-text-field v-model="nuevo.apellido" label="Apellido" variant="outlined" rounded="lg" autocomplete="family-name"
                                :rules="[requerido]" :error-messages="errores.apellido" />
                        </v-col>
                        <v-col cols="12">
                            <v-text-field v-model="nuevo.email" label="Correo electrónico" type="email" variant="outlined" rounded="lg" autocomplete="email"
                                prepend-inner-icon="mdi-email-outline" :rules="[requerido, (v) => /.+@.+\..+/.test(v) || 'Correo no válido']" :error-messages="errores.email" />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-text-field v-model="nuevo.password" label="Contraseña" type="password" variant="outlined" rounded="lg" autocomplete="new-password"
                                :rules="[requerido, (v) => v.length >= 8 || 'Mínimo 8 caracteres']" :error-messages="errores.password" />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-text-field v-model="nuevo.password_confirmation" label="Repítela" type="password" variant="outlined" rounded="lg" autocomplete="new-password"
                                :rules="[(v) => v === nuevo.password || 'No coincide']" />
                        </v-col>
                    </v-row>
                    <v-btn type="submit" color="primary" size="x-large" block rounded="pill" :loading="cargando" prepend-icon="mdi-gift-outline" class="mt-2">
                        Crear cuenta y recibir 50 puntos
                    </v-btn>
                </v-form>
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useSocioStore } from '@/stores/socio';
import { useNotifyStore } from '@/stores/notify';
import { erroresValidacion, mensajeError } from '@/api/http';
import vRevelar from '@/directives/revelar';

const socio = useSocioStore();
const notify = useNotifyStore();
const router = useRouter();
const route = useRoute();

const registro = computed(() => route.query.modo === 'registro');

const ventajas = [
    { icono: 'mdi-gift-outline', titulo: '50 puntos de bienvenida', texto: 'Para que tu primer libro te salga más barato.' },
    { icono: 'mdi-trophy-outline', titulo: 'Sube de nivel', texto: 'De «Lector curioso» a «Leyenda de las letras».' },
    { icono: 'mdi-heart-outline', titulo: 'Lista de deseos', texto: 'Guarda los libros que quieres leer después.' },
];

const form = ref(null);
const credenciales = reactive({ usuario: '', password: '', remember: true });
const nuevo = reactive({ nombre: '', apellido: '', email: '', password: '', password_confirmation: '' });
const ver = ref(false);
const cargando = ref(false);
const error = ref('');
const errores = ref({});
const esPersonal = ref(false);

const requerido = (v) => !!v || 'Campo obligatorio';

function cambiarModo(esRegistro) {
    error.value = '';
    errores.value = {};
    router.replace({ query: { ...route.query, modo: esRegistro ? 'registro' : undefined } });
}

function destino() {
    return route.query.redirect || { name: 'mi-cuenta' };
}

async function enviar(accion) {
    const { valid } = await form.value.validate();
    if (!valid) return;

    cargando.value = true;
    error.value = '';
    errores.value = {};
    esPersonal.value = false;
    try {
        await accion();
        router.replace(destino());
    } catch (e) {
        if (e.response?.data?.es_personal) {
            esPersonal.value = true;
            return;
        }
        errores.value = erroresValidacion(e);
        if (!Object.keys(errores.value).length) {
            error.value = e.response?.status === 429
                ? 'Demasiados intentos. Espera un minuto y vuelve a probar.'
                : mensajeError(e, 'No se pudo completar la operación.');
        }
    } finally {
        cargando.value = false;
    }
}

const entrar = () => enviar(() => socio.login(credenciales));
const registrarse = () =>
    enviar(async () => {
        const data = await socio.registro(nuevo);
        notify.exito(data.message);
    });
</script>

<style scoped>
.acceso {
    position: relative;
    padding: 128px 0 40px;
    background:
        radial-gradient(700px 380px at 8% 10%, rgba(var(--v-theme-primary), 0.12), transparent 70%),
        radial-gradient(600px 360px at 95% 90%, rgba(var(--v-theme-secondary), 0.14), transparent 70%);
}

.acceso__grid {
    display: grid;
    gap: 48px;
    align-items: center;
}

@media (min-width: 960px) {
    .acceso__grid {
        grid-template-columns: 1.1fr 1fr;
        gap: 72px;
    }
}

.acceso__titulo {
    margin: 14px 0 18px;
    font-size: clamp(2.4rem, 5vw, 3.6rem);
    font-weight: 600;
    line-height: 1.05;
    letter-spacing: -0.02em;
}

.acceso__titulo em {
    font-style: italic;
    color: rgb(var(--v-theme-primary));
}

.acceso__texto {
    max-width: 480px;
    font-size: 1.08rem;
    line-height: 1.7;
    color: rgba(var(--v-theme-on-background), 0.75);
}

.ventajas {
    list-style: none;
    margin-top: 32px;
    padding: 0;
    display: grid;
    gap: 18px;
}

.ventajas li {
    display: flex;
    gap: 14px;
    align-items: flex-start;
}

.ventajas__icono {
    flex: none;
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: rgba(var(--v-theme-primary), 0.1);
    color: rgb(var(--v-theme-primary));
}

.ventajas strong {
    display: block;
    font-weight: 600;
}

.ventajas span {
    font-size: 0.93rem;
    color: rgba(var(--v-theme-on-background), 0.65);
}

.tarjeta {
    padding: 28px 24px;
    border-radius: 24px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04), 0 30px 60px -30px rgba(var(--v-theme-primary), 0.35);
}

@media (min-width: 600px) {
    .tarjeta {
        padding: 36px 40px;
    }
}

.selector {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4px;
    margin-bottom: 26px;
    padding: 4px;
    border-radius: 999px;
    background: rgba(var(--v-theme-on-surface), 0.06);
}

.selector button {
    padding: 10px 12px;
    border: 0;
    border-radius: 999px;
    background: none;
    color: rgba(var(--v-theme-on-surface), 0.65);
    font: inherit;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.2s ease, color 0.2s ease;
}

.selector button.activo {
    background: rgb(var(--v-theme-surface));
    color: rgb(var(--v-theme-on-surface));
    box-shadow: 0 4px 12px -6px rgba(0, 0, 0, 0.3);
}

.selector__regalo {
    margin-left: 4px;
    padding: 1px 7px;
    border-radius: 999px;
    background: rgb(var(--v-theme-secondary));
    color: #fff;
    font-size: 0.72rem;
}

.demo {
    margin-top: 16px;
    font-size: 0.85rem;
    text-align: center;
    color: rgba(var(--v-theme-on-surface), 0.55);
}

.demo code {
    padding: 1px 6px;
    border-radius: 6px;
    background: rgba(var(--v-theme-on-surface), 0.07);
    font-size: 0.85em;
}
</style>
