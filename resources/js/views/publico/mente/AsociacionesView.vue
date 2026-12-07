<template>
    <MarcoJuego
        v-model:nivel="nivel"
        :niveles="NIVELES"
        eyebrow="Memoria asociativa"
        titulo="Parejas asociadas"
        tono="#C2410C"
        :aviso="nivel === 'genio' ? 'Nivel Genio: a veces verás la palabra y tendrás que recordar su imagen.' : ''"
        @cambio-nivel="reiniciar"
    >
        <template #descripcion>
            Memoriza qué palabra acompaña a cada imagen. Las parejas no tienen relación entre sí: para recordarlas,
            inventa una pequeña historia que las una («el elefante toca la guitarra»).
        </template>

        <!-- Inicio -->
        <div v-if="fase === 'inicio'" class="panel text-center">
            <v-icon icon="mdi-link-variant" size="56" color="#C2410C" />
            <h2 class="font-display text-h5 mt-3">{{ config.pares }} parejas · {{ config.segundos }} segundos para memorizar</h2>
            <p class="text-medium-emphasis mt-2">Después te preguntaremos por cada una, en otro orden.</p>
            <v-btn color="primary" size="large" rounded="pill" class="mt-6" prepend-icon="mdi-play" @click="estudiar">Empezar</v-btn>
        </div>

        <!-- Estudio -->
        <div v-else-if="fase === 'estudio'" class="panel">
            <div class="barra-tiempo" :style="{ '--avance': `${(restante / config.segundos) * 100}%` }" />
            <p class="text-center font-weight-bold mb-4">Memoriza · {{ restante }} s</p>
            <div class="parejas">
                <div v-for="p in parejas" :key="p.emoji" class="pareja">
                    <span class="pareja__emoji">{{ p.emoji }}</span>
                    <v-icon icon="mdi-link-variant" size="18" class="pareja__enlace" />
                    <span class="pareja__palabra">{{ p.palabra }}</span>
                </div>
            </div>
            <div class="text-center mt-6">
                <v-btn variant="tonal" rounded="pill" prepend-icon="mdi-check" @click="probar">Ya las memoricé</v-btn>
            </div>
        </div>

        <!-- Prueba -->
        <div v-else-if="fase === 'prueba' && pregunta" class="panel text-center">
            <p class="text-medium-emphasis">Pregunta {{ indice + 1 }} de {{ preguntas.length }} · {{ aciertos }} aciertos</p>
            <div class="estimulo" :class="{ 'estimulo--palabra': pregunta.inversa }">
                {{ pregunta.inversa ? pregunta.pareja.palabra : pregunta.pareja.emoji }}
            </div>
            <p class="mb-4">¿Qué {{ pregunta.inversa ? 'imagen' : 'palabra' }} iba con {{ pregunta.inversa ? 'esta palabra' : 'esta imagen' }}?</p>
            <div class="opciones-resp" :class="{ 'opciones-resp--emoji': pregunta.inversa }">
                <button
                    v-for="o in pregunta.opciones"
                    :key="o"
                    type="button"
                    class="opcion"
                    :class="claseOpcion(o)"
                    :disabled="!!elegida"
                    @click="responder(o)"
                >
                    {{ o }}
                </button>
            </div>
        </div>

        <FinalJuego
            v-model="terminado"
            :titulo="aciertos === preguntas.length ? '¡Memoria perfecta!' : estrellas >= 2 ? '¡Muy bien!' : 'Sigue entrenando'"
            :resumen="`${aciertos} de ${preguntas.length} parejas recordadas.`"
            :estrellas="estrellas"
            :resultado="resultado"
            tono="#C2410C"
            ruta="/mente/asociaciones"
            @otra="reiniciar"
        >
            <div v-if="falladas.length" class="text-left mt-5">
                <h3 class="text-subtitle-2 mb-2">Las que se te escaparon</h3>
                <div class="d-flex flex-wrap ga-2">
                    <v-chip v-for="p in falladas" :key="p.emoji" size="small" variant="tonal">{{ p.emoji }}&nbsp;—&nbsp;{{ p.palabra }}</v-chip>
                </div>
            </div>
        </FinalJuego>
    </MarcoJuego>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { NIVELES_BASE, TEMAS_GENERALES } from '@/utils/temas';
import { barajar, iniciarActividad, premiarSi } from '@/utils/mente';
import MarcoJuego from '@/components/publico/mente/MarcoJuego.vue';
import FinalJuego from '@/components/publico/mente/FinalJuego.vue';

// pares: parejas a memorizar · segundos: tiempo de estudio · opciones: respuestas posibles · inversas: preguntar también al revés
const NIVELES = {
    facil: { ...NIVELES_BASE.facil, pares: 4, segundos: 20, opciones: 3 },
    medio: { ...NIVELES_BASE.medio, pares: 6, segundos: 30, opciones: 4 },
    dificil: { ...NIVELES_BASE.dificil, pares: 8, segundos: 40, opciones: 4 },
    profesional: { ...NIVELES_BASE.profesional, pares: 10, segundos: 45, opciones: 5 },
    genio: { ...NIVELES_BASE.genio, pares: 12, segundos: 50, opciones: 6, inversas: true },
};

// Todas las imágenes y palabras disponibles, sin repetir
const ENTRADAS = [...new Map(Object.values(TEMAS_GENERALES).flatMap((t) => t.entradas).map((e) => [e[2], e])).values()];

const nivel = ref('facil');
const fase = ref('inicio');
const parejas = ref([]);
const preguntas = ref([]);
const indice = ref(0);
const aciertos = ref(0);
const falladas = ref([]);
const elegida = ref(null);
const restante = ref(0);
const terminado = ref(false);
const resultado = ref(null);
let temporizador = null;

const config = computed(() => NIVELES[nivel.value]);
const pregunta = computed(() => preguntas.value[indice.value]);
const estrellas = computed(() => {
    const r = aciertos.value / (preguntas.value.length || 1);
    return r >= 0.9 ? 3 : r >= 0.7 ? 2 : r >= 0.5 ? 1 : 0;
});

function reiniciar() {
    clearInterval(temporizador);
    fase.value = 'inicio';
    terminado.value = false;
    resultado.value = null;
}

/** Parejas arbitrarias: la imagen de una entrada con la palabra de otra distinta */
function crearParejas(n) {
    const mezcla = barajar(ENTRADAS);
    const imagenes = mezcla.slice(0, n);
    const usadas = new Set(imagenes.map((e) => e[0]));
    const palabras = mezcla.slice(n).filter((e) => !usadas.has(e[0]) && (usadas.add(e[0]), true)).slice(0, n);
    return imagenes.map((e, i) => ({ emoji: e[2], palabra: palabras[i][0] }));
}

function estudiar() {
    parejas.value = crearParejas(config.value.pares);
    restante.value = config.value.segundos;
    fase.value = 'estudio';
    iniciarActividad('asociativa');
    temporizador = setInterval(() => {
        if (--restante.value <= 0) probar();
    }, 1000);
}

function probar() {
    clearInterval(temporizador);
    const { opciones, inversas } = config.value;
    preguntas.value = barajar(parejas.value).map((pareja, i) => {
        const inversa = inversas && i % 2 === 1;
        const campo = inversa ? 'emoji' : 'palabra';
        // Las opciones falsas salen de las demás parejas estudiadas: hay que recordar la asociación, no solo reconocer
        const falsas = barajar(parejas.value.filter((p) => p !== pareja)).slice(0, opciones - 1).map((p) => p[campo]);
        return { pareja, inversa, correcta: pareja[campo], opciones: barajar([pareja[campo], ...falsas]) };
    });
    indice.value = 0;
    aciertos.value = 0;
    falladas.value = [];
    elegida.value = null;
    fase.value = 'prueba';
}

function claseOpcion(o) {
    if (!elegida.value) return '';
    if (o === pregunta.value.correcta) return 'opcion--bien';
    return o === elegida.value ? 'opcion--mal' : 'opcion--apagada';
}

function responder(o) {
    elegida.value = o;
    if (o === pregunta.value.correcta) aciertos.value++;
    else falladas.value.push(pregunta.value.pareja);

    setTimeout(async () => {
        elegida.value = null;
        if (indice.value < preguntas.value.length - 1) {
            indice.value++;
            return;
        }
        fase.value = 'inicio';
        terminado.value = true;
        resultado.value = await premiarSi(aciertos.value * 2 >= preguntas.value.length, 'asociativa');
    }, o === pregunta.value.correcta ? 600 : 1300);
}

onBeforeUnmount(() => clearInterval(temporizador));
</script>

<style scoped>
.panel {
    max-width: 760px;
    margin: 0 auto;
    padding: clamp(20px, 4vw, 36px);
    border-radius: 26px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    box-shadow: 0 30px 60px -44px rgba(0, 0, 0, 0.45);
}

.barra-tiempo {
    height: 8px;
    margin-bottom: 14px;
    border-radius: 999px;
    background: linear-gradient(90deg, #C2410C var(--avance), rgba(var(--v-theme-on-surface), 0.08) var(--avance));
    transition: background 1s linear;
}

.parejas {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 10px;
}

.pareja {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    border-radius: 16px;
    background: rgba(194, 65, 12, 0.07);
}

.pareja__emoji {
    font-size: 2rem;
    line-height: 1;
}

.pareja__enlace {
    opacity: 0.4;
}

.pareja__palabra {
    font-weight: 700;
    letter-spacing: 0.04em;
}

.estimulo {
    margin: 18px 0 10px;
    font-size: clamp(4rem, 12vw, 6rem);
    line-height: 1.1;
}

.estimulo--palabra {
    font-size: clamp(2rem, 6vw, 3rem);
    font-weight: 800;
    letter-spacing: 0.06em;
}

.opciones-resp {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 10px;
}

.opciones-resp--emoji .opcion {
    font-size: 2.2rem;
}

.opcion {
    padding: 14px 12px;
    border-radius: 16px;
    border: 2px solid rgba(var(--v-theme-on-surface), 0.12);
    background: rgb(var(--v-theme-surface));
    font-weight: 700;
    letter-spacing: 0.04em;
    cursor: pointer;
    transition: transform 0.15s ease, border-color 0.15s ease, background 0.2s ease;
}

.opcion:not(:disabled):hover {
    transform: translateY(-2px);
    border-color: #C2410C;
}

.opcion--bien {
    border-color: rgb(var(--v-theme-success));
    background: rgba(var(--v-theme-success), 0.14);
}

.opcion--mal {
    border-color: rgb(var(--v-theme-error));
    background: rgba(var(--v-theme-error), 0.1);
}

.opcion--apagada {
    opacity: 0.45;
}
</style>
