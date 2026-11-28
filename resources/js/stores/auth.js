import { defineStore } from 'pinia';
import http, { csrfCookie } from '@/api/http';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: null,
        verificado: false,
    }),

    getters: {
        autenticado: (state) => !!state.user,
        esAdmin: (state) => state.user?.role === 'admin',
    },

    actions: {
        async cargarUsuario() {
            try {
                const { data } = await http.get('/user');
                this.user = data;
            } catch {
                this.user = null;
            } finally {
                this.verificado = true;
            }
        },

        async login(credenciales) {
            await csrfCookie();
            const { data } = await http.post('/login', credenciales);
            this.user = data;
        },

        async logout() {
            try {
                await http.post('/logout');
            } finally {
                this.limpiar();
            }
        },

        limpiar() {
            this.user = null;
        },
    },
});
