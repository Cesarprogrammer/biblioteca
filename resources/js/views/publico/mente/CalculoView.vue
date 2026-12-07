<template>
    <MarcoJuego
        v-model:nivel="nivel"
        :niveles="NIVELES"
        eyebrow="Razonamiento matemático"
        titulo="Cálculo y series"
        tono="#1E5B4F"
        :aviso="aviso"
        @cambio-nivel="reiniciar"
    >
        <template #descripcion>
            Diez preguntas de cálculo mental y series numéricas. Sin calculadora: busca el patrón, piensa y elige.
            Después de cada respuesta verás cómo se resuelve.
        </template>

        <div v-if="!pregunta" class="panel text-center">
            <v-icon icon="mdi-calculator-variant-outline" size="56" color="#1E5B4F" />
            <h2 class="font-display text-h5 mt-3">10 preguntas · nivel {{ NIVELES[nivel].nombre }}</h2>
            <p class="text-medium-emphasis mt-2">{{ DESCRIPCIONES[nivel] }}</p>
            <v-btn color="primary" size="large" rounded="pill" class="mt-6" prepend-icon="mdi-play" @click="empezar">Empezar</v-btn>
        </div>

        <div v-else class="panel text-center">
            <div class="estado">
                <span>Pregunta {{ indice + 1 }} / {{ preguntas.length }}</span>
                <span><v-icon icon="mdi-check-circle-outline" size="18" /> {{ aciertos }}</span>
                <span v-if="limite"><v-icon icon="mdi-timer-outline" size="18" /> {{ restante }} s</span>
            </div>
            <div v-if="limite" class="barra-tiempo" :style="{ '--avance': `${(restante / limite) * 100}%` }" />

            <p class="tipo">{{ pregunta.tipo === 'serie' ? '¿Qué número sigue?' : 'Calcula' }}</p>
            <p class="enunciado">{{ pregunta.enunciado }}</p>

            <div class="opciones-resp">
                <button
                    v-for="o in pregunta.opciones"
                    :key="o"
                    type="button"
                    class="opcion"
                    :class="claseOpcion(o)"
                    :disabled="respondida"
                    @click="responder(o)"
                >
                    {{ o }}
                </button>
            </div>

            <div v-if="respondida" class="explicacion" :class="acerto ? 'explicacion--bien' : 'explicacion--mal'">
                <strong>{{ acerto ? '¡Correcto!' : elegida === null ? '¡Se acabó el tiempo!' : `Era ${pregunta.respuesta}.` }}</strong>
                {{ pregunta.explicacion }}.
                <div class="mt-3">
                    <v-btn color="primary" rounded="pill" append-icon="mdi-arrow-right" @click="siguiente">
                        {{ indice < preguntas.length - 1 ? 'Siguiente' : 'Ver resultado' }}
                    </v-btn>
                </div>
            </div>
        </div>

        <FinalJuego
            v-model="terminado"
            :titulo="aciertos === preguntas.length ? '¡Mente matemática!' : estrellas >= 2 ? '¡Muy bien!' : 'Sigue practicando'"
            :resumen="`${aciertos} de ${preguntas.length} respuestas correctas en ${formatoReloj(segundos)}.`"
            :estrellas="estrellas"
            :resultado="resultado"
            tono="#1E5B4F"
            ruta="/mente/calculo"
            @otra="empezar"
        />
    </MarcoJuego>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { NIVELES_BASE } from '@/utils/temas';
import { generarPartida } from '@/utils/calculo';
import { formatoReloj, iniciarActividad, premiarSi } from '@/utils/mente';
import MarcoJuego from '@/components/publico/mente/MarcoJuego.vue';
import FinalJuego from '@/components/publico/mente/FinalJuego.vue';

// limite: segundos por pregunta (0 = sin límite)
const NIVELES = {
    facil: { ...NIVELES_BASE.facil, limite: 0 },
    medio: { ...NIVELES_BASE.medio, limite: 0 },
    dificil: { ...NIVELES_BASE.dificil, limite: 0 },
    profesional: { ...NIVELES_BASE.profesional, limite: 30 },
    genio: { ...NIVELES_BASE.genio, limite: 25 },
};

const DESCRIPCIONES = {
    facil: 'Sumas y restas hasta 20 y series sencillas.',
    medio: 'Sumas y restas hasta 100, tablas de multiplicar y series que suben o bajan.',
    dificil: 'Multiplicaciones, divisiones, jerarquía de operaciones y series que se multiplican o alternan.',
    profesional: 'Porcentajes, operaciones combinadas y series de cuadrados, de Fibonacci y de saltos crecientes. 30 segundos por pregunta.',
    genio: 'Paréntesis, porcentajes difíciles, ecuaciones y series intercaladas. 25 segundos por pregunta.',
};

const nivel = ref('facil');
const preguntas = ref([]);
const indice = ref(0);
const aciertos = ref(0);
const elegida = ref(null);
const respondida = ref(false);
const restante = ref(0);
const segundos = ref(0);
const terminado = ref(false);
const resultado = ref(null);
let reloj = null;
let cuenta = null;

const pregunta = computed(() => preguntas.value[indice.value]);
const limite = computed(() => NIVELES[nivel.value].limite);
const acerto = computed(() => elegida.value === pregunta.value?.respuesta);
const aviso = computed(() => (limite.value ? `Nivel ${NIVELES[nivel.value].nombre}: tienes ${limite.value} segundos para cada pregunta.` : ''));
const estrellas = computed(() => {
    const r = aciertos.value / (preguntas.value.length || 1);
    return r >= 0.9 ? 3 : r >= 0.7 ? 2 : r >= 0.5 ? 1 : 0;
});

function parar() {
    clearInterval(reloj);
    clearInterval(cuenta);
}

function reiniciar() {
    parar();
    preguntas.value = [];
    terminado.value = false;
}

function empezar() {
    parar();
    preguntas.value = generarPartida(nivel.value);
    indice.value = 0;
    aciertos.value = 0;
    segundos.value = 0;
    terminado.value = false;
    resultado.value = null;
    reloj = setInterval(() => segundos.value++, 1000);
    iniciarActividad('matematico');
    prepararPregunta();
}

function prepararPregunta() {
    elegida.value = null;
    respondida.value = false;
    clearInterval(cuenta);
    if (!limite.value) return;
    restante.value = limite.value;
    cuenta = setInterval(() => {
        if (--restante.value <= 0) responder(null);
    }, 1000);
}

function claseOpcion(o) {
    if (!respondida.value) return '';
    if (o === pregunta.value.respuesta) return 'opcion--bien';
    return o === elegida.value ? 'opcion--mal' : 'opcion--apagada';
}

function responder(o) {
    if (respondida.value) return;
    clearInterval(cuenta);
    elegida.value = o;
    respondida.value = true;
    if (o === pregunta.value.respuesta) aciertos.value++;
}

async function siguiente() {
    if (indice.value < preguntas.value.length - 1) {
        indice.value++;
        prepararPregunta();
        return;
    }
    parar();
    terminado.value = true;
    resultado.value = await premiarSi(aciertos.value * 2 >= preguntas.value.length, 'matematico');
}

onBeforeUnmount(parar);
</script>

<style scoped>
.panel {
    max-width: 680px;
    margin: 0 auto;
    padding: clamp(20px, 4vw, 36px);
    border-radius: 26px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    box-shadow: 0 30px 60px -44px rgba(0, 0, 0, 0.45);
}

.estado {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 8px 22px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: rgba(var(--v-theme-on-surface), 0.7);
}

.estado span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.barra-tiempo {
    height: 6px;
    margin-top: 12px;
    border-radius: 999px;
    background: linear-gradient(90deg, #1E5B4F var(--avance), rgba(var(--v-theme-on-surface), 0.08) var(--avance));
}

.tipo {
    margin-top: 24px;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: #1E5B4F;
}

.enunciado {
    margin: 8px 0 26px;
    font-size: clamp(1.6rem, 5vw, 2.6rem);
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    word-spacing: 0.1em;
}

.opciones-resp {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}

.opcion {
    padding: 16px;
    border-radius: 16px;
    border: 2px solid rgba(var(--v-theme-on-surface), 0.12);
    background: rgb(var(--v-theme-surface));
    font-size: 1.5rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    cursor: pointer;
    transition: transform 0.15s ease, border-color 0.15s ease;
}

.opcion:not(:disabled):hover {
    transform: translateY(-2px);
    border-color: #1E5B4F;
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

.explicacion {
    margin-top: 22px;
    padding: 16px;
    border-radius: 16px;
    line-height: 1.6;
}

.explicacion--bien {
    background: rgba(var(--v-theme-success), 0.1);
}

.explicacion--mal {
    background: rgba(var(--v-theme-error), 0.08);
}
</style>
