import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useSocioStore } from '@/stores/socio';
import { onUnauthorized } from '@/api/http';
import sitio from '@/config/sitio';

const routes = [
    // ---------- Web pública ----------
    {
        path: '/',
        component: () => import('@/layouts/PublicLayout.vue'),
        children: [
            { path: '', name: 'inicio', component: () => import('@/views/publico/InicioView.vue') },
            { path: 'catalogo', name: 'catalogo', component: () => import('@/views/publico/CatalogoView.vue'), meta: { titulo: 'Catálogo' } },
            { path: 'libros/:id(\\d+)', name: 'libro', component: () => import('@/views/publico/LibroView.vue'), meta: { titulo: 'Libro' } },
            { path: 'acceso', name: 'acceso', component: () => import('@/views/publico/AccesoSocioView.vue'), meta: { titulo: 'Entrar', soloInvitadoSocio: true } },
            { path: 'mi-cuenta', name: 'mi-cuenta', component: () => import('@/views/publico/MiCuentaView.vue'), meta: { titulo: 'Mi cuenta', requiereSocio: true } },
            { path: 'caja', name: 'caja', component: () => import('@/views/publico/CajaView.vue'), meta: { titulo: 'Finalizar compra', requiereSocio: true } },
            { path: 'pedido/:codigo', name: 'pedido', component: () => import('@/views/publico/PedidoView.vue'), meta: { titulo: 'Pedido', requiereSocio: true } },
            { path: 'juego', name: 'juego', component: () => import('@/views/publico/JuegoView.vue'), meta: { titulo: 'Primeras líneas' } },
            { path: 'mente', name: 'mente', component: () => import('@/views/publico/mente/MenteView.vue'), meta: { titulo: 'Mente activa' } },
            { path: 'mente/memorama', name: 'memorama', component: () => import('@/views/publico/mente/MemoramaView.vue'), meta: { titulo: 'Memorama' } },
            { path: 'mente/crucigrama', name: 'crucigrama', component: () => import('@/views/publico/mente/CrucigramaView.vue'), meta: { titulo: 'Crucigrama' } },
            { path: 'mente/sopa', name: 'sopa', component: () => import('@/views/publico/mente/SopaView.vue'), meta: { titulo: 'Sopa de letras' } },
            { path: 'mente/asociaciones', name: 'asociaciones', component: () => import('@/views/publico/mente/AsociacionesView.vue'), meta: { titulo: 'Memoria asociativa' } },
            { path: 'mente/calculo', name: 'calculo', component: () => import('@/views/publico/mente/CalculoView.vue'), meta: { titulo: 'Razonamiento matemático' } },
            { path: 'mente/codigo', name: 'codigo', component: () => import('@/views/publico/mente/CodigoView.vue'), meta: { titulo: 'Deducción lógica' } },
            { path: 'mente/atencion', name: 'atencion', component: () => import('@/views/publico/mente/AtencionView.vue'), meta: { titulo: 'Atención selectiva' } },
            { path: 'mente/patrones', name: 'patrones', component: () => import('@/views/publico/mente/PatronesView.vue'), meta: { titulo: 'Memoria visual' } },
            { path: 'mente/lectura', name: 'lectura', component: () => import('@/views/publico/mente/LecturaView.vue'), meta: { titulo: 'Reto 20 minutos' } },
        ],
    },

    // ---------- Acceso ----------
    {
        path: '/login',
        name: 'login',
        component: () => import('@/views/LoginView.vue'),
        meta: { invitado: true, titulo: 'Iniciar sesión' },
    },

    // ---------- Panel de gestión ----------
    {
        path: '/admin',
        component: () => import('@/layouts/AppLayout.vue'),
        meta: { requiereAuth: true },
        children: [
            { path: '', name: 'dashboard', component: () => import('@/views/DashboardView.vue'), meta: { titulo: 'Inicio' } },
            { path: 'libros', name: 'libros', component: () => import('@/views/LibrosView.vue'), meta: { titulo: 'Libros' } },
            { path: 'autores', name: 'autores', component: () => import('@/views/AutoresView.vue'), meta: { titulo: 'Autores' } },
            { path: 'categorias', name: 'categorias', component: () => import('@/views/CategoriasView.vue'), meta: { titulo: 'Categorías' } },
            { path: 'socios', name: 'socios', component: () => import('@/views/SociosView.vue'), meta: { titulo: 'Clientes' } },
            { path: 'pedidos', name: 'pedidos', component: () => import('@/views/PedidosView.vue'), meta: { titulo: 'Pedidos' } },
            { path: 'usuarios', name: 'usuarios', component: () => import('@/views/UsuariosView.vue'), meta: { titulo: 'Usuarios', soloAdmin: true } },
        ],
    },

    { path: '/:pathMatch(.*)*', redirect: '/' },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, guardada) {
        if (guardada) return guardada;
        if (to.hash) return { el: to.hash, behavior: 'smooth', top: 80 };
        if (to.path === from.path) return false; // solo cambian filtros/página
        return { top: 0 };
    },
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    const socio = useSocioStore();

    // Ambas sesiones se consultan en paralelo una sola vez
    await Promise.all([
        auth.verificado ? null : auth.cargarUsuario(),
        socio.verificado ? null : socio.cargar(),
    ]);

    if (to.meta.requiereSocio && !socio.autenticado) {
        return { name: 'acceso', query: { redirect: to.fullPath } };
    }

    if (to.meta.soloInvitadoSocio && socio.autenticado) {
        return to.query.redirect || { name: 'mi-cuenta' };
    }

    if (to.matched.some((r) => r.meta.requiereAuth) && !auth.autenticado) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.invitado && auth.autenticado) {
        return { name: 'dashboard' };
    }

    if (to.meta.soloAdmin && !auth.esAdmin) {
        return { name: 'dashboard' };
    }
});

router.afterEach((to) => {
    const esPanel = to.path.startsWith('/admin');
    if (to.name === 'inicio') document.title = `${sitio.nombre} · ${sitio.lema}`;
    else document.title = to.meta.titulo ? `${to.meta.titulo} · ${esPanel ? 'Panel · ' : ''}${sitio.nombre}` : sitio.nombre;
});

// Si la sesión caduca dentro del panel, volver al login
onUnauthorized(() => {
    useAuthStore().limpiar();
    const actual = router.currentRoute.value;
    if (actual.path.startsWith('/admin')) {
        router.push({ name: 'login', query: { redirect: actual.fullPath } });
    }
});

export default router;
