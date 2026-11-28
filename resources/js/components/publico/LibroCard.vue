<template>
    <article class="tarjeta" :class="{ 'tarjeta--agotado': agotado }">
        <router-link :to="`/libros/${libro.id}`" class="tarjeta__portada enlace-limpio" :aria-label="libro.titulo">
            <LibroPortada :libro="libro" />
            <span v-if="libro.es_libro_del_dia" class="cinta cinta--dia">Libro del día</span>
            <span v-else-if="descuento" class="cinta">−{{ descuento }}%</span>
            <span v-if="agotado" class="tarjeta__agotado">Agotado</span>
        </router-link>

        <button
            type="button"
            class="corazon"
            :class="{ activo: favorito }"
            :aria-label="favorito ? 'Quitar de favoritos' : 'Guardar en favoritos'"
            :aria-pressed="favorito"
            @click="alternarFavorito"
        >
            <v-icon :icon="favorito ? 'mdi-heart' : 'mdi-heart-outline'" size="18" />
        </button>

        <div class="tarjeta__info">
            <router-link :to="`/libros/${libro.id}`" class="enlace-limpio">
                <h3 class="tarjeta__titulo font-display">{{ libro.titulo }}</h3>
            </router-link>
            <p class="tarjeta__autor">{{ libro.autor?.nombre }}</p>

            <div v-if="libro.resenas_count" class="tarjeta__valoracion">
                <Estrellas :valor="libro.valoracion" :tam="12" />
                <span>({{ libro.resenas_count }})</span>
            </div>

            <div class="tarjeta__pie">
                <PrecioLibro :libro="libro" :con-porcentaje="false" />
                <button
                    v-if="!agotado"
                    type="button"
                    class="anadir"
                    :class="{ 'anadir--hecho': enCarrito }"
                    :aria-label="`Añadir «${libro.titulo}» al carrito`"
                    @click="anadir"
                >
                    <v-icon :icon="enCarrito ? 'mdi-cart-check' : 'mdi-cart-plus'" size="18" />
                </button>
            </div>
        </div>
    </article>
</template>

<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { useCarritoStore } from '@/stores/carrito';
import { useSocioStore } from '@/stores/socio';
import { useNotifyStore } from '@/stores/notify';
import { porcentaje } from '@/utils/moneda';
import LibroPortada from './LibroPortada.vue';
import Estrellas from './Estrellas.vue';
import PrecioLibro from './PrecioLibro.vue';

const props = defineProps({
    libro: { type: Object, required: true },
});

const carrito = useCarritoStore();
const socio = useSocioStore();
const notify = useNotifyStore();
const router = useRouter();

const agotado = computed(() => props.libro.stock !== undefined && props.libro.stock < 1);
const descuento = computed(() => porcentaje(props.libro.precio, props.libro.precio_final));
const enCarrito = computed(() => carrito.cantidadDe(props.libro.id) > 0);
const favorito = computed(() => socio.esFavorito(props.libro.id));

function anadir() {
    carrito.agregar(props.libro);
}

async function alternarFavorito() {
    if (!socio.autenticado) {
        notify.mostrar('Entra en tu cuenta para guardar favoritos.', 'info');
        router.push({ name: 'acceso', query: { redirect: router.currentRoute.value.fullPath } });
        return;
    }
    try {
        notify.exito(await socio.alternarFavorito(props.libro.id));
    } catch {
        notify.error('No se pudo actualizar tus favoritos.');
    }
}
</script>

<style scoped>
.tarjeta {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.tarjeta__portada {
    position: relative;
    display: block;
    transition: transform 0.35s cubic-bezier(0.2, 0.7, 0.2, 1);
    transform-origin: 50% 100%;
}

.tarjeta:hover .tarjeta__portada,
.tarjeta__portada:focus-visible {
    transform: translateY(-6px) rotate(-1.2deg);
}

.tarjeta--agotado .tarjeta__portada {
    filter: grayscale(0.55);
    opacity: 0.8;
}

.cinta {
    position: absolute;
    top: 10px;
    left: -6px;
    z-index: 4;
    padding: 4px 10px 4px 12px;
    border-radius: 4px 999px 999px 4px;
    background: #C2410C;
    color: #fff;
    font-size: 0.74rem;
    font-weight: 700;
    letter-spacing: 0.02em;
    box-shadow: 0 6px 14px -6px rgba(194, 65, 12, 0.7);
}

.cinta--dia {
    background: linear-gradient(120deg, #E8A93A, #C2410C);
}

.tarjeta__agotado {
    position: absolute;
    left: 50%;
    bottom: 14px;
    z-index: 4;
    transform: translateX(-50%);
    padding: 4px 12px;
    border-radius: 999px;
    background: rgba(0, 0, 0, 0.72);
    color: #fff;
    font-size: 0.74rem;
    font-weight: 600;
    white-space: nowrap;
}

.corazon {
    position: absolute;
    top: 8px;
    right: 8px;
    z-index: 5;
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border: 0;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.92);
    color: #6b6b6b;
    cursor: pointer;
    box-shadow: 0 4px 12px -4px rgba(0, 0, 0, 0.35);
    opacity: 0;
    transform: scale(0.85);
    transition: opacity 0.2s ease, transform 0.2s ease, color 0.2s ease;
}

.tarjeta:hover .corazon,
.corazon:focus-visible,
.corazon.activo {
    opacity: 1;
    transform: scale(1);
}

@media (hover: none) {
    .corazon {
        opacity: 1;
        transform: scale(1);
    }
}

.corazon.activo {
    color: #E11D48;
}

.corazon:active {
    transform: scale(0.88);
}

.tarjeta__titulo {
    font-size: 1.05rem;
    font-weight: 600;
    line-height: 1.25;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.tarjeta__autor {
    margin-top: 2px;
    font-size: 0.875rem;
    color: rgba(var(--v-theme-on-surface), 0.62);
}

.tarjeta__valoracion {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 4px;
    font-size: 0.75rem;
    color: rgba(var(--v-theme-on-surface), 0.55);
}

.tarjeta__pie {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-top: 8px;
}

.anadir {
    flex: none;
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    border: 0;
    border-radius: 50%;
    background: rgb(var(--v-theme-primary));
    color: rgb(var(--v-theme-on-primary));
    cursor: pointer;
    transition: transform 0.2s ease, background-color 0.2s ease;
}

.anadir:hover {
    transform: scale(1.08);
}

.anadir:active {
    transform: scale(0.92);
}

.anadir--hecho {
    background: rgb(var(--v-theme-success));
}

@media (prefers-reduced-motion: reduce) {
    .tarjeta__portada,
    .corazon,
    .anadir {
        transition: none;
    }
}
</style>
