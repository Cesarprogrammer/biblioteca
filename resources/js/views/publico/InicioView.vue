<template>
    <div>
        <!-- ============ HERO ============ -->
        <section class="hero">
            <div class="hero__grano" aria-hidden="true" />
            <div class="contenedor hero__grid">
                <div class="hero__texto">
                    <span class="eyebrow hero__aparece" style="--d: 0ms">
                        <span class="eyebrow__linea" />
                        Librería en línea · Envío gratis desde {{ dinero(sitio.envioGratisDesde) }}
                    </span>

                    <h1 class="hero__titulo font-display hero__aparece" style="--d: 80ms">
                        Porque no hay nada mejor que <em>leer</em>.
                    </h1>

                    <p class="hero__bajada hero__aparece" style="--d: 160ms">
                        Clásicos que nunca pasan de moda, novedades que dan que hablar y un club
                        que premia cada página. Encuentra tu próxima historia favorita.
                    </p>

                    <form class="buscador hero__aparece" style="--d: 240ms" role="search" @submit.prevent="buscar">
                        <v-icon icon="mdi-magnify" class="buscador__icono" />
                        <input
                            v-model="termino"
                            type="search"
                            class="buscador__input"
                            placeholder="Busca por título, autor o ISBN…"
                            aria-label="Buscar libros"
                        />
                        <v-btn type="submit" color="primary" rounded="pill" size="large" class="buscador__btn">
                            Buscar
                        </v-btn>
                    </form>

                    <div class="hero__chips hero__aparece" style="--d: 320ms">
                        <span class="text-medium-emphasis text-body-2 mr-1">Explora:</span>
                        <router-link to="/catalogo?ofertas=1" class="chip chip--oferta enlace-limpio">🔥 Ofertas</router-link>
                        <router-link
                            v-for="c in categorias.slice(0, 4)"
                            :key="c.id"
                            :to="{ path: '/catalogo', query: { categoria: c.id } }"
                            class="chip enlace-limpio"
                        >
                            {{ c.nombre }}
                        </router-link>
                    </div>
                </div>

                <div class="hero__visual" aria-hidden="true">
                    <div class="hero__circulo" />
                    <div class="hero__circulo hero__circulo--2" />
                    <div class="abanico">
                        <div v-for="(libro, i) in destacados" :key="libro.id" class="abanico__libro" :class="`abanico__libro--${i}`">
                            <LibroPortada :libro="libro" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============ VENTAJAS ============ -->
        <section class="contenedor">
            <ul class="ventajas" v-revelar>
                <li v-for="v in ventajas" :key="v.titulo">
                    <span class="ventajas__icono"><v-icon :icon="v.icono" size="22" /></span>
                    <div>
                        <strong>{{ v.titulo }}</strong>
                        <span>{{ v.texto }}</span>
                    </div>
                </li>
            </ul>
        </section>

        <!-- ============ LIBRO DEL DÍA ============ -->
        <section v-if="delDia" class="contenedor seccion">
            <div class="del-dia" v-revelar>
                <div class="del-dia__fondo" aria-hidden="true" />
                <router-link :to="`/libros/${delDia.id}`" class="del-dia__portada">
                    <LibroPortada :libro="delDia" />
                    <span class="del-dia__sello">−{{ delDia.descuento }}%<small>solo hoy</small></span>
                </router-link>

                <div class="del-dia__info">
                    <span class="eyebrow">⚡ El libro del día</span>
                    <h2 class="del-dia__titulo font-display">{{ delDia.titulo }}</h2>
                    <p class="del-dia__autor">de <strong>{{ delDia.autor?.nombre }}</strong></p>
                    <p v-if="delDia.sinopsis" class="del-dia__sinopsis">{{ delDia.sinopsis }}</p>

                    <div class="reloj" aria-live="off">
                        <span class="reloj__etiqueta">La oferta termina en</span>
                        <div class="reloj__cifras">
                            <span v-for="(v, k) in cuentaAtras" :key="k" class="reloj__bloque">
                                <strong class="font-display">{{ v }}</strong>
                                <small>{{ { h: 'horas', m: 'min', s: 'seg' }[k] }}</small>
                            </span>
                        </div>
                    </div>

                    <div class="del-dia__compra">
                        <PrecioLibro :libro="delDia" tam="grande" />
                        <div class="d-flex flex-wrap ga-2">
                            <v-btn color="primary" size="large" rounded="pill" prepend-icon="mdi-cart-plus" @click="carrito.agregar(delDia)">
                                Añadir al carrito
                            </v-btn>
                            <v-btn :to="`/libros/${delDia.id}`" variant="outlined" size="large" rounded="pill">Ver libro</v-btn>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============ ¿QUÉ LEO HOY? ============ -->
        <section id="animo" class="seccion seccion--tinte">
            <div class="contenedor">
                <div class="text-center mb-8" v-revelar>
                    <span class="eyebrow">Recomendaciones a tu medida</span>
                    <h2 class="seccion__titulo font-display">¿Cómo te sientes hoy?</h2>
                    <p class="text-medium-emphasis mt-2">Elige tu ánimo y te proponemos cuatro lecturas perfectas para este momento.</p>
                </div>

                <div class="animos" role="radiogroup" aria-label="Estado de ánimo" v-revelar="80">
                    <button
                        v-for="a in animos"
                        :key="a.clave"
                        type="button"
                        role="radio"
                        :aria-checked="animo?.clave === a.clave"
                        class="animo"
                        :class="{ activo: animo?.clave === a.clave }"
                        @click="recomendar(a)"
                    >
                        <span class="animo__emoji">{{ a.emoji }}</span>
                        <span class="animo__titulo">{{ a.titulo }}</span>
                    </button>
                </div>

                <Transition name="recomendacion" mode="out-in">
                    <div v-if="animo" :key="animo.clave + recomendadosClave" class="recomendacion">
                        <p class="recomendacion__frase font-display">
                            {{ animo.emoji }} {{ animo.frase }}
                            <button type="button" class="recomendacion__otra" :disabled="cargandoAnimo" @click="recomendar(animo)">
                                <v-icon icon="mdi-shuffle-variant" size="16" /> Otras ideas
                            </button>
                        </p>
                        <div class="rejilla-4">
                            <template v-if="cargandoAnimo">
                                <div v-for="n in 4" :key="n" class="esqueleto" />
                            </template>
                            <LibroCard v-for="libro in recomendados" v-else :key="libro.id" :libro="libro" />
                        </div>
                    </div>
                </Transition>
            </div>
        </section>

        <!-- ============ OFERTAS ============ -->
        <section v-if="ofertas.length" class="contenedor seccion">
            <div class="seccion__cabecera" v-revelar>
                <div>
                    <span class="eyebrow">🔥 Precios que enamoran</span>
                    <h2 class="seccion__titulo font-display">Ofertas de la semana</h2>
                </div>
                <div class="d-flex ga-2 align-center">
                    <v-btn icon="mdi-arrow-left" variant="outlined" size="small" aria-label="Anterior" @click="desplazar(estanteOfertas, -1)" />
                    <v-btn icon="mdi-arrow-right" variant="outlined" size="small" aria-label="Siguiente" @click="desplazar(estanteOfertas, 1)" />
                </div>
            </div>
            <div ref="estanteOfertas" class="estante" v-revelar="100">
                <LibroCard v-for="libro in ofertas" :key="libro.id" :libro="libro" class="estante__item" />
            </div>
            <div class="text-center mt-6">
                <v-btn to="/catalogo?ofertas=1" variant="text" color="primary" append-icon="mdi-arrow-right" size="large">Ver todas las ofertas</v-btn>
            </div>
        </section>

        <!-- ============ MÁS VENDIDOS ============ -->
        <section class="contenedor seccion">
            <div class="leidos">
                <div class="leidos__intro" v-revelar>
                    <span class="eyebrow">Lo que todos están leyendo</span>
                    <h2 class="seccion__titulo font-display">Los más vendidos</h2>
                    <p class="text-medium-emphasis mt-3">
                        Los títulos que más lectores se han llevado a casa. Si todos hablan de ellos, por algo será.
                    </p>
                    <v-btn to="/catalogo?orden=vendidos" color="primary" rounded="pill" class="mt-6" append-icon="mdi-arrow-right">
                        Ver ranking completo
                    </v-btn>
                </div>

                <ol class="leidos__lista">
                    <li v-for="(libro, i) in masVendidos" :key="libro.id" v-revelar="i * 70">
                        <router-link :to="`/libros/${libro.id}`" class="leido enlace-limpio">
                            <span class="leido__pos font-display">{{ String(i + 1).padStart(2, '0') }}</span>
                            <div class="leido__portada"><LibroPortada :libro="libro" /></div>
                            <div class="leido__info">
                                <span class="leido__titulo font-display">{{ libro.titulo }}</span>
                                <span class="leido__autor">{{ libro.autor?.nombre }}</span>
                                <PrecioLibro :libro="libro" :con-porcentaje="false" class="mt-1" />
                            </div>
                            <v-icon icon="mdi-chevron-right" class="leido__flecha" />
                        </router-link>
                    </li>
                </ol>
            </div>
        </section>

        <!-- ============ JUEGO ============ -->
        <section class="contenedor">
            <div class="visita juego-promo" v-revelar>
                <div class="visita__deco" aria-hidden="true" />
                <div class="visita__texto">
                    <span class="eyebrow eyebrow--claro">Mente activa · Menos pantalla, más mente</span>
                    <h2 class="visita__titulo font-display">Entrena tu mente y suelta el celular</h2>
                    <p class="visita__bajada">
                        Memoramas, crucigramas y sopas de letras que puedes imprimir, el juego «Primeras líneas» y un reto de
                        20 minutos de lectura sin pantalla. Cada actividad suma puntos del club.
                    </p>
                    <div class="d-flex flex-wrap ga-3 mt-6">
                        <v-btn to="/mente" color="secondary" rounded="pill" size="large" prepend-icon="mdi-brain">Explorar Mente activa</v-btn>
                        <v-btn to="/mente/crucigrama" variant="outlined" color="white" rounded="pill" size="large" prepend-icon="mdi-grid">Crucigrama del día</v-btn>
                    </div>
                </div>
                <blockquote class="juego-promo__cita font-display">
                    <span aria-hidden="true">“</span>
                    Era un día luminoso y frío de abril y los relojes daban las trece.
                    <footer>¿Sabes de qué libro es?</footer>
                </blockquote>
            </div>
        </section>

        <!-- ============ NOVEDADES ============ -->
        <section class="contenedor seccion">
            <div class="seccion__cabecera" v-revelar>
                <div>
                    <span class="eyebrow">Recién llegados</span>
                    <h2 class="seccion__titulo font-display">Novedades en la estantería</h2>
                </div>
                <div class="d-flex ga-2 align-center">
                    <v-btn icon="mdi-arrow-left" variant="outlined" size="small" aria-label="Anterior" @click="desplazar(estante, -1)" />
                    <v-btn icon="mdi-arrow-right" variant="outlined" size="small" aria-label="Siguiente" @click="desplazar(estante, 1)" />
                </div>
            </div>

            <div ref="estante" class="estante" v-revelar="100">
                <template v-if="cargando">
                    <div v-for="n in 6" :key="n" class="esqueleto" />
                </template>
                <LibroCard v-for="libro in novedades" v-else :key="libro.id" :libro="libro" class="estante__item" />
            </div>
        </section>

        <!-- ============ CLUB DE LECTORES ============ -->
        <section id="club" class="seccion seccion--tinte">
            <div class="contenedor">
                <div class="text-center mb-10" v-revelar>
                    <span class="eyebrow">Club de lectores · gratis</span>
                    <h2 class="seccion__titulo font-display">Cada página cuenta</h2>
                    <p class="text-medium-emphasis mt-2 club__bajada">
                        Gana puntos comprando, opinando y jugando. Canjéalos por descuentos:
                        <strong>100 puntos = {{ dinero(100 * reglas.valor_canje) }}</strong>. Y sube de nivel mientras lees.
                    </p>
                </div>

                <div class="pasos">
                    <div v-for="(p, i) in formasDeGanar" :key="p.titulo" v-revelar="i * 90" class="paso">
                        <span class="paso__num font-display">+{{ p.puntos }}</span>
                        <span class="paso__icono"><v-icon :icon="p.icono" size="28" /></span>
                        <h3 class="paso__titulo font-display">{{ p.titulo }}</h3>
                        <p class="paso__texto">{{ p.texto }}</p>
                    </div>
                </div>

                <div class="niveles" v-revelar>
                    <div v-for="(n, i) in niveles" :key="n.nombre" class="nivel" :style="{ '--color': n.color }">
                        <span class="nivel__icono"><v-icon :icon="n.icono" size="26" /></span>
                        <span class="nivel__num">Nivel {{ i + 1 }}</span>
                        <strong class="nivel__nombre font-display">{{ n.nombre }}</strong>
                        <span class="nivel__desde">{{ n.desde ? `desde ${n.desde} puntos` : 'al registrarte' }}</span>
                    </div>
                </div>

                <div class="text-center mt-10">
                    <v-btn
                        v-if="!socio.autenticado"
                        :to="{ path: '/acceso', query: { modo: 'registro' } }"
                        color="primary"
                        rounded="pill"
                        size="x-large"
                        prepend-icon="mdi-gift-outline"
                    >
                        Únete y recibe {{ reglas.bienvenida }} puntos
                    </v-btn>
                    <v-btn v-else :to="{ path: '/mi-cuenta', query: { pestana: 'club' } }" color="primary" rounded="pill" size="x-large" prepend-icon="mdi-trophy-outline">
                        Ver mi nivel · {{ socio.socio?.puntos ?? 0 }} puntos
                    </v-btn>
                </div>
            </div>
        </section>

        <!-- ============ OPINIONES ============ -->
        <section v-if="resenas.length" class="contenedor seccion">
            <div class="text-center mb-10" v-revelar>
                <span class="eyebrow">Lectores que recomiendan</span>
                <h2 class="seccion__titulo font-display">Lo que dicen nuestros lectores</h2>
            </div>
            <div class="opiniones">
                <figure v-for="(r, i) in resenas" :key="r.id" class="opinion" v-revelar="i * 90">
                    <Estrellas :valor="r.puntuacion" :tam="18" />
                    <blockquote>
                        <strong v-if="r.titulo" class="font-display d-block mb-1">{{ r.titulo }}</strong>
                        {{ r.texto }}
                    </blockquote>
                    <figcaption>
                        <span class="opinion__avatar">{{ r.autor.charAt(0) }}</span>
                        <div>
                            <strong>{{ r.autor }}</strong>
                            <router-link :to="`/libros/${r.libro.id}`" class="d-block">sobre «{{ r.libro.titulo }}»</router-link>
                        </div>
                    </figcaption>
                </figure>
            </div>
        </section>

        <!-- ============ CATEGORÍAS ============ -->
        <section class="contenedor seccion pt-0">
            <div class="seccion__cabecera" v-revelar>
                <div>
                    <span class="eyebrow">Encuentra tu género</span>
                    <h2 class="seccion__titulo font-display">Explora por categoría</h2>
                </div>
            </div>

            <div class="categorias">
                <router-link
                    v-for="(c, i) in categorias"
                    :key="c.id"
                    v-revelar="i * 60"
                    :to="{ path: '/catalogo', query: { categoria: c.id } }"
                    class="categoria enlace-limpio"
                >
                    <span class="categoria__icono"><v-icon :icon="iconoCategoria(c.nombre)" size="26" /></span>
                    <span class="categoria__nombre font-display">{{ c.nombre }}</span>
                    <span class="categoria__desc">{{ c.descripcion }}</span>
                    <span class="categoria__pie">
                        {{ c.libros_count }} {{ c.libros_count === 1 ? 'título' : 'títulos' }}
                        <v-icon icon="mdi-arrow-right" size="16" class="categoria__flecha" />
                    </span>
                </router-link>
            </div>
        </section>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import http from '@/api/http';
import sitio from '@/config/sitio';
import vRevelar from '@/directives/revelar';
import { iconoCategoria } from '@/utils/categorias';
import { dinero } from '@/utils/moneda';
import { useCarritoStore } from '@/stores/carrito';
import { useSocioStore } from '@/stores/socio';
import LibroCard from '@/components/publico/LibroCard.vue';
import LibroPortada from '@/components/publico/LibroPortada.vue';
import PrecioLibro from '@/components/publico/PrecioLibro.vue';
import Estrellas from '@/components/publico/Estrellas.vue';

const router = useRouter();
const carrito = useCarritoStore();
const socio = useSocioStore();

const cargando = ref(true);
const novedades = ref([]);
const ofertas = ref([]);
const masVendidos = ref([]);
const categorias = ref([]);
const resenas = ref([]);
const animos = ref([]);
const delDia = ref(null);
const termino = ref('');
const estante = ref(null);
const estanteOfertas = ref(null);

// Mismos valores que config/tienda.php (solo para textos)
const reglas = { juego_acierto: 10, juego_max_diario: 5, valor_canje: 0.1, bienvenida: 50, resena: 30 };

const niveles = [
    { nombre: 'Lector curioso', desde: 0, icono: 'mdi-sprout', color: '#5FB3A1' },
    { nombre: 'Lector ávido', desde: 300, icono: 'mdi-book-open-variant', color: '#2F7FC1' },
    { nombre: 'Devorador de libros', desde: 1000, icono: 'mdi-fire', color: '#E07A3F' },
    { nombre: 'Leyenda de las letras', desde: 2500, icono: 'mdi-crown', color: '#C9A227' },
];

const formasDeGanar = [
    { puntos: 1, icono: 'mdi-shopping-outline', titulo: 'Compra', texto: `Un punto por cada ${dinero(10)} de tus pedidos.` },
    { puntos: reglas.resena, icono: 'mdi-comment-quote-outline', titulo: 'Opina', texto: 'Escribe una reseña de un libro y ayuda a otros lectores.' },
    { puntos: reglas.juego_acierto, icono: 'mdi-puzzle-outline', titulo: 'Juega', texto: 'Adivina libros por su primera frase en «Primeras líneas».' },
    { puntos: reglas.bienvenida, icono: 'mdi-gift-outline', titulo: 'Únete', texto: 'Regalo de bienvenida al crear tu cuenta. ¡Gratis!' },
];

const ventajas = [
    { icono: 'mdi-truck-fast-outline', titulo: 'Envío gratis', texto: `En pedidos desde ${dinero(sitio.envioGratisDesde)}` },
    { icono: 'mdi-trophy-outline', titulo: 'Club de lectores', texto: 'Puntos y descuentos en cada compra' },
    { icono: 'mdi-star-outline', titulo: 'Reseñas reales', texto: 'Opiniones de lectores como tú' },
    { icono: 'mdi-shield-check-outline', titulo: 'Compra segura', texto: 'Paga con tarjeta o al recibir' },
];

const destacados = computed(() => (masVendidos.value.length >= 3 ? masVendidos.value : novedades.value).slice(0, 3));

// ---- Cuenta atrás del libro del día ----
const ahora = ref(Date.now());
let reloj = null;

const cuentaAtras = computed(() => {
    const fin = delDia.value ? new Date(delDia.value.termina).getTime() : 0;
    const resta = Math.max(0, Math.floor((fin - ahora.value) / 1000));
    const dos = (n) => String(n).padStart(2, '0');
    return { h: dos(Math.floor(resta / 3600)), m: dos(Math.floor((resta % 3600) / 60)), s: dos(resta % 60) };
});

// ---- ¿Qué leo hoy? ----
const animo = ref(null);
const recomendados = ref([]);
const recomendadosClave = ref(0);
const cargandoAnimo = ref(false);

async function recomendar(a) {
    animo.value = a;
    cargandoAnimo.value = true;
    try {
        const { data } = await http.get(`/publico/recomendar/${a.clave}`);
        recomendados.value = data.libros;
        recomendadosClave.value++;
    } finally {
        cargandoAnimo.value = false;
    }
}

function buscar() {
    const q = termino.value.trim();
    router.push({ path: '/catalogo', query: q ? { q } : {} });
}

function desplazar(el, dir) {
    if (el) el.scrollBy({ left: dir * el.clientWidth * 0.8, behavior: 'smooth' });
}

onMounted(async () => {
    reloj = setInterval(() => (ahora.value = Date.now()), 1000);
    try {
        const { data } = await http.get('/publico/resumen');
        delDia.value = data.libro_del_dia;
        novedades.value = data.novedades;
        ofertas.value = data.ofertas;
        masVendidos.value = data.mas_vendidos;
        resenas.value = data.ultimas_resenas;
        animos.value = data.animos;
        categorias.value = data.categorias.filter((c) => c.libros_count > 0);
    } finally {
        cargando.value = false;
    }
});

onBeforeUnmount(() => clearInterval(reloj));
</script>
<style scoped>
/* ================= HERO ================= */
.hero {
    position: relative;
    overflow: hidden;
    padding: 132px 0 88px;
    background:
        radial-gradient(900px 520px at 88% 18%, rgba(var(--v-theme-secondary), 0.2), transparent 62%),
        radial-gradient(760px 520px at -5% 105%, rgba(var(--v-theme-primary), 0.18), transparent 60%),
        rgb(var(--v-theme-background));
}

.hero__grano {
    position: absolute;
    inset: 0;
    opacity: 0.35;
    pointer-events: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='2' stitchTiles='stitch'/%3E%3CfeColorMatrix values='0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 .08 0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
}

.hero__grid {
    position: relative;
    display: grid;
    gap: 56px;
    align-items: center;
    grid-template-columns: 1fr;
}

@media (min-width: 960px) {
    .hero {
        padding: 150px 0 110px;
    }
    .hero__grid {
        grid-template-columns: 1.15fr 1fr;
    }
}

.eyebrow__linea {
    width: 28px;
    height: 2px;
    background: currentColor;
}

.hero__titulo {
    margin-top: 20px;
    font-size: clamp(2.6rem, 6.4vw, 5.2rem);
    font-weight: 600;
    line-height: 1.02;
    letter-spacing: -0.03em;
    text-wrap: balance;
}

.hero__titulo em {
    font-style: italic;
    font-weight: 500;
    color: rgb(var(--v-theme-primary));
    position: relative;
    white-space: nowrap;
}

.hero__titulo em::after {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0.06em;
    height: 0.14em;
    background: rgba(var(--v-theme-secondary), 0.45);
    border-radius: 4px;
    z-index: -1;
}

.hero__bajada {
    margin-top: 22px;
    max-width: 520px;
    font-size: 1.12rem;
    line-height: 1.65;
    color: rgba(var(--v-theme-on-background), 0.7);
}

/* Buscador */
.buscador {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 34px;
    max-width: 560px;
    padding: 6px 6px 6px 18px;
    border-radius: 999px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    box-shadow: 0 18px 40px -18px rgba(0, 0, 0, 0.3);
    transition:
        box-shadow 0.2s,
        border-color 0.2s;
}

.buscador:focus-within {
    border-color: rgba(var(--v-theme-primary), 0.55);
    box-shadow:
        0 0 0 4px rgba(var(--v-theme-primary), 0.12),
        0 18px 40px -18px rgba(0, 0, 0, 0.3);
}

.buscador__icono {
    opacity: 0.5;
}

.buscador__input {
    flex: 1;
    min-width: 0;
    padding: 10px 4px;
    border: 0;
    outline: none;
    background: transparent;
    font-size: 1rem;
    color: rgb(var(--v-theme-on-surface));
}

.buscador__input::-webkit-search-cancel-button {
    display: none;
}

.hero__chips {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-top: 22px;
}

.chip {
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 0.85rem;
    font-weight: 500;
    background: rgba(var(--v-theme-on-surface), 0.05);
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    transition: all 0.2s;
}

.chip:hover {
    background: rgba(var(--v-theme-primary), 0.1);
    border-color: rgba(var(--v-theme-primary), 0.3);
    color: rgb(var(--v-theme-primary));
}

/* Entrada del hero */
.hero__aparece {
    animation: aparecer 0.8s cubic-bezier(0.2, 0.7, 0.2, 1) both;
    animation-delay: var(--d);
}

@keyframes aparecer {
    from {
        opacity: 0;
        transform: translateY(18px);
    }
}

/* Abanico de libros */
.hero__visual {
    position: relative;
    height: 380px;
    display: grid;
    place-items: center;
}

@media (min-width: 960px) {
    .hero__visual {
        height: 480px;
    }
}

.hero__circulo {
    position: absolute;
    width: 360px;
    height: 360px;
    border-radius: 50%;
    background: radial-gradient(circle at 35% 30%, rgba(var(--v-theme-secondary), 0.55), rgba(var(--v-theme-secondary), 0.08) 70%);
    filter: blur(2px);
}

.hero__circulo--2 {
    width: 460px;
    height: 460px;
    background: none;
    border: 1px dashed rgba(var(--v-theme-on-background), 0.15);
    animation: girar 60s linear infinite;
}

@keyframes girar {
    to {
        transform: rotate(360deg);
    }
}

.abanico {
    position: relative;
    width: 200px;
    height: 300px;
}

@media (min-width: 960px) {
    .abanico {
        width: 230px;
        height: 345px;
    }
}

.abanico__libro {
    position: absolute;
    inset: 0;
    animation: entrarLibro 1s cubic-bezier(0.2, 0.7, 0.2, 1) both, flotar 7s ease-in-out infinite;
}

.abanico__libro--0 {
    --r: -14deg;
    --x: -58%;
    --y: 6%;
    animation-delay: 0.25s, 1.2s;
}

.abanico__libro--1 {
    --r: 12deg;
    --x: 58%;
    --y: 4%;
    animation-delay: 0.35s, 1.6s;
}

.abanico__libro--2 {
    --r: -2deg;
    --x: 0%;
    --y: -4%;
    z-index: 2;
    animation-delay: 0.45s, 2s;
}

.abanico__libro {
    transform: translate(var(--x), var(--y)) rotate(var(--r));
}

@keyframes entrarLibro {
    from {
        opacity: 0;
        transform: translate(0, 30%) rotate(0deg) scale(0.9);
    }
}

@keyframes flotar {
    0%,
    100% {
        transform: translate(var(--x), var(--y)) rotate(var(--r));
    }
    50% {
        transform: translate(var(--x), calc(var(--y) - 10px)) rotate(calc(var(--r) * 0.85));
    }
}

/* ================= CIFRAS ================= */
.cifras {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    margin-top: -40px;
    border-radius: 20px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.07);
    box-shadow: 0 30px 60px -40px rgba(0, 0, 0, 0.35);
    overflow: hidden;
}

@media (min-width: 960px) {
    .cifras {
        grid-template-columns: repeat(4, 1fr);
    }
}

.cifra {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 28px 24px;
    border-right: 1px solid rgba(var(--v-theme-on-surface), 0.07);
    border-bottom: 1px solid rgba(var(--v-theme-on-surface), 0.07);
}

.cifra__numero {
    font-size: clamp(2rem, 4vw, 2.8rem);
    font-weight: 600;
    line-height: 1;
    color: rgb(var(--v-theme-primary));
}

.cifra__texto {
    font-size: 0.9rem;
    color: rgba(var(--v-theme-on-surface), 0.6);
}

/* ================= SECCIONES ================= */
.seccion {
    padding-top: 96px;
}

.seccion--tinte {
    margin-top: 96px;
    padding: 88px 0;
    background:
        linear-gradient(180deg, rgba(var(--v-theme-primary), 0.06), rgba(var(--v-theme-secondary), 0.06));
}

.seccion__cabecera {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 36px;
}

.seccion__titulo {
    margin-top: 8px;
    font-size: clamp(1.9rem, 3.6vw, 2.8rem);
    font-weight: 600;
    line-height: 1.1;
}

/* Estante horizontal */
.estante {
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(150px, 176px);
    gap: 28px;
    overflow-x: auto;
    padding: 12px 4px 20px;
    scroll-snap-type: x mandatory;
    scrollbar-width: thin;
}

.estante > * {
    scroll-snap-align: start;
}

.esqueleto {
    aspect-ratio: 2 / 3;
    border-radius: 6px;
    background: linear-gradient(
        100deg,
        rgba(var(--v-theme-on-surface), 0.06) 30%,
        rgba(var(--v-theme-on-surface), 0.12) 50%,
        rgba(var(--v-theme-on-surface), 0.06) 70%
    );
    background-size: 300% 100%;
    animation: brillo 1.4s ease infinite;
}

@keyframes brillo {
    to {
        background-position: -100% 0;
    }
}

/* Categorías */
.categorias {
    display: grid;
    gap: 18px;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
}

.categoria {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 26px;
    border-radius: 18px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.07);
    transition:
        transform 0.3s cubic-bezier(0.2, 0.7, 0.2, 1),
        box-shadow 0.3s,
        border-color 0.3s;
}

.categoria:hover {
    transform: translateY(-4px);
    border-color: rgba(var(--v-theme-primary), 0.3);
    box-shadow: 0 24px 40px -28px rgba(var(--v-theme-primary), 0.6);
}

.categoria__icono {
    display: grid;
    place-items: center;
    width: 52px;
    height: 52px;
    margin-bottom: 8px;
    border-radius: 14px;
    background: rgba(var(--v-theme-primary), 0.1);
    color: rgb(var(--v-theme-primary));
    transition: all 0.3s;
}

.categoria:hover .categoria__icono {
    background: rgb(var(--v-theme-primary));
    color: rgb(var(--v-theme-on-primary));
    transform: rotate(-6deg);
}

.categoria__nombre {
    font-size: 1.3rem;
    font-weight: 600;
}

.categoria__desc {
    flex: 1;
    font-size: 0.9rem;
    color: rgba(var(--v-theme-on-surface), 0.6);
}

.categoria__pie {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 10px;
    font-size: 0.85rem;
    font-weight: 600;
    color: rgb(var(--v-theme-primary));
}

.categoria__flecha {
    transition: transform 0.3s;
}

.categoria:hover .categoria__flecha {
    transform: translateX(4px);
}

/* Más leídos */
.leidos {
    display: grid;
    gap: 48px;
}

@media (min-width: 960px) {
    .leidos {
        grid-template-columns: 0.8fr 1.2fr;
        align-items: start;
    }
    .leidos__intro {
        position: sticky;
        top: 110px;
    }
}

.leidos__lista {
    list-style: none;
    display: grid;
    gap: 4px;
}

@media (min-width: 600px) {
    .leidos__lista {
        grid-template-columns: 1fr 1fr;
        column-gap: 24px;
    }
}

.leido {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 14px 12px;
    border-radius: 14px;
    transition: background-color 0.2s;
}

.leido:hover {
    background: rgba(var(--v-theme-on-surface), 0.04);
}

.leido__pos {
    width: 34px;
    font-size: 1.6rem;
    font-weight: 500;
    font-style: italic;
    color: rgba(var(--v-theme-secondary), 0.95);
}

.leido__portada {
    width: 54px;
    flex-shrink: 0;
}

.leido__info {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-width: 0;
}

.leido__titulo {
    font-size: 1.02rem;
    font-weight: 600;
    line-height: 1.25;
}

.leido__autor {
    font-size: 0.85rem;
    color: rgba(var(--v-theme-on-surface), 0.6);
}

.leido__flecha {
    opacity: 0;
    transition: all 0.2s;
}

.leido:hover .leido__flecha {
    opacity: 0.6;
    transform: translateX(3px);
}

/* Pasos */
.pasos {
    display: grid;
    gap: 24px;
}

@media (min-width: 960px) {
    .pasos {
        grid-template-columns: repeat(3, 1fr);
    }
}

.paso {
    position: relative;
    padding: 36px 30px 32px;
    border-radius: 22px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.07);
    overflow: hidden;
}

.paso__num {
    position: absolute;
    top: -18px;
    right: 14px;
    font-size: 8rem;
    font-weight: 700;
    line-height: 1;
    color: rgba(var(--v-theme-primary), 0.07);
}

.paso__icono {
    display: grid;
    place-items: center;
    width: 58px;
    height: 58px;
    border-radius: 50%;
    background: rgb(var(--v-theme-secondary));
    color: #1d1d1d;
}

.paso__titulo {
    margin-top: 22px;
    font-size: 1.5rem;
    font-weight: 600;
}

.paso__texto {
    margin-top: 8px;
    line-height: 1.6;
    color: rgba(var(--v-theme-on-surface), 0.65);
}

/* Visítanos */
#como-funciona,
#visitanos {
    scroll-margin-top: 90px;
}

#visitanos {
    padding-top: 96px;
}

.visita {
    position: relative;
    display: grid;
    gap: 40px;
    padding: 48px 28px;
    border-radius: 28px;
    overflow: hidden;
    color: #fff;
    background: linear-gradient(135deg, #163a30, #1e5b4f 60%, #2c6e5f);
}

@media (min-width: 960px) {
    .visita {
        grid-template-columns: 1.3fr 1fr;
        align-items: center;
        padding: 64px;
    }
}

.visita__deco {
    position: absolute;
    right: -120px;
    top: -120px;
    width: 380px;
    height: 380px;
    border-radius: 50%;
    border: 60px solid rgba(232, 194, 122, 0.12);
}

.eyebrow--claro {
    color: #e8c27a;
}

.visita__titulo {
    margin-top: 10px;
    font-size: clamp(2rem, 4vw, 3rem);
    font-weight: 600;
    line-height: 1.08;
}

.visita__bajada {
    margin-top: 14px;
    max-width: 480px;
    line-height: 1.65;
    color: rgba(255, 255, 255, 0.78);
}

.visita__horario {
    position: relative;
    padding: 28px;
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.07);
    border: 1px solid rgba(255, 255, 255, 0.12);
    backdrop-filter: blur(6px);
}

.horario__fila {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px dashed rgba(255, 255, 255, 0.18);
    color: rgba(255, 255, 255, 0.78);
}

.horario__fila strong {
    color: #fff;
    font-weight: 600;
}

.horario__direccion {
    display: flex;
    gap: 8px;
    margin-top: 18px;
    font-size: 0.92rem;
    color: rgba(255, 255, 255, 0.78);
}

@media (prefers-reduced-motion: reduce) {
    .hero__aparece,
    .abanico__libro,
    .hero__circulo--2 {
        animation: none !important;
    }
}
</style>

<style scoped>
/* ================= Estilos de la tienda ================= */
.chip--oferta {
    border-color: rgba(194, 65, 12, 0.35) !important;
    color: #C2410C !important;
}

/* Ventajas */
.ventajas {
    list-style: none;
    margin: 0;
    padding: 22px 24px;
    display: grid;
    gap: 18px 24px;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    border-radius: 22px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.07);
    box-shadow: 0 20px 50px -35px rgba(0, 0, 0, 0.35);
}

.ventajas li {
    display: flex;
    align-items: center;
    gap: 14px;
}

.ventajas__icono {
    flex: none;
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    border-radius: 14px;
    background: rgba(var(--v-theme-primary), 0.1);
    color: rgb(var(--v-theme-primary));
}

.ventajas strong {
    display: block;
    font-size: 0.98rem;
}

.ventajas span {
    font-size: 0.85rem;
    color: rgba(var(--v-theme-on-surface), 0.62);
}

/* Libro del día */
.del-dia {
    position: relative;
    display: grid;
    gap: 40px;
    padding: 36px 26px;
    border-radius: 32px;
    overflow: hidden;
    background: linear-gradient(135deg, #FFF4E0 0%, #FBE3C8 55%, #F6D3B0 100%);
    color: #2b2118;
}

.v-theme--dark .del-dia {
    background: linear-gradient(135deg, #3a2a1a 0%, #4a2f1c 60%, #5a3420 100%);
    color: #fbeee0;
}

@media (min-width: 960px) {
    .del-dia {
        grid-template-columns: 340px 1fr;
        gap: 64px;
        padding: 56px 64px;
        align-items: center;
    }
}

.del-dia__fondo {
    position: absolute;
    right: -140px;
    top: -140px;
    width: 420px;
    height: 420px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(232, 169, 58, 0.45), transparent 65%);
    pointer-events: none;
}

.del-dia__portada {
    position: relative;
    display: block;
    width: min(260px, 70%);
    margin: 0 auto;
    transform: rotate(-4deg);
    transition: transform 0.4s ease;
    filter: drop-shadow(0 30px 40px rgba(80, 40, 10, 0.35));
}

.del-dia__portada:hover {
    transform: rotate(0) scale(1.03);
}

.del-dia__sello {
    position: absolute;
    top: -18px;
    right: -22px;
    z-index: 5;
    display: grid;
    place-items: center;
    width: 92px;
    height: 92px;
    border-radius: 50%;
    background: #C2410C;
    color: #fff;
    font-family: 'Fraunces', Georgia, serif;
    font-size: 1.6rem;
    font-weight: 700;
    line-height: 1;
    text-align: center;
    transform: rotate(12deg);
    box-shadow: 0 12px 24px -8px rgba(194, 65, 12, 0.7);
    animation: latir 2.4s ease-in-out infinite;
}

.del-dia__sello small {
    display: block;
    margin-top: -14px;
    font-family: 'Inter', sans-serif;
    font-size: 0.62rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

@keyframes latir {
    0%, 100% { transform: rotate(12deg) scale(1); }
    50% { transform: rotate(12deg) scale(1.07); }
}

.del-dia__info {
    position: relative;
}

.del-dia__titulo {
    margin-top: 8px;
    font-size: clamp(2rem, 4.4vw, 3.2rem);
    font-weight: 600;
    line-height: 1.05;
    letter-spacing: -0.02em;
}

.del-dia__autor {
    margin-top: 6px;
    font-size: 1.05rem;
    opacity: 0.8;
}

.del-dia__sinopsis {
    margin-top: 16px;
    max-width: 560px;
    line-height: 1.65;
    opacity: 0.85;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.reloj {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px 16px;
    margin-top: 22px;
}

.reloj__etiqueta {
    font-size: 0.82rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    opacity: 0.7;
}

.reloj__cifras {
    display: flex;
    gap: 8px;
}

.reloj__bloque {
    display: grid;
    place-items: center;
    min-width: 62px;
    padding: 8px 6px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.65);
    box-shadow: inset 0 0 0 1px rgba(120, 60, 20, 0.12);
}

.v-theme--dark .reloj__bloque {
    background: rgba(0, 0, 0, 0.25);
}

.reloj__bloque strong {
    font-size: 1.6rem;
    font-weight: 600;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}

.reloj__bloque small {
    font-size: 0.66rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    opacity: 0.65;
}

.del-dia__compra {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 16px 28px;
    margin-top: 26px;
}

/* ¿Qué leo hoy? */
#animo,
#club {
    scroll-margin-top: 80px;
}

.animos {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    max-width: 960px;
    margin: 0 auto;
}

@media (min-width: 600px) {
    .animos {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (min-width: 960px) {
    .animos {
        grid-template-columns: repeat(6, 1fr);
    }
}

.animo {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 18px 10px;
    border-radius: 20px;
    border: 2px solid transparent;
    background: rgb(var(--v-theme-surface));
    box-shadow: 0 10px 24px -18px rgba(0, 0, 0, 0.4);
    cursor: pointer;
    color: inherit;
    font: inherit;
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
}

.animo:hover {
    transform: translateY(-4px);
}

.animo.activo {
    border-color: rgb(var(--v-theme-primary));
    box-shadow: 0 16px 30px -18px rgba(var(--v-theme-primary), 0.8);
}

.animo__emoji {
    font-size: 2.2rem;
    line-height: 1;
    transition: transform 0.3s cubic-bezier(0.3, 1.6, 0.5, 1);
}

.animo:hover .animo__emoji,
.animo.activo .animo__emoji {
    transform: scale(1.2) rotate(-6deg);
}

.animo__titulo {
    font-size: 0.88rem;
    font-weight: 600;
    text-align: center;
    line-height: 1.25;
}

.recomendacion {
    margin-top: 36px;
}

.recomendacion__frase {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 8px 16px;
    margin-bottom: 26px;
    font-size: 1.3rem;
    text-align: center;
}

.recomendacion__otra {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 12px;
    border-radius: 999px;
    border: 1px solid rgba(var(--v-theme-primary), 0.35);
    background: none;
    color: rgb(var(--v-theme-primary));
    font-family: 'Inter', sans-serif;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
}

.rejilla-4 {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 28px 20px;
}

@media (min-width: 960px) {
    .rejilla-4 {
        grid-template-columns: repeat(4, 1fr);
        gap: 32px;
    }
}

.recomendacion-enter-active,
.recomendacion-leave-active {
    transition: opacity 0.3s ease, transform 0.3s ease;
}

.recomendacion-enter-from {
    opacity: 0;
    transform: translateY(12px);
}

.recomendacion-leave-to {
    opacity: 0;
}

/* Juego */
.juego-promo {
    background: linear-gradient(135deg, #1b1f3b, #2f2a5e 55%, #4b2f6b) !important;
}

.juego-promo__cita {
    position: relative;
    margin: 0;
    padding: 32px 28px 26px;
    border-radius: 22px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.14);
    font-size: clamp(1.3rem, 2.4vw, 1.75rem);
    font-style: italic;
    line-height: 1.4;
    color: #fff;
    transform: rotate(1.5deg);
}

.juego-promo__cita > span {
    position: absolute;
    top: -34px;
    left: 18px;
    font-size: 6rem;
    line-height: 1;
    color: #E8C27A;
}

.juego-promo__cita footer {
    margin-top: 14px;
    font-family: 'Inter', sans-serif;
    font-size: 0.85rem;
    font-style: normal;
    color: #E8C27A;
}

/* Club */
.club__bajada {
    max-width: 640px;
    margin-left: auto;
    margin-right: auto;
}

.pasos {
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)) !important;
}

.paso__num {
    font-size: 4.5rem !important;
    top: 4px !important;
}

.niveles {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-top: 40px;
}

.nivel {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    padding: 24px 16px;
    border-radius: 22px;
    text-align: center;
    background: rgb(var(--v-theme-surface));
    border-top: 4px solid var(--color);
}

.nivel__icono {
    display: grid;
    place-items: center;
    width: 56px;
    height: 56px;
    margin-bottom: 8px;
    border-radius: 50%;
    background: color-mix(in srgb, var(--color) 16%, transparent);
    color: var(--color);
}

.nivel__num {
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--color);
}

.nivel__nombre {
    font-size: 1.25rem;
    font-weight: 600;
}

.nivel__desde {
    font-size: 0.85rem;
    color: rgba(var(--v-theme-on-surface), 0.6);
}

/* Opiniones */
.opiniones {
    display: grid;
    gap: 20px;
}

@media (min-width: 960px) {
    .opiniones {
        grid-template-columns: repeat(3, 1fr);
    }
}

.opinion {
    display: flex;
    flex-direction: column;
    gap: 14px;
    margin: 0;
    padding: 26px;
    border-radius: 22px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.07);
}

.opinion blockquote {
    flex: 1;
    margin: 0;
    line-height: 1.65;
    color: rgba(var(--v-theme-on-surface), 0.82);
}

.opinion figcaption {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.9rem;
}

.opinion figcaption a {
    font-size: 0.85rem;
    color: rgb(var(--v-theme-primary));
    text-decoration: none;
}

.opinion__avatar {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgb(var(--v-theme-secondary));
    color: #fff;
    font-weight: 700;
}

@media (prefers-reduced-motion: reduce) {
    .del-dia__sello {
        animation: none;
    }
}
</style>
