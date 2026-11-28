<template>
    <v-navigation-drawer v-model="carrito.abierto" location="right" temporary :width="420" class="cajon">
        <div class="cajon__cuerpo">
            <header class="cajon__cabecera">
                <div>
                    <h2 class="font-display text-h5">Tu carrito</h2>
                    <span class="text-medium-emphasis text-body-2">
                        {{ carrito.unidades ? `${carrito.unidades} ${carrito.unidades === 1 ? 'libro' : 'libros'}` : 'Vacío por ahora' }}
                    </span>
                </div>
                <v-btn icon="mdi-close" variant="text" aria-label="Cerrar carrito" @click="carrito.abierto = false" />
            </header>

            <!-- Barra de envío gratis -->
            <div v-if="carrito.items.length" class="envio">
                <p v-if="faltaEnvio > 0">
                    <v-icon icon="mdi-truck-fast-outline" size="18" />
                    Te faltan <strong>{{ dinero(faltaEnvio) }}</strong> para el <strong>envío gratis</strong>
                </p>
                <p v-else class="envio__ok">
                    <v-icon icon="mdi-party-popper" size="18" />
                    ¡Tienes <strong>envío gratis</strong>!
                </p>
                <div class="envio__barra"><span :style="{ width: `${progresoEnvio}%` }" /></div>
            </div>

            <!-- Vacío -->
            <div v-if="!carrito.items.length" class="vacio">
                <div class="vacio__pila" aria-hidden="true">
                    <span /><span /><span />
                </div>
                <h3 class="font-display text-h6 mt-6">Tu próxima gran lectura te espera</h3>
                <p class="text-medium-emphasis text-body-2 mt-1">Explora el catálogo o deja que te recomendemos según tu ánimo.</p>
                <v-btn to="/catalogo" color="primary" rounded="pill" class="mt-5" @click="carrito.abierto = false">Explorar libros</v-btn>
            </div>

            <!-- Líneas -->
            <TransitionGroup v-else name="linea" tag="ul" class="lineas">
                <li v-for="item in carrito.items" :key="item.libro.id" class="linea" :class="{ 'linea--nueva': item.libro.id === carrito.ultimoAgregado }">
                    <router-link :to="`/libros/${item.libro.id}`" class="linea__portada" @click="carrito.abierto = false">
                        <LibroPortada :libro="item.libro" />
                    </router-link>
                    <div class="linea__info">
                        <router-link :to="`/libros/${item.libro.id}`" class="enlace-limpio" @click="carrito.abierto = false">
                            <strong class="linea__titulo">{{ item.libro.titulo }}</strong>
                        </router-link>
                        <span class="linea__autor">{{ item.libro.autor?.nombre }}</span>
                        <div class="linea__pie">
                            <div class="cantidad" role="group" :aria-label="`Cantidad de ${item.libro.titulo}`">
                                <button type="button" aria-label="Quitar uno" @click="carrito.cambiar(item.libro.id, item.cantidad - 1)">
                                    <v-icon :icon="item.cantidad === 1 ? 'mdi-trash-can-outline' : 'mdi-minus'" size="16" />
                                </button>
                                <span>{{ item.cantidad }}</span>
                                <button
                                    type="button"
                                    aria-label="Añadir uno"
                                    :disabled="item.cantidad >= Math.min(10, item.libro.stock ?? 10)"
                                    @click="carrito.cambiar(item.libro.id, item.cantidad + 1)"
                                >
                                    <v-icon icon="mdi-plus" size="16" />
                                </button>
                            </div>
                            <span class="linea__precio">{{ dinero((item.libro.precio_final ?? item.libro.precio) * item.cantidad) }}</span>
                        </div>
                    </div>
                </li>
            </TransitionGroup>
        </div>

        <template v-if="carrito.items.length" #append>
            <footer class="cajon__pie">
                <div class="d-flex justify-space-between align-baseline mb-1">
                    <span class="text-medium-emphasis">Subtotal</span>
                    <strong class="font-display text-h5">{{ dinero(carrito.subtotal) }}</strong>
                </div>
                <p class="text-caption text-medium-emphasis mb-4">
                    Ganarás unos <strong>{{ Math.floor(carrito.subtotal / 10) }} puntos</strong> del club con esta compra.
                </p>
                <v-btn to="/caja" color="primary" size="x-large" rounded="pill" block append-icon="mdi-arrow-right" @click="carrito.abierto = false">
                    Finalizar compra
                </v-btn>
                <v-btn variant="text" block class="mt-1" @click="carrito.abierto = false">Seguir explorando</v-btn>
            </footer>
        </template>
    </v-navigation-drawer>
</template>

<script setup>
import { computed } from 'vue';
import { useCarritoStore } from '@/stores/carrito';
import { dinero } from '@/utils/moneda';
import sitio from '@/config/sitio';
import LibroPortada from './LibroPortada.vue';

const carrito = useCarritoStore();

const faltaEnvio = computed(() => Math.max(0, sitio.envioGratisDesde - carrito.subtotal));
const progresoEnvio = computed(() => Math.min(100, (carrito.subtotal / sitio.envioGratisDesde) * 100));
</script>

<style scoped>
.cajon :deep(.v-navigation-drawer__content) {
    display: flex;
    flex-direction: column;
}

.cajon__cuerpo {
    flex: 1;
    padding: 20px 22px;
}

.cajon__cabecera {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 18px;
}

.envio {
    margin-bottom: 18px;
    padding: 12px 14px;
    border-radius: 14px;
    background: rgba(var(--v-theme-primary), 0.07);
    font-size: 0.9rem;
}

.envio p {
    display: flex;
    align-items: center;
    gap: 6px;
}

.envio__ok {
    color: rgb(var(--v-theme-success));
}

.envio__barra {
    height: 6px;
    margin-top: 8px;
    border-radius: 999px;
    background: rgba(var(--v-theme-on-surface), 0.08);
    overflow: hidden;
}

.envio__barra span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, rgb(var(--v-theme-primary)), rgb(var(--v-theme-success)));
    transition: width 0.5s ease;
}

.lineas {
    list-style: none;
    padding: 0;
    display: grid;
    gap: 16px;
}

.linea {
    display: flex;
    gap: 14px;
    padding-bottom: 16px;
    border-bottom: 1px solid rgba(var(--v-theme-on-surface), 0.07);
}

.linea--nueva {
    animation: destello 1.2s ease;
}

@keyframes destello {
    0% { background: rgba(var(--v-theme-success), 0.18); }
    100% { background: transparent; }
}

.linea__portada {
    flex: none;
    width: 62px;
}

.linea__info {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
}

.linea__titulo {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    font-size: 0.95rem;
    line-height: 1.3;
}

.linea__autor {
    font-size: 0.82rem;
    color: rgba(var(--v-theme-on-surface), 0.6);
}

.linea__pie {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: auto;
    padding-top: 8px;
}

.linea__precio {
    font-weight: 700;
}

.cantidad {
    display: inline-flex;
    align-items: center;
    border: 1px solid rgba(var(--v-theme-on-surface), 0.15);
    border-radius: 999px;
}

.cantidad button {
    display: grid;
    place-items: center;
    width: 30px;
    height: 30px;
    border: 0;
    background: none;
    cursor: pointer;
    color: inherit;
    border-radius: 50%;
}

.cantidad button:disabled {
    opacity: 0.3;
    cursor: not-allowed;
}

.cantidad span {
    min-width: 22px;
    text-align: center;
    font-weight: 600;
    font-size: 0.9rem;
}

.cajon__pie {
    padding: 18px 22px 22px;
    border-top: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    background: rgb(var(--v-theme-surface));
}

.vacio {
    padding: 40px 10px;
    text-align: center;
}

.vacio__pila {
    position: relative;
    width: 90px;
    height: 110px;
    margin: 0 auto;
}

.vacio__pila span {
    position: absolute;
    bottom: 0;
    width: 64px;
    height: 92px;
    border-radius: 3px 7px 7px 3px;
    background: linear-gradient(150deg, rgb(var(--v-theme-primary)), #123A31);
    box-shadow: 0 10px 20px -10px rgba(0, 0, 0, 0.4);
}

.vacio__pila span:nth-child(1) { left: 0; transform: rotate(-10deg); background: linear-gradient(150deg, #A8743A, #6B3E14); }
.vacio__pila span:nth-child(2) { left: 14px; transform: rotate(2deg); background: linear-gradient(150deg, #7D2F3D, #4E1A25); }
.vacio__pila span:nth-child(3) { left: 26px; transform: rotate(12deg); }

.linea-enter-active,
.linea-leave-active {
    transition: all 0.3s ease;
}

.linea-enter-from,
.linea-leave-to {
    opacity: 0;
    transform: translateX(24px);
}

@media (prefers-reduced-motion: reduce) {
    .linea--nueva { animation: none; }
    .linea-enter-active, .linea-leave-active { transition: none; }
}
</style>
