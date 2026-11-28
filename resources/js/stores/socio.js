import { defineStore } from 'pinia';
import http, { csrfCookie } from '@/api/http';

/** Sesión del socio en el portal web (independiente de la del personal). */
export const useSocioStore = defineStore('socio', {
    state: () => ({
        socio: null,
        verificado: false,
        favoritos: new Set(), // ids de libros
    }),

    getters: {
        autenticado: (state) => !!state.socio,
        nombre: (state) => state.socio?.nombre ?? '',
        iniciales: (state) =>
            state.socio ? `${state.socio.nombre?.[0] ?? ''}${state.socio.apellido?.[0] ?? ''}`.toUpperCase() : '',
    },

    actions: {
        async cargar() {
            try {
                const { data } = await http.get('/portal/me');
                this.socio = data.socio;
                if (this.socio) this.cargarFavoritos();
            } catch {
                this.socio = null;
            } finally {
                this.verificado = true;
            }
        },

        async login(credenciales) {
            await csrfCookie();
            const { data } = await http.post('/portal/login', credenciales);
            this.socio = data.socio;
            this.cargarFavoritos();
        },

        async registro(datos) {
            await csrfCookie();
            const { data } = await http.post('/portal/registro', datos);
            this.socio = data.socio;
            this.favoritos = new Set();
            return data;
        },

        async logout() {
            try {
                await http.post('/portal/logout');
            } finally {
                this.socio = null;
                this.favoritos = new Set();
            }
        },

        async cargarFavoritos() {
            try {
                const { data } = await http.get('/portal/favoritos');
                this.favoritos = new Set(data.map((l) => l.id));
            } catch {
                this.favoritos = new Set();
            }
        },

        esFavorito(id) {
            return this.favoritos.has(id);
        },

        /** Devuelve el mensaje para mostrar, o null si hace falta iniciar sesión */
        async alternarFavorito(id) {
            if (!this.socio) return null;
            const { data } = await http.post(`/portal/favoritos/${id}`);
            const nuevo = new Set(this.favoritos);
            data.favorito ? nuevo.add(id) : nuevo.delete(id);
            this.favoritos = nuevo;
            return data.message;
        },

        /** Actualiza el saldo de puntos mostrado (tras comprar, reseñar o jugar) */
        fijarPuntos(puntos) {
            if (this.socio && typeof puntos === 'number') this.socio = { ...this.socio, puntos };
        },
    },
});
