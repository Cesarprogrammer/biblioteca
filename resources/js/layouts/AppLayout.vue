<template>
    <v-navigation-drawer v-model="drawer" :rail="rail && mdAndUp" :permanent="mdAndUp" color="surface">
        <v-list-item class="py-4" :title="rail && mdAndUp ? '' : sitio.nombre" subtitle="Panel de la librería">
            <template #prepend>
                <v-avatar color="primary" rounded="lg">
                    <v-icon icon="mdi-bookshelf" />
                </v-avatar>
            </template>
        </v-list-item>

        <v-divider />

        <v-list nav density="comfortable" color="primary">
            <v-list-item
                v-for="item in menu"
                :key="item.to"
                :to="item.to"
                :prepend-icon="item.icon"
                :title="item.title"
                :exact="item.to === '/admin'"
                rounded="lg"
            />
            <v-divider class="my-2" />
            <v-list-item to="/" prepend-icon="mdi-web" title="Ver sitio web" rounded="lg" />
        </v-list>

        <template #append>
            <div v-if="mdAndUp" class="pa-2">
                <v-btn
                    block
                    variant="text"
                    :icon="rail ? 'mdi-chevron-right' : undefined"
                    :prepend-icon="rail ? undefined : 'mdi-chevron-left'"
                    :text="rail ? undefined : 'Contraer'"
                    @click="rail = !rail"
                />
            </div>
        </template>
    </v-navigation-drawer>

    <v-app-bar flat border="b" color="surface">
        <v-app-bar-nav-icon v-if="!mdAndUp" @click="drawer = !drawer" />
        <v-app-bar-title class="font-weight-medium">{{ route.meta.titulo }}</v-app-bar-title>

        <v-btn
            :icon="esOscuro ? 'mdi-weather-sunny' : 'mdi-weather-night'"
            :title="esOscuro ? 'Tema claro' : 'Tema oscuro'"
            @click="alternarTema"
        />

        <v-menu location="bottom end">
            <template #activator="{ props }">
                <v-btn v-bind="props" class="mr-2" variant="text">
                    <v-avatar color="secondary" size="32" class="mr-sm-2">
                        <span class="text-body-2">{{ iniciales }}</span>
                    </v-avatar>
                    <span class="d-none d-sm-inline">{{ auth.user?.name }}</span>
                    <v-icon icon="mdi-menu-down" />
                </v-btn>
            </template>
            <v-list min-width="220">
                <v-list-item :title="auth.user?.name" :subtitle="auth.user?.email" />
                <v-list-item>
                    <v-chip size="small" :color="auth.esAdmin ? 'primary' : 'secondary'" label>
                        {{ auth.esAdmin ? 'Administrador' : 'Librero' }}
                    </v-chip>
                </v-list-item>
                <v-divider class="my-1" />
                <v-list-item prepend-icon="mdi-logout" title="Cerrar sesión" @click="salir" />
            </v-list>
        </v-menu>
    </v-app-bar>

    <v-main>
        <v-container fluid class="pa-4 pa-md-6">
            <router-view />
        </v-container>
    </v-main>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useDisplay, useTheme } from 'vuetify';
import { useAuthStore } from '@/stores/auth';
import sitio from '@/config/sitio';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
const theme = useTheme();
const { mdAndUp } = useDisplay();

const drawer = ref(mdAndUp.value);
const rail = ref(false);

const menu = computed(() => [
    { title: 'Inicio', icon: 'mdi-view-dashboard-outline', to: '/admin' },
    { title: 'Pedidos', icon: 'mdi-package-variant-closed', to: '/admin/pedidos' },
    { title: 'Libros', icon: 'mdi-book-open-page-variant-outline', to: '/admin/libros' },
    { title: 'Clientes', icon: 'mdi-account-heart-outline', to: '/admin/socios' },
    { title: 'Autores', icon: 'mdi-feather', to: '/admin/autores' },
    { title: 'Categorías', icon: 'mdi-shape-outline', to: '/admin/categorias' },
    ...(auth.esAdmin ? [{ title: 'Usuarios', icon: 'mdi-account-cog-outline', to: '/admin/usuarios' }] : []),
]);

const iniciales = computed(() =>
    (auth.user?.name || '?')
        .split(' ')
        .map((p) => p[0])
        .slice(0, 2)
        .join('')
        .toUpperCase(),
);

const esOscuro = computed(() => theme.global.current.value.dark);

function alternarTema() {
    const nuevo = esOscuro.value ? 'light' : 'dark';
    if (typeof theme.change === 'function') {
        theme.change(nuevo);
    } else {
        theme.global.name.value = nuevo;
    }
    try {
        localStorage.setItem('tema', nuevo);
    } catch {
        // sin persistencia
    }
}

async function salir() {
    await auth.logout();
    router.push({ name: 'inicio' });
}
</script>
