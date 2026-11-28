<template>
    <section class="memo">
        <div class="contenedor">
            <nav class="migas">
                <router-link to="/mente" class="enlace-limpio"><v-icon icon="mdi-arrow-left" size="16" /> Mente activa</router-link>
            </nav>

            <header class="memo__cabecera">
                <div>
                    <span class="eyebrow">Memorama literario</span>
                    <h1 class="memo__titulo font-display">{{ modo === 'autor' ? 'Cada libro con su autor' : 'Encuentra las parejas' }}</h1>
                </div>

                <div class="opciones">
                    <v-btn-toggle v-model="modo" mandatory rounded="pill" density="comfortable" color="primary" variant="outlined" @update:model-value="nuevaPartida">
                        <v-btn value="autor">Autor y obra</v-btn>
                        <v-btn value="portadas">Portadas</v-btn>
                    </v-btn-toggle>
                    <v-btn-toggle v-model="nivel" mandatory rounded="pill" density="comfortable" color="secondary" variant="outlined" @update:model-value="nuevaPartida">
                        <v-btn v-for="(n, k) in NIVELES" :key="k" :value="k">{{ n.nombre }}</v-btn>
                    </v-btn-toggle>
                </div>
            </header>

            <div class="marcador">
                <span><v-icon icon="mdi-timer-outline" size="18" /> {{ reloj }}</span>
                <span><v-icon icon="mdi-gesture-tap" size="18" /> {{ movimientos }} movimientos</span>
                <span><v-icon icon="mdi-cards-heart-outline" size="18" /> {{ encontradas }} / {{ pares }} parejas</span>
                <v-btn variant="text" size="small" prepend-icon="mdi-refresh" @click="nuevaPartida">Reiniciar</v-btn>
            </div>

            <div v-if="cargando" class="text-center py-16"><v-progress-circular indeterminate color="primary" /></div>

            <div v-else class="tablero" :style="{ '--columnas': columnas }">
                <button
                    v-for="(carta, i) in cartas"
                    :key="carta.uid"
                    type="button"
                    class="carta"
                    :class="{ girada: carta.visible || carta.hecha, hecha: carta.hecha, fallo: carta.fallo }"
                    :style="{ '--i': i }"
                    :aria-label="carta.visible || carta.hecha ? carta.etiqueta : 'Carta boca abajo'"
                    :disabled="carta.hecha || bloqueado"
                    @click="voltear(carta)"
                >
                    <span class="carta__interior">
                        <span class="carta__dorso" aria-hidden="true">
                            <v-icon icon="mdi-bookshelf" size="28" />
                        </span>
                        <span class="carta__cara" aria-hidden="true">
                            <span v-if="carta.tipo === 'libro'" class="carta__libro">
                                <LibroPortada :libro="carta.libro" />
                            </span>
                            <span v-else class="carta__autor">
                                <span class="carta__avatar font-display">{{ iniciales(carta.libro.autor.nombre) }}</span>
                                <span class="carta__nombre font-display">{{ carta.libro.autor.nombre }}</span>
                            </span>
                        </span>
                    </span>
                </button>
            </div>

            <!-- Final -->
            <v-dialog v-model="terminado" max-width="560">
                <v-card rounded="xl" class="final">
                    <div class="final__estrellas" aria-label="Valoración">
                        <v-icon v-for="n in 3" :key="n" :icon="n <= estrellas ? 'mdi-star' : 'mdi-star-outline'" size="44" :color="n <= estrellas ? 'amber-darken-1' : 'grey-lighten-1'" />
                    </div>
                    <h2 class="font-display text-h4 text-center">{{ ['', '¡Bien hecho!', '¡Muy bien!', '¡Memoria de elefante!'][estrellas] }}</h2>
                    <p class="text-center text-medium-emphasis mt-2">
                        {{ pares }} parejas en {{ movimientos }} movimientos y {{ reloj }}.
                    </p>
                    <v-alert v-if="resultado?.puntos_ganados" type="success" variant="tonal" rounded="lg" class="mt-4" icon="mdi-star-four-points">
                        ¡Has ganado <strong>{{ resultado.puntos_ganados }} puntos</strong> del club!
                    </v-alert>
                    <v-alert v-else-if="resultado?.sinSesion" type="info" variant="tonal" rounded="lg" class="mt-4">
                        <router-link :to="{ name: 'acceso', query: { modo: 'registro', redirect: '/mente/memorama' } }">Crea tu cuenta</router-link>
                        y cada partida sumará puntos para tus libros.
                    </v-alert>
                    <v-alert v-else-if="resultado?.motivo" type="info" variant="tonal" rounded="lg" class="mt-4">{{ resultado.motivo }}</v-alert>

                    <h3 class="text-subtitle-2 mt-6 mb-3">Los libros de esta partida</h3>
                    <div class="final__libros">
                        <router-link v-for="l in librosPartida.slice(0, 5)" :key="l.id" :to="`/libros/${l.id}`" class="final__libro" @click="terminado = false">
                            <LibroPortada :libro="l" />
                        </router-link>
                    </div>

                    <div class="d-flex flex-wrap ga-2 mt-6">
                        <v-btn color="primary" rounded="pill" prepend-icon="mdi-refresh" @click="nuevaPartida">Otra partida</v-btn>
                        <v-btn to="/mente/lectura" variant="tonal" rounded="pill" prepend-icon="mdi-cellphone-off">Ahora, 20 minutos de lectura</v-btn>
                    </div>
                </v-card>
            </v-dialog>
        </div>
    </section>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import http from '@/api/http';
import { completarActividad, iniciarActividad } from '@/utils/mente';
import LibroPortada from '@/components/publico/LibroPortada.vue';

const NIVELES = {
    facil: { nombre: 'Fácil', pares: 6 },
    medio: { nombre: 'Medio', pares: 8 },
    dificil: { nombre: 'Difícil', pares: 10 },
};

const catalogo = ref([]);
const cargando = ref(true);
const modo = ref('autor');
const nivel = ref('facil');
const cartas = ref([]);
const librosPartida = ref([]);
const seleccion = ref([]);
const bloqueado = ref(false);
const movimientos = ref(0);
const segundos = ref(0);
const terminado = ref(false);
const resultado = ref(null);
let cronometro = null;
let empezado = false;

const pares = computed(() => NIVELES[nivel.value].pares);
const encontradas = computed(() => cartas.value.filter((c) => c.hecha).length / 2);
const columnas = computed(() => (pares.value === 10 ? 5 : 4));
const reloj = computed(() => `${Math.floor(segundos.value / 60)}:${String(segundos.value % 60).padStart(2, '0')}`);

// 3 estrellas si casi no hubo errores
const estrellas = computed(() => (movimientos.value <= pares.value * 1.5 ? 3 : movimientos.value <= pares.value * 2.2 ? 2 : 1));

function iniciales(nombre) {
    return nombre.split(' ').filter((p) => p.length > 2).map((p) => p[0]).slice(0, 2).join('');
}

function barajar(lista) {
    const r = [...lista];
    for (let i = r.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [r[i], r[j]] = [r[j], r[i]];
    }
    return r;
}

function nuevaPartida() {
    clearInterval(cronometro);
    empezado = false;
    segundos.value = 0;
    movimientos.value = 0;
    seleccion.value = [];
    bloqueado.value = false;
    terminado.value = false;
    resultado.value = null;

    // En «Autor y obra» cada autor una sola vez, para que no haya parejas ambiguas
    const vistos = new Set();
    const candidatos = barajar(catalogo.value).filter((l) => {
        if (modo.value !== 'autor') return true;
        if (!l.autor || vistos.has(l.autor.id)) return false;
        vistos.add(l.autor.id);
        return true;
    });
    librosPartida.value = candidatos.slice(0, pares.value);

    cartas.value = barajar(
        librosPartida.value.flatMap((libro) => [
            { uid: `${libro.id}-a`, par: libro.id, tipo: 'libro', libro, etiqueta: libro.titulo },
            modo.value === 'autor'
                ? { uid: `${libro.id}-b`, par: libro.id, tipo: 'autor', libro, etiqueta: libro.autor.nombre }
                : { uid: `${libro.id}-b`, par: libro.id, tipo: 'libro', libro, etiqueta: libro.titulo },
        ]).map((c) => ({ ...c, visible: false, hecha: false, fallo: false })),
    );
}

function voltear(carta) {
    if (bloqueado.value || carta.visible || carta.hecha) return;

    if (!empezado) {
        empezado = true;
        iniciarActividad('memorama');
        cronometro = setInterval(() => segundos.value++, 1000);
    }

    carta.visible = true;
    seleccion.value.push(carta);
    if (seleccion.value.length < 2) return;

    movimientos.value++;
    const [a, b] = seleccion.value;
    seleccion.value = [];

    if (a.par === b.par) {
        a.hecha = b.hecha = true;
        if (encontradas.value === pares.value) terminar();
    } else {
        bloqueado.value = true;
        a.fallo = b.fallo = true;
        setTimeout(() => {
            a.visible = b.visible = false;
            a.fallo = b.fallo = false;
            bloqueado.value = false;
        }, 950);
    }
}

async function terminar() {
    clearInterval(cronometro);
    setTimeout(() => (terminado.value = true), 600);
    resultado.value = await completarActividad('memorama');
}

onMounted(async () => {
    try {
        const { data } = await http.get('/publico/libros', { params: { per_page: 48 } });
        catalogo.value = data.data;
        nuevaPartida();
    } finally {
        cargando.value = false;
    }
});

onBeforeUnmount(() => clearInterval(cronometro));
</script>

<style scoped>
.memo {
    padding: 104px 0 40px;
    background: radial-gradient(800px 400px at 50% 0%, rgba(47, 127, 193, 0.1), transparent 70%);
}

.migas a {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.9rem;
    color: rgba(var(--v-theme-on-background), 0.65);
}

.memo__cabecera {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 20px;
    margin-top: 16px;
}

.memo__titulo {
    margin-top: 6px;
    font-size: clamp(2rem, 4.5vw, 3rem);
    font-weight: 600;
    line-height: 1.1;
}

.opciones {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.marcador {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 22px;
    margin: 24px 0;
    padding: 12px 18px;
    border-radius: 16px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}

.marcador span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.tablero {
    display: grid;
    grid-template-columns: repeat(var(--columnas), 1fr);
    gap: clamp(8px, 1.6vw, 16px);
    max-width: calc(var(--columnas) * 112px);
    margin: 0 auto;
    perspective: 1200px;
}

@media (max-width: 599px) {
    .tablero {
        grid-template-columns: repeat(4, 1fr);
    }
}

.carta {
    aspect-ratio: 2 / 3;
    padding: 0;
    border: 0;
    background: none;
    cursor: pointer;
    animation: repartir 0.45s ease both;
    animation-delay: calc(var(--i) * 25ms);
}

@keyframes repartir {
    from { opacity: 0; transform: translateY(-20px) rotate(-6deg); }
}

.carta:disabled {
    cursor: default;
}

.carta__interior {
    position: relative;
    display: block;
    width: 100%;
    height: 100%;
    transform-style: preserve-3d;
    transition: transform 0.5s cubic-bezier(0.3, 1.3, 0.5, 1);
}

.carta.girada .carta__interior {
    transform: rotateY(180deg);
}

.carta__dorso,
.carta__cara {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    border-radius: 12px;
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
    overflow: hidden;
}

.carta__dorso {
    color: rgba(255, 255, 255, 0.85);
    background:
        repeating-linear-gradient(45deg, rgba(255, 255, 255, 0.06) 0 8px, transparent 8px 16px),
        linear-gradient(150deg, #2c5e4f, #163a30);
    box-shadow: 0 10px 20px -12px rgba(0, 0, 0, 0.5), inset 0 0 0 3px rgba(232, 194, 122, 0.4);
    transition: transform 0.2s ease;
}

.carta:not(:disabled):hover .carta__dorso {
    transform: translateY(-3px);
}

.carta__cara {
    transform: rotateY(180deg);
    background: rgb(var(--v-theme-surface));
    box-shadow: 0 10px 20px -12px rgba(0, 0, 0, 0.4);
}

.carta__libro {
    width: 100%;
    height: 100%;
}

.carta__libro :deep(.portada) {
    height: 100%;
    aspect-ratio: auto;
    border-radius: 12px;
}

.carta__autor {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 10px;
    text-align: center;
    background: linear-gradient(170deg, #FFF8EC, #F6E7CF);
    width: 100%;
    height: 100%;
    justify-content: center;
    color: #3b2a14;
}

.carta__avatar {
    display: grid;
    place-items: center;
    width: clamp(36px, 7vw, 56px);
    height: clamp(36px, 7vw, 56px);
    border-radius: 50%;
    background: #A8743A;
    color: #fff;
    font-size: clamp(0.9rem, 2vw, 1.3rem);
    font-weight: 600;
}

.carta__nombre {
    font-size: clamp(0.68rem, 1.5vw, 0.95rem);
    font-weight: 600;
    line-height: 1.2;
}

.carta.hecha .carta__cara {
    box-shadow: 0 0 0 3px rgb(var(--v-theme-success)), 0 12px 24px -12px rgba(var(--v-theme-success), 0.8);
    animation: acierto 0.5s ease;
}

@keyframes acierto {
    50% { transform: rotateY(180deg) scale(1.08); }
}

.carta.fallo .carta__cara {
    box-shadow: 0 0 0 3px rgb(var(--v-theme-error));
}

.final {
    padding: 28px;
}

.final__estrellas {
    display: flex;
    justify-content: center;
    gap: 4px;
    margin-bottom: 8px;
}

.final a {
    color: rgb(var(--v-theme-primary));
    font-weight: 600;
}

.final__libros {
    display: flex;
    gap: 10px;
}

.final__libro {
    width: 64px;
}

@media (prefers-reduced-motion: reduce) {
    .carta {
        animation: none;
    }

    .carta__interior {
        transition: none;
    }
}
</style>
