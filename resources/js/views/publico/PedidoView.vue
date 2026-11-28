<template>
    <section class="pedido">
        <div class="contenedor pedido__contenedor">
            <div v-if="!pedido && !error" class="text-center py-16">
                <v-progress-circular indeterminate color="primary" />
            </div>

            <div v-else-if="error" class="vacio">
                <h1 class="font-display text-h5">{{ error }}</h1>
                <v-btn to="/mi-cuenta" color="primary" rounded="pill" class="mt-4">Ver mis pedidos</v-btn>
            </div>

            <template v-else>
                <!-- Celebración -->
                <header class="gracias" :class="{ 'gracias--nuevo': esNuevo }">
                    <div v-if="esNuevo" class="confeti" aria-hidden="true">
                        <span v-for="n in 36" :key="n" :style="particula(n)" />
                    </div>
                    <span class="gracias__icono"><v-icon :icon="esNuevo ? 'mdi-check-decagram' : 'mdi-package-variant-closed'" size="40" /></span>
                    <span class="eyebrow">Pedido {{ pedido.codigo }}</span>
                    <h1 class="gracias__titulo font-display">
                        {{ esNuevo ? `¡Gracias, ${socio.nombre}!` : 'Detalle del pedido' }}
                    </h1>
                    <p v-if="esNuevo" class="gracias__texto">
                        Tu pedido está confirmado y ya estamos preparando tus libros con mucho cariño.
                        Te hemos enviado un correo con todos los detalles.
                    </p>
                    <div v-if="pedido.puntos_ganados" class="gracias__puntos">
                        <v-icon icon="mdi-star-four-points" />
                        Has sumado <strong>{{ pedido.puntos_ganados }} puntos</strong> al club
                        <router-link :to="{ path: '/mi-cuenta', query: { pestana: 'club' } }">Ver mi nivel</router-link>
                    </div>
                </header>

                <!-- Estado -->
                <ol v-if="pedido.estado !== 'cancelado'" class="linea-tiempo">
                    <li v-for="(e, i) in ETAPAS" :key="e.clave" :class="{ hecho: i <= etapaActual, actual: i === etapaActual }">
                        <span class="linea-tiempo__punto"><v-icon :icon="e.icono" size="20" /></span>
                        <strong>{{ e.titulo }}</strong>
                        <small>{{ e.texto }}</small>
                    </li>
                </ol>
                <v-alert v-else type="error" variant="tonal" rounded="lg" class="mt-8">Este pedido fue cancelado.</v-alert>

                <div class="detalle">
                    <div class="detalle__bloque">
                        <h2 class="font-display text-h6 mb-4">Libros</h2>
                        <ul class="items">
                            <li v-for="it in pedido.items" :key="it.id">
                                <router-link :to="`/libros/${it.libro_id}`" class="items__portada">
                                    <LibroPortada v-if="it.libro" :libro="it.libro" />
                                </router-link>
                                <div class="flex-grow-1">
                                    <strong class="d-block">{{ it.titulo }}</strong>
                                    <span class="text-caption text-medium-emphasis">{{ it.libro?.autor?.nombre }} · {{ it.cantidad }} × {{ dinero(it.precio_unitario) }}</span>
                                </div>
                                <strong>{{ dinero(it.subtotal) }}</strong>
                            </li>
                        </ul>
                        <dl class="totales">
                            <div><dt>Subtotal</dt><dd>{{ dinero(pedido.subtotal) }}</dd></div>
                            <div v-if="pedido.descuento"><dt>Puntos canjeados ({{ pedido.puntos_usados }})</dt><dd>−{{ dinero(pedido.descuento) }}</dd></div>
                            <div><dt>Envío</dt><dd>{{ pedido.envio ? dinero(pedido.envio) : 'Gratis' }}</dd></div>
                            <div class="total"><dt>Total</dt><dd class="font-display">{{ dinero(pedido.total) }}</dd></div>
                        </dl>
                    </div>

                    <div class="detalle__bloque">
                        <h2 class="font-display text-h6 mb-4">Entrega</h2>
                        <p><strong>{{ pedido.nombre }}</strong></p>
                        <p>{{ pedido.direccion }}</p>
                        <p>{{ pedido.ciudad }} {{ pedido.codigo_postal }}</p>
                        <p v-if="pedido.telefono" class="text-medium-emphasis">{{ pedido.telefono }}</p>
                        <p v-if="pedido.notas" class="nota">“{{ pedido.notas }}”</p>
                        <v-divider class="my-4" />
                        <p class="d-flex align-center ga-2">
                            <v-icon :icon="pedido.metodo_pago === 'tarjeta' ? 'mdi-credit-card-outline' : 'mdi-cash'" />
                            {{ pedido.metodo_pago === 'tarjeta' ? 'Pagado con tarjeta' : 'Pago al recibir' }}
                        </p>
                        <p class="text-caption text-medium-emphasis mt-2">Realizado el {{ fechaLarga(pedido.created_at) }}</p>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-center ga-3 mt-10">
                    <v-btn to="/catalogo" color="primary" rounded="pill" size="large" prepend-icon="mdi-bookshelf">Seguir explorando</v-btn>
                    <v-btn to="/juego" variant="outlined" rounded="pill" size="large" prepend-icon="mdi-puzzle-outline">Ganar más puntos jugando</v-btn>
                </div>
            </template>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import http from '@/api/http';
import sitio from '@/config/sitio';
import { dinero } from '@/utils/moneda';
import { useSocioStore } from '@/stores/socio';
import LibroPortada from '@/components/publico/LibroPortada.vue';

const route = useRoute();
const socio = useSocioStore();

const pedido = ref(null);
const error = ref('');
const esNuevo = computed(() => !!route.query.nuevo);

const ETAPAS = [
    { clave: 'pendiente', titulo: 'Recibido', texto: 'Tenemos tu pedido', icono: 'mdi-receipt-text-check-outline' },
    { clave: 'pagado', titulo: 'Preparando', texto: 'Envolviendo tus libros', icono: 'mdi-gift-outline' },
    { clave: 'enviado', titulo: 'En camino', texto: 'Llega en 24-48 h', icono: 'mdi-truck-fast-outline' },
    { clave: 'entregado', titulo: 'Entregado', texto: '¡A leer!', icono: 'mdi-book-open-page-variant-outline' },
];

const etapaActual = computed(() => ETAPAS.findIndex((e) => e.clave === pedido.value?.estado));

const fechaLarga = (s) => new Date(s).toLocaleString(sitio.locale, { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });

const COLORES = ['#1E5B4F', '#E8A93A', '#C2410C', '#5FB3A1', '#F472B6', '#60A5FA'];
function particula(n) {
    return {
        left: `${(n * 37) % 100}%`,
        background: COLORES[n % COLORES.length],
        animationDelay: `${(n % 9) * 90}ms`,
        animationDuration: `${1.6 + (n % 5) * 0.25}s`,
        '--giro': `${(n * 53) % 720}deg`,
    };
}

onMounted(async () => {
    try {
        const { data } = await http.get(`/portal/pedidos/${route.params.codigo}`);
        pedido.value = data;
    } catch {
        error.value = 'No encontramos ese pedido en tu cuenta.';
    }
});
</script>

<style scoped>
.pedido {
    padding: 112px 0 40px;
}

.pedido__contenedor {
    max-width: 980px;
}

.gracias {
    position: relative;
    padding: 44px 24px;
    border-radius: 32px;
    text-align: center;
    overflow: hidden;
    background:
        radial-gradient(600px 300px at 50% 0%, rgba(var(--v-theme-primary), 0.16), transparent 70%),
        rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.07);
}

.gracias__icono {
    display: grid;
    place-items: center;
    width: 76px;
    height: 76px;
    margin: 0 auto 14px;
    border-radius: 50%;
    background: rgb(var(--v-theme-primary));
    color: #fff;
    box-shadow: 0 16px 30px -12px rgba(var(--v-theme-primary), 0.8);
}

.gracias--nuevo .gracias__icono {
    animation: aparecer 0.6s cubic-bezier(0.3, 1.6, 0.5, 1);
}

@keyframes aparecer {
    from { transform: scale(0); }
}

.gracias__titulo {
    margin-top: 6px;
    font-size: clamp(2rem, 5vw, 3rem);
    font-weight: 600;
}

.gracias__texto {
    max-width: 520px;
    margin: 10px auto 0;
    line-height: 1.6;
    color: rgba(var(--v-theme-on-surface), 0.7);
}

.gracias__puntos {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 20px;
    padding: 10px 18px;
    border-radius: 999px;
    background: rgba(var(--v-theme-secondary), 0.14);
}

.gracias__puntos a {
    color: rgb(var(--v-theme-primary));
    font-weight: 600;
}

.confeti {
    position: absolute;
    inset: 0;
    pointer-events: none;
}

.confeti span {
    position: absolute;
    top: -20px;
    width: 8px;
    height: 14px;
    border-radius: 2px;
    animation: caer linear forwards;
}

@keyframes caer {
    to { transform: translateY(460px) rotate(var(--giro)); opacity: 0; }
}

.linea-tiempo {
    list-style: none;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    margin: 40px 0 0;
    padding: 0;
    text-align: center;
}

.linea-tiempo li {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    padding: 0 4px;
    color: rgba(var(--v-theme-on-background), 0.45);
}

.linea-tiempo li::before {
    content: '';
    position: absolute;
    top: 22px;
    left: -50%;
    width: 100%;
    height: 3px;
    background: rgba(var(--v-theme-on-background), 0.1);
    z-index: 0;
}

.linea-tiempo li:first-child::before {
    display: none;
}

.linea-tiempo li.hecho {
    color: rgb(var(--v-theme-on-background));
}

.linea-tiempo li.hecho::before {
    background: rgb(var(--v-theme-primary));
}

.linea-tiempo__punto {
    position: relative;
    z-index: 1;
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    border-radius: 50%;
    background: rgb(var(--v-theme-background));
    border: 3px solid rgba(var(--v-theme-on-background), 0.12);
}

.linea-tiempo li.hecho .linea-tiempo__punto {
    background: rgb(var(--v-theme-primary));
    border-color: rgb(var(--v-theme-primary));
    color: #fff;
}

.linea-tiempo li.actual .linea-tiempo__punto {
    box-shadow: 0 0 0 6px rgba(var(--v-theme-primary), 0.18);
}

.linea-tiempo strong {
    margin-top: 6px;
    font-size: 0.92rem;
}

.linea-tiempo small {
    font-size: 0.76rem;
    opacity: 0.75;
}

.detalle {
    display: grid;
    gap: 20px;
    margin-top: 40px;
}

@media (min-width: 860px) {
    .detalle {
        grid-template-columns: 1.5fr 1fr;
        align-items: start;
    }
}

.detalle__bloque {
    padding: 26px;
    border-radius: 22px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    line-height: 1.6;
}

.items {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 14px;
}

.items li {
    display: flex;
    align-items: center;
    gap: 14px;
}

.items__portada {
    flex: none;
    width: 52px;
}

.totales {
    margin: 20px 0 0;
    padding-top: 14px;
    border-top: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    display: grid;
    gap: 6px;
}

.totales div {
    display: flex;
    justify-content: space-between;
}

.totales dt {
    color: rgba(var(--v-theme-on-surface), 0.65);
}

.total dt {
    font-weight: 600;
    color: inherit !important;
}

.total dd {
    font-size: 1.6rem;
    font-weight: 600;
}

.nota {
    margin-top: 8px;
    font-style: italic;
    color: rgba(var(--v-theme-on-surface), 0.65);
}

.vacio {
    padding: 60px 24px;
    text-align: center;
}

@media (prefers-reduced-motion: reduce) {
    .confeti {
        display: none;
    }

    .gracias--nuevo .gracias__icono {
        animation: none;
    }
}
</style>
