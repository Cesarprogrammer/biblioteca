import { defineStore } from 'pinia';

const CLAVE = 'carrito';
const MAX_POR_LIBRO = 10;

function leer() {
    try {
        const datos = JSON.parse(localStorage.getItem(CLAVE) || '[]');
        return Array.isArray(datos) ? datos : [];
    } catch {
        return [];
    }
}

/**
 * Carrito guardado en el navegador. Los precios son orientativos:
 * la caja siempre recalcula con el servidor (precio, stock y descuentos reales).
 */
export const useCarritoStore = defineStore('carrito', {
    state: () => ({
        items: leer(), // [{ libro: {...}, cantidad }]
        abierto: false,
        ultimoAgregado: null,
    }),

    getters: {
        unidades: (s) => s.items.reduce((t, i) => t + i.cantidad, 0),
        subtotal: (s) => s.items.reduce((t, i) => t + (i.libro.precio_final ?? i.libro.precio) * i.cantidad, 0),
        cantidadDe: (s) => (id) => s.items.find((i) => i.libro.id === id)?.cantidad ?? 0,
        paraApi: (s) => s.items.map((i) => ({ libro_id: i.libro.id, cantidad: i.cantidad })),
    },

    actions: {
        agregar(libro, cantidad = 1, abrir = true) {
            const existente = this.items.find((i) => i.libro.id === libro.id);
            const tope = Math.min(MAX_POR_LIBRO, libro.stock ?? MAX_POR_LIBRO);

            if (existente) {
                existente.cantidad = Math.min(tope, existente.cantidad + cantidad);
                existente.libro = { ...existente.libro, ...this.resumen(libro) };
            } else {
                this.items.push({ libro: this.resumen(libro), cantidad: Math.min(tope, cantidad) });
            }

            this.ultimoAgregado = libro.id;
            if (abrir) this.abierto = true;
            this.guardar();
        },

        cambiar(id, cantidad) {
            const item = this.items.find((i) => i.libro.id === id);
            if (!item) return;
            if (cantidad < 1) return this.quitar(id);
            item.cantidad = Math.min(MAX_POR_LIBRO, item.libro.stock ?? MAX_POR_LIBRO, cantidad);
            this.guardar();
        },

        quitar(id) {
            this.items = this.items.filter((i) => i.libro.id !== id);
            this.guardar();
        },

        vaciar() {
            this.items = [];
            this.guardar();
        },

        /** Sincroniza con lo que dice el servidor (precios y cantidades ajustadas al stock) */
        sincronizar(lineas) {
            const porId = new Map(lineas.map((l) => [l.libro_id, l]));
            this.items = this.items
                .filter((i) => porId.has(i.libro.id))
                .map((i) => {
                    const l = porId.get(i.libro.id);
                    return { libro: { ...i.libro, ...this.resumen(l.libro) }, cantidad: l.cantidad };
                });
            this.guardar();
        },

        /** Solo lo necesario para pintar el carrito */
        resumen(libro) {
            const { id, titulo, portada_url, precio, precio_final, stock, autor, categoria } = libro;
            return { id, titulo, portada_url, precio, precio_final, stock, autor, categoria };
        },

        guardar() {
            try {
                localStorage.setItem(CLAVE, JSON.stringify(this.items));
            } catch {
                // sin almacenamiento: el carrito dura lo que la pestaña
            }
        },
    },
});
