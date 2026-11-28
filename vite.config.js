import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import vuetify from 'vite-plugin-vuetify';
import { fileURLToPath, URL } from 'node:url';
import { readFileSync } from 'node:fs';

// Todos los componentes de Vuetify, para pre-optimizarlos al arrancar «npm run dev».
// Si no, Vite los descubre al abrir cada pantalla, vuelve a optimizar y las pestañas
// abiertas fallan con «504 Outdated Optimize Dep» (p. ej. Pedidos o Mi cuenta en blanco).
// Se leen del índice oficial de Vuetify (solo las líneas «export», no las comentadas).
const componentesVuetify = [
    ...readFileSync(fileURLToPath(new URL('./node_modules/vuetify/lib/components/index.js', import.meta.url)), 'utf8')
        .matchAll(/^export \* from "\.\/(V\w+)\/index\.js";/gm),
].map(([, nombre]) => `vuetify/components/${nombre}`);

export default defineConfig({
    optimizeDeps: {
        include: ['vue', 'vue-router', 'pinia', 'axios', 'vuetify', 'vuetify/directives', ...componentesVuetify],
    },
    plugins: [
        laravel({
            input: ['resources/js/app.js'],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        vuetify({ autoImport: true }),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
        // Una sola copia de Vue y Pinia en el bundle: si se duplican, los stores
        // cargados en diferido no encuentran la instancia creada en app.js
        dedupe: ['vue', 'pinia'],
    },
    build: {
        rollupOptions: {
            output: {
                // Las librerías base van juntas en un único chunk compartido
                manualChunks: (id) => (/node_modules[\\/](pinia|vue|@vue|vue-router)[\\/]/.test(id) ? 'vendor' : undefined),
            },
        },
    },
});
