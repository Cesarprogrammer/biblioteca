import { defineStore } from 'pinia';

export const useNotifyStore = defineStore('notify', {
    state: () => ({
        visible: false,
        texto: '',
        color: 'success',
    }),

    actions: {
        mostrar(texto, color = 'success') {
            this.texto = texto;
            this.color = color;
            this.visible = true;
        },
        exito(texto) {
            this.mostrar(texto, 'success');
        },
        error(texto) {
            this.mostrar(texto, 'error');
        },
    },
});
