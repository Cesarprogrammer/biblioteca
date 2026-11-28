<template>
    <div class="publico">
        <header class="barra" :class="{ 'barra--solida': solida || !esInicio }">
            <div class="contenedor barra__fila">
                <router-link to="/" class="marca enlace-limpio" aria-label="Ir al inicio">
                    <span class="marca__icono"><v-icon icon="mdi-bookshelf" size="22" /></span>
                    <span class="marca__nombre font-display">{{ sitio.nombre }}</span>
                </router-link>

                <nav class="nav d-none d-md-flex" aria-label="Principal">
                    <router-link v-for="e in enlaces" :key="e.to" :to="e.to" class="nav__enlace enlace-limpio" :class="{ activo: esActivo(e) }">
                        {{ e.texto }}
                    </router-link>
                </nav>

                <div class="d-flex align-center ga-1">
                    <v-btn
                        :icon="esOscuro ? 'mdi-weather-sunny' : 'mdi-weather-night'"
                        variant="text"
                        size="small"
                        :aria-label="esOscuro ? 'Tema claro' : 'Tema oscuro'"
                        @click="alternarTema"
                    />
                    <v-btn
                        v-if="auth.autenticado"
                        class="d-none d-sm-flex"
                        to="/admin"
                        icon="mdi-view-dashboard-outline"
                        variant="text"
                        size="small"
                        title="Ir al panel de gestión"
                        aria-label="Ir al panel de gestión"
                    />

                    <!-- Socio con sesión: menú de su cuenta -->
                    <v-menu v-if="socio.autenticado" location="bottom end" offset="8">
                        <template #activator="{ props }">
                            <v-btn v-bind="props" class="d-none d-sm-flex cuenta-btn" variant="tonal" color="primary" rounded="pill">
                                <span class="cuenta-btn__avatar">{{ socio.iniciales }}</span>
                                {{ socio.nombre }}
                                <v-icon icon="mdi-chevron-down" size="18" class="ml-1" />
                            </v-btn>
                        </template>
                        <v-list min-width="240" rounded="lg" density="comfortable">
                            <v-list-item :subtitle="`${socio.socio?.puntos ?? 0} puntos del club`" :title="socio.socio?.nombre_completo" />
                            <v-divider class="my-1" />
                            <v-list-item to="/mi-cuenta" prepend-icon="mdi-package-variant-closed" title="Mis pedidos" />
                            <v-list-item :to="{ path: '/mi-cuenta', query: { pestana: 'favoritos' } }" prepend-icon="mdi-heart-outline" title="Favoritos" />
                            <v-list-item :to="{ path: '/mi-cuenta', query: { pestana: 'club' } }" prepend-icon="mdi-trophy-outline" title="Club de lectores" />
                            <v-divider class="my-1" />
                            <v-list-item prepend-icon="mdi-logout" title="Cerrar sesión" @click="salirSocio" />
                        </v-list>
                    </v-menu>
                    <v-btn
                        v-else
                        class="d-none d-sm-flex"
                        to="/acceso"
                        color="primary"
                        variant="flat"
                        rounded="pill"
                        prepend-icon="mdi-account-circle-outline"
                    >
                        Entrar
                    </v-btn>

                    <!-- Carrito -->
                    <v-btn icon variant="text" :aria-label="`Carrito: ${carrito.unidades} libros`" class="carrito-btn" :class="{ 'carrito-btn--salto': salto }" @click="carrito.abierto = true">
                        <v-badge :model-value="carrito.unidades > 0" :content="carrito.unidades" color="secondary" offset-x="-2" offset-y="-2">
                            <v-icon icon="mdi-shopping-outline" />
                        </v-badge>
                    </v-btn>

                    <v-btn class="d-md-none" icon="mdi-menu" variant="text" aria-label="Abrir menú" @click="menuMovil = true" />
                </div>
            </div>
        </header>

        <v-navigation-drawer v-model="menuMovil" location="right" temporary width="300">
            <div class="pa-5 d-flex align-center justify-space-between">
                <span class="font-display text-h6">{{ sitio.nombre }}</span>
                <v-btn icon="mdi-close" variant="text" aria-label="Cerrar menú" @click="menuMovil = false" />
            </div>
            <v-list nav class="px-3">
                <v-list-item
                    v-for="e in enlaces"
                    :key="e.to"
                    :to="e.to"
                    :title="e.texto"
                    :prepend-icon="e.icono"
                    rounded="lg"
                    @click="menuMovil = false"
                />
            </v-list>
            <div class="pa-4 d-flex flex-column ga-2">
                <template v-if="socio.autenticado">
                    <v-btn to="/mi-cuenta" color="primary" block rounded="pill" size="large" prepend-icon="mdi-account-circle-outline" @click="menuMovil = false">
                        Mi cuenta
                    </v-btn>
                    <v-btn variant="text" block rounded="pill" prepend-icon="mdi-logout" @click="salirSocio">Cerrar sesión</v-btn>
                </template>
                <template v-else>
                    <v-btn to="/acceso" color="primary" block rounded="pill" size="large" prepend-icon="mdi-account-circle-outline" @click="menuMovil = false">
                        Entrar
                    </v-btn>
                    <v-btn :to="{ path: '/acceso', query: { modo: 'registro' } }" variant="tonal" block rounded="pill" @click="menuMovil = false">
                        Crear cuenta · 50 puntos de regalo
                    </v-btn>
                </template>
                <v-btn v-if="auth.autenticado" to="/admin" variant="tonal" block rounded="pill">Ir al panel</v-btn>
            </div>
        </v-navigation-drawer>

        <v-main class="publico__main">
            <router-view v-slot="{ Component }">
                <transition name="pagina" mode="out-in">
                    <component :is="Component" :key="route.path" />
                </transition>
            </router-view>
        </v-main>

        <CarritoDrawer />

        <footer class="pie">
            <div class="contenedor">
                <div class="pie__grid">
                    <div>
                        <div class="d-flex align-center ga-3 mb-4">
                            <span class="marca__icono marca__icono--pie"><v-icon icon="mdi-bookshelf" size="22" /></span>
                            <span class="font-display text-h5">{{ sitio.nombre }}</span>
                        </div>
                        <p class="pie__texto">
                            Porque no hay nada mejor que la lectura. Libros elegidos con cariño,
                            envío a todo el país y un club que premia cada página que lees.
                        </p>
                        <div class="sellos">
                            <span><v-icon icon="mdi-truck-fast-outline" size="16" /> Envío gratis desde {{ dinero(sitio.envioGratisDesde) }}</span>
                            <span><v-icon icon="mdi-shield-check-outline" size="16" /> Compra segura</span>
                        </div>
                    </div>
                    <div>
                        <h4 class="pie__titulo">Explorar</h4>
                        <router-link to="/catalogo" class="pie__enlace">Catálogo completo</router-link>
                        <router-link to="/catalogo?ofertas=1" class="pie__enlace">Ofertas</router-link>
                        <router-link to="/catalogo?orden=vendidos" class="pie__enlace">Más vendidos</router-link>
                        <router-link to="/catalogo?orden=novedades" class="pie__enlace">Novedades</router-link>
                    </div>
                    <div>
                        <h4 class="pie__titulo">Para lectores</h4>
                        <router-link to="/mente" class="pie__enlace">Mente activa</router-link>
                        <router-link to="/mente/crucigrama" class="pie__enlace">Crucigrama del día</router-link>
                        <router-link to="/mente/memorama" class="pie__enlace">Memorama literario</router-link>
                        <router-link to="/mente/sopa" class="pie__enlace">Sopa de letras</router-link>
                        <router-link to="/juego" class="pie__enlace">Juego «Primeras líneas»</router-link>
                        <router-link to="/#animo" class="pie__enlace">¿Qué leo hoy?</router-link>
                        <router-link to="/#club" class="pie__enlace">Club de lectores</router-link>
                        <router-link to="/mi-cuenta" class="pie__enlace">Mi cuenta</router-link>
                    </div>
                    <div>
                        <h4 class="pie__titulo">Contacto</h4>
                        <p class="pie__texto d-flex ga-2 mb-2"><v-icon icon="mdi-map-marker-outline" size="18" />{{ sitio.direccion }}</p>
                        <p class="pie__texto d-flex ga-2 mb-2"><v-icon icon="mdi-phone-outline" size="18" />{{ sitio.telefono }}</p>
                        <p class="pie__texto d-flex ga-2"><v-icon icon="mdi-email-outline" size="18" />{{ sitio.email }}</p>
                    </div>
                </div>
                <div class="pie__base">
                    <span>© {{ new Date().getFullYear() }} {{ sitio.nombre }}. {{ sitio.lema }}.</span>
                    <router-link to="/login" class="pie__enlace d-inline">Acceso para personal</router-link>
                </div>
            </div>
        </footer>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useTheme } from 'vuetify';
import { useAuthStore } from '@/stores/auth';
import { useSocioStore } from '@/stores/socio';
import { useNotifyStore } from '@/stores/notify';
import sitio from '@/config/sitio';
import { useCarritoStore } from '@/stores/carrito';
import { dinero } from '@/utils/moneda';
import CarritoDrawer from '@/components/publico/CarritoDrawer.vue';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const socio = useSocioStore();
const notify = useNotifyStore();

async function salirSocio() {
    menuMovil.value = false;
    await socio.logout();
    notify.exito('Has cerrado sesión. ¡Hasta pronto!');
    if (route.meta.requiereSocio) router.push({ name: 'inicio' });
}
const theme = useTheme();

const menuMovil = ref(false);
const solida = ref(false);

const enlaces = [
    { texto: 'Catálogo', to: '/catalogo', icono: 'mdi-bookshelf' },
    { texto: 'Ofertas', to: '/catalogo?ofertas=1', icono: 'mdi-tag-outline' },
    { texto: '¿Qué leo hoy?', to: '/#animo', icono: 'mdi-emoticon-happy-outline' },
    { texto: 'Mente activa', to: '/mente', icono: 'mdi-brain' },
    { texto: 'Club', to: '/#club', icono: 'mdi-trophy-outline' },
];

const carrito = useCarritoStore();

// La bolsa da un pequeño salto al añadir un libro
const salto = ref(false);
watch(
    () => carrito.unidades,
    (n, antes) => {
        if (n > antes) {
            salto.value = false;
            requestAnimationFrame(() => (salto.value = true));
            setTimeout(() => (salto.value = false), 600);
        }
    },
);

const esInicio = computed(() => route.name === 'inicio');

function esActivo(e) {
    if (e.to.includes('#')) return false;
    if (e.to.includes('?')) return route.fullPath === e.to;
    return route.path.startsWith(e.to) && !(e.to === '/catalogo' && route.query.ofertas);
}

const esOscuro = computed(() => theme.global.current.value.dark);

function alternarTema() {
    const nuevo = esOscuro.value ? 'light' : 'dark';
    if (typeof theme.change === 'function') theme.change(nuevo);
    else theme.global.name.value = nuevo;
    try {
        localStorage.setItem('tema', nuevo);
    } catch {
        // sin persistencia
    }
}

function alHacerScroll() {
    solida.value = window.scrollY > 24;
}

onMounted(() => {
    alHacerScroll();
    window.addEventListener('scroll', alHacerScroll, { passive: true });
});

onBeforeUnmount(() => window.removeEventListener('scroll', alHacerScroll));
</script>

<style scoped>
.publico {
    min-height: 100vh;
    background: rgb(var(--v-theme-background));
}

.publico__main {
    padding-top: 0 !important;
}

/* ---------- Barra superior ---------- */
.barra {
    position: fixed;
    inset: 0 0 auto 0;
    z-index: 1005;
    transition:
        background-color 0.3s ease,
        box-shadow 0.3s ease,
        backdrop-filter 0.3s ease;
}

.barra--solida {
    background: rgba(var(--v-theme-surface), 0.82);
    backdrop-filter: saturate(160%) blur(14px);
    -webkit-backdrop-filter: saturate(160%) blur(14px);
    box-shadow: 0 1px 0 rgba(var(--v-theme-on-surface), 0.08);
}

.barra__fila {
    height: 72px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}

.marca {
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.marca__icono {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 11px;
    background: rgb(var(--v-theme-primary));
    color: rgb(var(--v-theme-on-primary));
    box-shadow: 0 6px 16px -6px rgba(var(--v-theme-primary), 0.7);
}

.marca__icono--pie {
    background: rgb(var(--v-theme-secondary));
    color: #1b1b1b;
}

.marca__nombre {
    font-size: 1.35rem;
    font-weight: 600;
}

.nav {
    gap: 4px;
}

.carrito-btn--salto {
    animation: salto 0.5s cubic-bezier(0.3, 1.6, 0.5, 1);
}

@keyframes salto {
    0% { transform: scale(1); }
    40% { transform: scale(1.25) rotate(-8deg); }
    100% { transform: scale(1); }
}

.sellos {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 18px;
}

.sellos span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    font-size: 0.8rem;
    color: rgba(255, 255, 255, 0.8);
}

.cuenta-btn {
    padding-left: 6px !important;
    text-transform: none;
    letter-spacing: 0;
}

.cuenta-btn__avatar {
    display: grid;
    place-items: center;
    width: 26px;
    height: 26px;
    margin-right: 8px;
    border-radius: 50%;
    background: rgb(var(--v-theme-primary));
    color: rgb(var(--v-theme-on-primary));
    font-size: 0.72rem;
    font-weight: 700;
}

.nav__enlace {
    position: relative;
    padding: 8px 14px;
    border-radius: 999px;
    font-size: 0.95rem;
    font-weight: 500;
    color: rgba(var(--v-theme-on-surface), 0.75);
    transition:
        color 0.2s,
        background-color 0.2s;
}

.nav__enlace:hover {
    color: rgb(var(--v-theme-on-surface));
    background: rgba(var(--v-theme-on-surface), 0.06);
}

.nav__enlace.activo {
    color: rgb(var(--v-theme-primary));
    background: rgba(var(--v-theme-primary), 0.1);
}

/* ---------- Pie ---------- */
.pie {
    margin-top: 96px;
    padding: 64px 0 28px;
    background: #10261F;
    color: rgba(255, 255, 255, 0.86);
}

.pie__grid {
    display: grid;
    gap: 40px;
    grid-template-columns: 1fr;
}

@media (min-width: 600px) {
    .pie__grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (min-width: 960px) {
    .pie__grid {
        grid-template-columns: 1.6fr 1fr 1fr 1.2fr;
    }
}

.pie__titulo {
    margin-bottom: 14px;
    font-size: 0.78rem;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: #E8C27A;
}

.pie__texto {
    font-size: 0.92rem;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.72);
}

.pie__texto strong {
    color: #fff;
    font-weight: 600;
}

.pie__enlace {
    display: block;
    margin-bottom: 8px;
    font-size: 0.92rem;
    color: rgba(255, 255, 255, 0.72);
    text-decoration: none;
    transition: color 0.2s;
}

.pie__enlace:hover {
    color: #fff;
}

.pie__base {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px;
    margin-top: 48px;
    padding-top: 24px;
    border-top: 1px solid rgba(255, 255, 255, 0.12);
    font-size: 0.85rem;
    color: rgba(255, 255, 255, 0.55);
}

/* ---------- Transición entre páginas ---------- */
.pagina-enter-active,
.pagina-leave-active {
    transition:
        opacity 0.25s ease,
        transform 0.25s ease;
}

.pagina-enter-from {
    opacity: 0;
    transform: translateY(8px);
}

.pagina-leave-to {
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .pagina-enter-active,
    .pagina-leave-active {
        transition: none;
    }
}
</style>
