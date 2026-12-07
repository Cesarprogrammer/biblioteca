<template>
    <MarcoJuego
        v-model:nivel="nivel"
        :niveles="NIVELES"
        eyebrow="Memoria visual"
        titulo="Recuerda el patrón"
        tono="#5FB3A1"
        :aviso="nivel === 'genio' ? 'Nivel Genio: las casillas se iluminan de una en una y debes tocarlas en el mismo orden.' : ''"
        @cambio-nivel="reiniciar"
    >
        <template #descripcion>
            Algunas casillas se iluminarán un instante. Cuando se apaguen, tócalas todas. Cada ronda superada añade una casilla más.
            Tienes {{ config.vidas }} vidas.
        </template>

        <div class="panel text-center">
            <div class="estado">
                <span>Ronda {{ Math.min(superadas + 1, config.rondas) }} / {{ config.rondas }}</span>
                <span><v-icon icon="mdi-grid" size="18" /> {{ cantidad }} casillas</span>
                <span class="vidas" :aria-label="`${vidas} vidas`">
                    <v-icon v-for="n in config.vidas" :key="n" :icon="n <= vidas ? 'mdi-heart' : 'mdi-heart-outline'" size="20" color="#E11D48" />
                </span>
            </div>

            <p class="mensaje" aria-live="polite">{{ mensaje }}</p>

            <div class="rejilla" :style="{ '--lado': config.lado }" :class="{ 'rejilla--activa': fase === 'responder' }">
                <button
                    v-for="i in config.lado * config.lado"
                    :key="i"
                    type="button"
                    class="celda"
                    :class="claseCelda(i - 1)"
                    :disabled="fase !== 'responder' || tocadas.includes(i - 1)"
                    :aria-label="`Casilla ${i}`"
                    @click="tocar(i - 1)"
                >
                    <span v-if="config.secuencia && fase === 'error' && patron.includes(i - 1)" class="celda__orden">{{ patron.indexOf(i - 1) + 1 }}</span>
                </button>
            </div>

            <v-btn v-if="fase === 'inicio'" color="primary" size="large" rounded="pill" class="mt-6" prepend-icon="mdi-play" @click="empezar">Empezar</v-btn>
        </div>

        <FinalJuego
            v-model="terminado"
            :titulo="superadas >= config.rondas ? '¡Memoria fotográfica!' : estrellas >= 2 ? '¡Muy bien!' : 'Sigue entrenando'"
            :resumen="`Superaste ${superadas} de ${config.rondas} rondas y llegaste a recordar ${maximo} casillas.`"
            :estrellas="estrellas"
            :resultado="resultado"
            tono="#5FB3A1"
            ruta="/mente/patrones"
            @otra="empezar"
        />
    </MarcoJuego>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { NIVELES_BASE } from '@/utils/temas';
import { barajar, iniciarActividad, premiarSi } from '@/utils/mente';
import MarcoJuego from '@/components/publico/mente/MarcoJuego.vue';
import FinalJuego from '@/components/publico/mente/FinalJuego.vue';

// lado: rejilla lado×lado · inicial: casillas de la primera ronda · tope: máximo de casillas
// mostrar: ms que se ve el patrón (en secuencia, ms por casilla) · secuencia: hay que respetar el orden
const NIVELES = {
    facil: { ...NIVELES_BASE.facil, lado: 4, inicial: 3, tope: 8, rondas: 6, vidas: 3, mostrar: 1800 },
    medio: { ...NIVELES_BASE.medio, lado: 4, inicial: 4, tope: 9, rondas: 7, vidas: 3, mostrar: 1600 },
    dificil: { ...NIVELES_BASE.dificil, lado: 5, inicial: 5, tope: 13, rondas: 8, vidas: 3, mostrar: 1500 },
    profesional: { ...NIVELES_BASE.profesional, lado: 6, inicial: 6, tope: 18, rondas: 8, vidas: 3, mostrar: 1300 },
    genio: { ...NIVELES_BASE.genio, lado: 5, inicial: 3, tope: 12, rondas: 8, vidas: 3, mostrar: 650, secuencia: true },
};

const nivel = ref('facil');
const fase = ref('inicio'); // inicio · mostrar · responder · error · acierto
const patron = ref([]);
const encendida = ref(new Set());
const tocadas = ref([]);
const superadas = ref(0);
const vidas = ref(3);
const maximo = ref(0);
const mensaje = ref('Pulsa «Empezar» cuando estés listo.');
const terminado = ref(false);
const resultado = ref(null);
const temporizadores = [];

const config = computed(() => NIVELES[nivel.value]);
const cantidad = computed(() => Math.min(config.value.inicial + superadas.value, config.value.tope));
const estrellas = computed(() => {
    const r = superadas.value / config.value.rondas;
    return r >= 1 ? 3 : r >= 0.75 ? 2 : r >= 0.5 ? 1 : 0;
});

function despues(ms, fn) {
    temporizadores.push(setTimeout(fn, ms));
}

function limpiar() {
    temporizadores.splice(0).forEach(clearTimeout);
}

function claseCelda(i) {
    const enPatron = patron.value.includes(i);
    return {
        'celda--encendida': encendida.value.has(i),
        'celda--tocada': tocadas.value.includes(i) && enPatron,
        'celda--fallo': fase.value === 'error' && tocadas.value.includes(i) && !enPatron,
        'celda--faltaba': fase.value === 'error' && enPatron && !tocadas.value.includes(i),
    };
}

function reiniciar() {
    limpiar();
    fase.value = 'inicio';
    patron.value = [];
    encendida.value = new Set();
    tocadas.value = [];
    superadas.value = 0;
    vidas.value = config.value.vidas;
    mensaje.value = 'Pulsa «Empezar» cuando estés listo.';
    terminado.value = false;
}

function empezar() {
    reiniciar();
    resultado.value = null;
    maximo.value = 0;
    iniciarActividad('visual');
    ronda();
}

function ronda() {
    const { lado, secuencia, mostrar } = config.value;
    patron.value = barajar(Array.from({ length: lado * lado }, (_, i) => i)).slice(0, cantidad.value);
    tocadas.value = [];
    fase.value = 'mostrar';
    mensaje.value = secuencia ? 'Observa el orden…' : 'Memoriza…';

    if (secuencia) {
        patron.value.forEach((celda, k) => {
            despues(500 + k * mostrar, () => (encendida.value = new Set([celda])));
            despues(500 + k * mostrar + mostrar * 0.75, () => (encendida.value = new Set()));
        });
        despues(500 + patron.value.length * mostrar, responder);
    } else {
        despues(400, () => (encendida.value = new Set(patron.value)));
        // Más casillas, algo más de tiempo para verlas
        despues(400 + mostrar + patron.value.length * 120, () => {
            encendida.value = new Set();
            responder();
        });
    }
}

function responder() {
    fase.value = 'responder';
    mensaje.value = config.value.secuencia ? 'Tócalas en el mismo orden.' : `Toca las ${patron.value.length} casillas.`;
}

function tocar(i) {
    const esperado = config.value.secuencia ? patron.value[tocadas.value.length] === i : patron.value.includes(i);
    tocadas.value.push(i);

    if (!esperado) {
        vidas.value--;
        fase.value = 'error';
        mensaje.value = vidas.value ? 'Uy… así era el patrón. Otra vez con el mismo número de casillas.' : 'Sin vidas. ¡Buen intento!';
        despues(2000, () => (vidas.value ? ronda() : terminar()));
        return;
    }

    if (tocadas.value.length === patron.value.length) {
        fase.value = 'acierto';
        maximo.value = Math.max(maximo.value, patron.value.length);
        superadas.value++;
        mensaje.value = '¡Perfecto!';
        despues(900, () => (superadas.value >= config.value.rondas ? terminar() : ronda()));
    }
}

async function terminar() {
    fase.value = 'inicio';
    mensaje.value = 'Pulsa «Empezar» para jugar otra vez.';
    terminado.value = true;
    resultado.value = await premiarSi(superadas.value * 2 >= config.value.rondas, 'visual', 'Supera al menos la mitad de las rondas para sumar puntos. ¡Inténtalo otra vez!');
}

onBeforeUnmount(limpiar);
</script>

<style scoped>
.panel {
    max-width: 560px;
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
    align-items: center;
    gap: 8px 22px;
    font-weight: 600;
    color: rgba(var(--v-theme-on-surface), 0.7);
}

.estado span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.mensaje {
    min-height: 28px;
    margin: 14px 0;
    font-weight: 700;
}

.rejilla {
    display: grid;
    grid-template-columns: repeat(var(--lado), 1fr);
    gap: clamp(6px, 1.5vw, 10px);
    max-width: 440px;
    margin: 0 auto;
}

.celda {
    position: relative;
    aspect-ratio: 1;
    border: 0;
    border-radius: 14px;
    background: rgba(var(--v-theme-on-surface), 0.07);
    transition: background-color 0.2s ease, transform 0.15s ease, box-shadow 0.2s ease;
}

.rejilla--activa .celda:not(:disabled) {
    cursor: pointer;
}

.rejilla--activa .celda:not(:disabled):hover {
    transform: scale(1.04);
    background: rgba(95, 179, 161, 0.2);
}

.celda--encendida {
    background: #5FB3A1;
    box-shadow: 0 0 22px rgba(95, 179, 161, 0.8);
    transform: scale(1.04);
}

.celda--tocada {
    background: #2E7D6B;
}

.celda--fallo {
    background: rgb(var(--v-theme-error));
}

.celda--faltaba {
    background: transparent;
    box-shadow: inset 0 0 0 3px #5FB3A1;
}

.celda__orden {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    font-weight: 800;
    color: rgba(var(--v-theme-on-surface), 0.7);
}

.celda--tocada .celda__orden {
    color: #fff;
}

@media (prefers-reduced-motion: reduce) {
    .celda {
        transition: none;
    }
}
</style>
