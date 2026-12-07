<template>
    <MarcoJuego
        v-model:nivel="nivel"
        :niveles="NIVELES"
        eyebrow="Atención selectiva"
        titulo="Color y palabra"
        tono="#2F7FC1"
        :aviso="aviso"
        @cambio-nivel="reiniciar"
    >
        <template #descripcion>
            Verás el nombre de un color escrito con tinta de otro color. Responde el <strong>color de la tinta</strong>, no lo que dice
            la palabra. Tu cerebro querrá leer: ignóralo. Ese esfuerzo es justo lo que se entrena.
        </template>

        <div v-if="fase === 'inicio'" class="panel text-center">
            <p class="text-medium-emphasis mb-2">Ejemplo: aquí la respuesta correcta es <strong>AZUL</strong></p>
            <p class="estimulo" :style="{ color: COLORES[1].hex }">ROJO</p>
            <p class="mt-2">{{ config.rondas }} rondas · {{ config.colores }} colores<template v-if="config.limite"> · {{ config.limite / 1000 }} s por palabra</template></p>
            <v-btn color="primary" size="large" rounded="pill" class="mt-6" prepend-icon="mdi-play" @click="empezar">Empezar</v-btn>
        </div>

        <div v-else-if="fase === 'juego' && estimulo" class="panel text-center">
            <div class="estado">
                <span>Ronda {{ ronda + 1 }} / {{ config.rondas }}</span>
                <span><v-icon icon="mdi-check-circle-outline" size="18" /> {{ aciertos }}</span>
                <span><v-icon icon="mdi-close-circle-outline" size="18" /> {{ errores }}</span>
            </div>

            <p v-if="config.reglaCambiante" class="regla" :class="`regla--${estimulo.regla}`">
                <v-icon :icon="estimulo.regla === 'tinta' ? 'mdi-palette' : 'mdi-format-text'" />
                {{ estimulo.regla === 'tinta' ? 'Color de la TINTA' : 'Lo que dice la PALABRA' }}
            </p>

            <div class="zona-estimulo" :class="{ 'zona-estimulo--bien': destello === 'bien', 'zona-estimulo--mal': destello === 'mal' }">
                <p :key="ronda" class="estimulo" :style="{ color: COLORES[estimulo.tinta].hex }">{{ COLORES[estimulo.palabra].nombre }}</p>
            </div>
            <div v-if="config.limite" class="barra-tiempo">
                <span :key="ronda" :style="{ animationDuration: `${config.limite}ms` }" />
            </div>

            <div class="botones">
                <button
                    v-for="c in botones"
                    :key="c"
                    type="button"
                    class="boton-color"
                    :disabled="!!destello"
                    @click="responder(c)"
                >
                    <span class="boton-color__muestra" :style="{ background: COLORES[c].hex }" />
                    {{ COLORES[c].nombre }}
                </button>
            </div>
        </div>

        <FinalJuego
            v-model="terminado"
            :titulo="estrellas === 3 ? '¡Atención de acero!' : estrellas === 2 ? '¡Muy concentrado!' : 'Sigue entrenando'"
            :resumen="`${aciertos} de ${config.rondas} aciertos · ${tiempoMedio} s de media por respuesta.`"
            :estrellas="estrellas"
            :resultado="resultado"
            tono="#2F7FC1"
            ruta="/mente/atencion"
            @otra="empezar"
        />
    </MarcoJuego>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { NIVELES_BASE } from '@/utils/temas';
import { barajar, entero, iniciarActividad, premiarSi } from '@/utils/mente';
import MarcoJuego from '@/components/publico/mente/MarcoJuego.vue';
import FinalJuego from '@/components/publico/mente/FinalJuego.vue';

const COLORES = [
    { nombre: 'ROJO', hex: '#D32F2F' },
    { nombre: 'AZUL', hex: '#1976D2' },
    { nombre: 'VERDE', hex: '#2E7D32' },
    { nombre: 'AMARILLO', hex: '#E5A000' },
    { nombre: 'MORADO', hex: '#7B1FA2' },
    { nombre: 'NARANJA', hex: '#E65100' },
];

// congruentes: proporción de rondas en que tinta y palabra coinciden · limite: ms por palabra (0 = sin límite)
// mezclar: cambiar de sitio los botones en cada ronda · reglaCambiante: a veces hay que responder la palabra
const NIVELES = {
    facil: { ...NIVELES_BASE.facil, colores: 3, rondas: 15, congruentes: 0.4, limite: 0 },
    medio: { ...NIVELES_BASE.medio, colores: 4, rondas: 20, congruentes: 0.25, limite: 0 },
    dificil: { ...NIVELES_BASE.dificil, colores: 5, rondas: 20, congruentes: 0.2, limite: 3000 },
    profesional: { ...NIVELES_BASE.profesional, colores: 6, rondas: 25, congruentes: 0.15, limite: 2500, mezclar: true },
    genio: { ...NIVELES_BASE.genio, colores: 6, rondas: 25, congruentes: 0.15, limite: 2800, mezclar: true, reglaCambiante: true },
};

const nivel = ref('facil');
const fase = ref('inicio');
const ronda = ref(0);
const aciertos = ref(0);
const errores = ref(0);
const estimulo = ref(null);
const botones = ref([]);
const destello = ref(null);
const tiempos = ref([]);
const terminado = ref(false);
const resultado = ref(null);
let inicioRonda = 0;
let limiteTimer = null;

const config = computed(() => NIVELES[nivel.value]);
const aviso = computed(() => {
    if (nivel.value === 'genio') return 'Nivel Genio: el letrero de arriba te dirá en cada ronda si respondes la TINTA o la PALABRA. Los botones cambian de sitio.';
    if (nivel.value === 'profesional') return 'Nivel Profesional: 6 colores, 2,5 segundos por palabra y los botones cambian de sitio.';
    return '';
});
const estrellas = computed(() => {
    const r = aciertos.value / config.value.rondas;
    return r >= 0.95 ? 3 : r >= 0.8 ? 2 : r >= 0.6 ? 1 : 0;
});
const tiempoMedio = computed(() => (tiempos.value.length ? (tiempos.value.reduce((a, b) => a + b, 0) / tiempos.value.length / 1000).toFixed(2) : '—'));

function reiniciar() {
    clearTimeout(limiteTimer);
    fase.value = 'inicio';
    terminado.value = false;
}

function empezar() {
    clearTimeout(limiteTimer);
    ronda.value = 0;
    aciertos.value = 0;
    errores.value = 0;
    tiempos.value = [];
    terminado.value = false;
    resultado.value = null;
    botones.value = Array.from({ length: config.value.colores }, (_, i) => i);
    fase.value = 'juego';
    iniciarActividad('atencion');
    nuevoEstimulo();
}

function nuevoEstimulo() {
    const n = config.value.colores;
    let tinta;
    let palabra;
    do {
        tinta = entero(0, n - 1);
        palabra = Math.random() < config.value.congruentes ? tinta : entero(0, n - 1);
        if (palabra === tinta && Math.random() >= config.value.congruentes) palabra = (tinta + entero(1, n - 1)) % n;
    } while (estimulo.value && estimulo.value.tinta === tinta && estimulo.value.palabra === palabra);

    const regla = config.value.reglaCambiante && Math.random() < 0.35 ? 'palabra' : 'tinta';
    estimulo.value = { tinta, palabra, regla };
    if (config.value.mezclar) botones.value = barajar(botones.value);
    destello.value = null;
    inicioRonda = performance.now();

    clearTimeout(limiteTimer);
    if (config.value.limite) limiteTimer = setTimeout(() => responder(null), config.value.limite);
}

function responder(color) {
    if (destello.value) return;
    clearTimeout(limiteTimer);
    const correcta = estimulo.value.regla === 'tinta' ? estimulo.value.tinta : estimulo.value.palabra;
    const bien = color === correcta;
    if (bien) {
        aciertos.value++;
        tiempos.value.push(performance.now() - inicioRonda);
    } else {
        errores.value++;
    }
    destello.value = bien ? 'bien' : 'mal';
    setTimeout(siguiente, bien ? 250 : 650);
}

async function siguiente() {
    if (ronda.value < config.value.rondas - 1) {
        ronda.value++;
        nuevoEstimulo();
        return;
    }
    fase.value = 'inicio';
    terminado.value = true;
    resultado.value = await premiarSi(
        aciertos.value >= config.value.rondas * 0.6,
        'atencion',
        'Necesitas acertar al menos el 60 % para sumar puntos. ¡Inténtalo otra vez!',
    );
}

onBeforeUnmount(() => clearTimeout(limiteTimer));
</script>

<style scoped>
.panel {
    max-width: 720px;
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

.regla {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 16px;
    padding: 6px 16px;
    border-radius: 999px;
    font-weight: 800;
    letter-spacing: 0.04em;
}

.regla--tinta {
    background: rgba(47, 127, 193, 0.14);
    color: #1d5f96;
}

.regla--palabra {
    background: rgba(194, 65, 12, 0.14);
    color: #9a3412;
}

.zona-estimulo {
    margin: 18px 0 8px;
    padding: 18px 0;
    border-radius: 20px;
    transition: background-color 0.2s ease;
}

.zona-estimulo--bien {
    background: rgba(var(--v-theme-success), 0.1);
}

.zona-estimulo--mal {
    background: rgba(var(--v-theme-error), 0.1);
}

.estimulo {
    font-family: 'Inter', sans-serif;
    font-size: clamp(2.6rem, 9vw, 4.6rem);
    font-weight: 900;
    letter-spacing: 0.04em;
    line-height: 1.1;
    animation: aparecer 0.18s ease;
}

@keyframes aparecer {
    from { opacity: 0; transform: scale(0.9); }
}

.barra-tiempo {
    height: 6px;
    margin-bottom: 18px;
    border-radius: 999px;
    background: rgba(var(--v-theme-on-surface), 0.08);
    overflow: hidden;
}

.barra-tiempo span {
    display: block;
    height: 100%;
    background: #2F7FC1;
    transform-origin: left;
    animation: vaciar linear forwards;
}

@keyframes vaciar {
    from { transform: scaleX(1); }
    to { transform: scaleX(0); }
}

.botones {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
    gap: 10px;
}

.boton-color {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 14px 10px;
    border-radius: 16px;
    border: 2px solid rgba(var(--v-theme-on-surface), 0.12);
    background: rgb(var(--v-theme-surface));
    color: rgb(var(--v-theme-on-surface));
    font-weight: 800;
    letter-spacing: 0.04em;
    cursor: pointer;
    transition: transform 0.12s ease, border-color 0.12s ease;
}

.boton-color:not(:disabled):hover {
    transform: translateY(-2px);
    border-color: rgba(var(--v-theme-on-surface), 0.4);
}

.boton-color__muestra {
    width: 18px;
    height: 18px;
    border-radius: 50%;
}
</style>
