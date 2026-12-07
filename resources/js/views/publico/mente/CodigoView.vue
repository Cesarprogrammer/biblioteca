<template>
    <MarcoJuego
        v-model:nivel="nivel"
        :niveles="NIVELES"
        eyebrow="Deducción lógica"
        titulo="Descifra el código"
        tono="#7D5BA6"
        :aviso="aviso"
        @cambio-nivel="nueva"
    >
        <template #descripcion>
            Hay un código secreto de {{ config.largo }} símbolos. Propón una combinación y usa las pistas para deducir el código
            en {{ config.intentos }} intentos o menos. No es suerte: es lógica.
        </template>

        <MarcadorJuego
            class="mb-5"
            :contador="{ titulo: 'Intentos', icono: 'mdi-lock-question', restantes: config.intentos - historial.length, total: config.intentos }"
        />

        <div class="codigo">
            <div class="tablero">
                <!-- Intentos anteriores -->
                <ol class="intentos">
                    <li v-for="(it, n) in historial" :key="n" class="intento">
                        <span class="intento__num">{{ n + 1 }}</span>
                        <span class="fichas">
                            <span v-for="(s, i) in it.combinacion" :key="i" class="ficha" :style="{ '--c': SIMBOLOS[s].color }">
                                <v-icon :icon="SIMBOLOS[s].icono" />
                            </span>
                        </span>
                        <span class="pistas" :aria-label="`${it.exactos} en su sitio, ${it.parciales} en otro sitio`">
                            <span v-for="k in it.exactos" :key="`e${k}`" class="pista pista--exacta" />
                            <span v-for="k in it.parciales" :key="`p${k}`" class="pista pista--parcial" />
                            <span v-if="!it.exactos && !it.parciales" class="pista-nada">ninguno</span>
                        </span>
                    </li>
                </ol>

                <!-- Intento actual -->
                <div v-if="!acabado" class="actual">
                    <p class="actual__titulo">Intento {{ historial.length + 1 }} de {{ config.intentos }}</p>
                    <div class="fichas fichas--grandes">
                        <button
                            v-for="(s, i) in actual"
                            :key="i"
                            type="button"
                            class="ficha"
                            :class="{ 'ficha--vacia': s === null }"
                            :style="s !== null ? { '--c': SIMBOLOS[s].color } : {}"
                            :aria-label="s === null ? `Hueco ${i + 1} vacío` : `Quitar ${SIMBOLOS[s].nombre}`"
                            @click="actual[i] = null"
                        >
                            <v-icon v-if="s !== null" :icon="SIMBOLOS[s].icono" />
                        </button>
                    </div>

                    <div class="paleta">
                        <button
                            v-for="s in config.simbolos"
                            :key="s"
                            type="button"
                            class="ficha"
                            :style="{ '--c': SIMBOLOS[s - 1].color }"
                            :disabled="!config.repetidos && actual.includes(s - 1)"
                            :aria-label="SIMBOLOS[s - 1].nombre"
                            @click="poner(s - 1)"
                        >
                            <v-icon :icon="SIMBOLOS[s - 1].icono" />
                        </button>
                    </div>

                    <div class="d-flex justify-center flex-wrap ga-2 mt-4">
                        <v-btn variant="text" prepend-icon="mdi-backspace-outline" :disabled="actual.every((s) => s === null)" @click="borrar">Borrar</v-btn>
                        <v-btn color="primary" rounded="pill" prepend-icon="mdi-lock-open-variant-outline" :disabled="actual.includes(null)" @click="probar">Probar</v-btn>
                    </div>
                </div>

                <div v-else class="actual text-center">
                    <p class="actual__titulo">El código era</p>
                    <div class="fichas fichas--grandes">
                        <span v-for="(s, i) in secreto" :key="i" class="ficha" :style="{ '--c': SIMBOLOS[s].color }">
                            <v-icon :icon="SIMBOLOS[s].icono" />
                        </span>
                    </div>
                    <v-btn color="primary" rounded="pill" class="mt-4" prepend-icon="mdi-refresh" @click="nueva">Otro código</v-btn>
                </div>
            </div>

            <aside class="ayuda">
                <h2 class="ayuda__titulo">Cómo leer las pistas</h2>
                <p><span class="pista pista--exacta" /> Un símbolo correcto <strong>en su sitio</strong>.</p>
                <p><span class="pista pista--parcial" /> Un símbolo que está en el código, pero <strong>en otro sitio</strong>.</p>
                <p class="text-medium-emphasis">Las pistas no dicen cuál es cuál: eso tienes que deducirlo tú.</p>
                <p v-if="config.repetidos" class="text-medium-emphasis">En este nivel un símbolo puede repetirse en el código.</p>
                <p v-else class="text-medium-emphasis">En este nivel no hay símbolos repetidos.</p>
                <v-divider class="my-3" />
                <p class="text-medium-emphasis"><strong>Estrategia:</strong> cambia pocos símbolos de un intento a otro para saber qué pista provocó cada cambio.</p>
            </aside>
        </div>

        <FinalJuego
            v-model="terminado"
            :titulo="ganado ? '¡Código descifrado!' : 'Esta vez no fue'"
            :resumen="ganado ? `Lo lograste en ${historial.length} de ${config.intentos} intentos (${formatoReloj(segundos)}).` : 'Se acabaron los intentos. Revisa las pistas: estaban todas ahí.'"
            :estrellas="ganado ? estrellas : 0"
            :resultado="resultado"
            tono="#7D5BA6"
            ruta="/mente/codigo"
            @otra="nueva"
        />
    </MarcoJuego>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { NIVELES_BASE } from '@/utils/temas';
import { barajar, entero, formatoReloj, iniciarActividad, premiarSi } from '@/utils/mente';
import MarcoJuego from '@/components/publico/mente/MarcoJuego.vue';
import FinalJuego from '@/components/publico/mente/FinalJuego.vue';
import MarcadorJuego from '@/components/publico/mente/MarcadorJuego.vue';

// Color y forma distintos: se distinguen también sin ver bien los colores
const SIMBOLOS = [
    { nombre: 'Círculo rojo', icono: 'mdi-circle', color: '#D32F2F' },
    { nombre: 'Cuadrado azul', icono: 'mdi-square-rounded', color: '#1976D2' },
    { nombre: 'Triángulo verde', icono: 'mdi-triangle', color: '#2E7D32' },
    { nombre: 'Estrella amarilla', icono: 'mdi-star', color: '#E5A000' },
    { nombre: 'Corazón morado', icono: 'mdi-heart', color: '#7B1FA2' },
    { nombre: 'Hexágono naranja', icono: 'mdi-hexagon', color: '#E65100' },
    { nombre: 'Rombo turquesa', icono: 'mdi-rhombus', color: '#00838F' },
    { nombre: 'Luna café', icono: 'mdi-moon-waning-crescent', color: '#6D4C41' },
];

// largo: símbolos del código · simbolos: cuántos distintos hay · repetidos: si pueden repetirse
const NIVELES = {
    facil: { ...NIVELES_BASE.facil, largo: 3, simbolos: 4, repetidos: false, intentos: 10 },
    medio: { ...NIVELES_BASE.medio, largo: 4, simbolos: 6, repetidos: false, intentos: 10 },
    dificil: { ...NIVELES_BASE.dificil, largo: 4, simbolos: 6, repetidos: true, intentos: 10 },
    profesional: { ...NIVELES_BASE.profesional, largo: 5, simbolos: 7, repetidos: true, intentos: 10 },
    genio: { ...NIVELES_BASE.genio, largo: 5, simbolos: 8, repetidos: true, intentos: 8 },
};

const nivel = ref('facil');
const secreto = ref([]);
const actual = ref([]);
const historial = ref([]);
const acabado = ref(false);
const ganado = ref(false);
const segundos = ref(0);
const terminado = ref(false);
const resultado = ref(null);
let reloj = null;

const config = computed(() => NIVELES[nivel.value]);
const aviso = computed(() =>
    nivel.value === 'genio'
        ? 'Nivel Genio: 5 símbolos de 8 posibles, con repeticiones, y solo 8 intentos.'
        : nivel.value === 'profesional'
          ? 'Nivel Profesional: 5 símbolos de 7 posibles y pueden repetirse.'
          : '',
);
const estrellas = computed(() => {
    const r = historial.value.length / config.value.intentos;
    return r <= 0.5 ? 3 : r <= 0.75 ? 2 : 1;
});

function nueva() {
    clearInterval(reloj);
    const { largo, simbolos, repetidos } = config.value;
    const disponibles = Array.from({ length: simbolos }, (_, i) => i);
    secreto.value = repetidos
        ? Array.from({ length: largo }, () => entero(0, simbolos - 1))
        : barajar(disponibles).slice(0, largo);
    actual.value = Array(largo).fill(null);
    historial.value = [];
    acabado.value = false;
    ganado.value = false;
    terminado.value = false;
    resultado.value = null;
    segundos.value = 0;
    reloj = setInterval(() => segundos.value++, 1000);
    iniciarActividad('logica');
}

function poner(s) {
    const i = actual.value.indexOf(null);
    if (i >= 0) actual.value[i] = s;
}

function borrar() {
    const llenos = actual.value.map((s, i) => (s === null ? -1 : i)).filter((i) => i >= 0);
    if (llenos.length) actual.value[llenos[llenos.length - 1]] = null;
}

/** Exactos: mismo símbolo en el mismo sitio. Parciales: comunes que no están en su sitio. */
function evaluar(intento, codigo) {
    const exactos = intento.filter((s, i) => s === codigo[i]).length;
    let comunes = 0;
    for (let s = 0; s < SIMBOLOS.length; s++) {
        comunes += Math.min(intento.filter((x) => x === s).length, codigo.filter((x) => x === s).length);
    }
    return { exactos, parciales: comunes - exactos };
}

async function probar() {
    const combinacion = [...actual.value];
    const pista = evaluar(combinacion, secreto.value);
    historial.value.push({ combinacion, ...pista });
    actual.value = Array(config.value.largo).fill(null);

    ganado.value = pista.exactos === config.value.largo;
    if (!ganado.value && historial.value.length < config.value.intentos) return;

    clearInterval(reloj);
    acabado.value = true;
    setTimeout(() => (terminado.value = true), 700);
    resultado.value = await premiarSi(ganado.value, 'logica', 'Descifra el código para sumar puntos. ¡Prueba con otro!');
}

onMounted(nueva);
onBeforeUnmount(() => clearInterval(reloj));
</script>

<style scoped>
.codigo {
    display: grid;
    gap: 24px;
}

@media (min-width: 960px) {
    .codigo {
        grid-template-columns: minmax(0, 1fr) 300px;
        align-items: start;
    }
}

.tablero,
.ayuda {
    padding: clamp(18px, 3vw, 28px);
    border-radius: 26px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
}

.intentos {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 8px;
}

.intento {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 8px 12px;
    border-radius: 16px;
    background: rgba(var(--v-theme-on-surface), 0.04);
    animation: entrar 0.3s ease;
}

@keyframes entrar {
    from { opacity: 0; transform: translateY(-6px); }
}

.intento__num {
    width: 22px;
    font-weight: 700;
    color: rgba(var(--v-theme-on-surface), 0.5);
}

.fichas {
    display: flex;
    gap: 6px;
}

.fichas--grandes {
    justify-content: center;
    gap: 10px;
}

.ficha {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: color-mix(in srgb, var(--c) 14%, transparent);
    color: var(--c);
}

.ficha .v-icon {
    font-size: 24px;
}

.fichas--grandes .ficha,
.paleta .ficha {
    width: 52px;
    height: 52px;
    cursor: pointer;
}

.fichas--grandes .ficha .v-icon,
.paleta .ficha .v-icon {
    font-size: 32px;
}

.ficha--vacia {
    background: transparent;
    border: 2px dashed rgba(var(--v-theme-on-surface), 0.25);
}

.paleta {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    margin-top: 18px;
    padding-top: 18px;
    border-top: 1px solid rgba(var(--v-theme-on-surface), 0.08);
}

.paleta .ficha {
    transition: transform 0.15s ease;
}

.paleta .ficha:not(:disabled):hover {
    transform: scale(1.1);
}

.paleta .ficha:disabled {
    opacity: 0.25;
    cursor: default;
}

.pistas {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 5px;
    margin-left: auto;
    max-width: 90px;
}

.pista {
    display: inline-block;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    vertical-align: middle;
}

.pista--exacta {
    background: rgb(var(--v-theme-success));
}

.pista--parcial {
    border: 3px solid #E5A000;
}

.pista-nada {
    font-size: 0.75rem;
    color: rgba(var(--v-theme-on-surface), 0.5);
}

.actual {
    margin-top: 18px;
}

.actual__titulo {
    margin-bottom: 12px;
    text-align: center;
    font-weight: 700;
}

.ayuda__titulo {
    margin-bottom: 12px;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: #7D5BA6;
}

.ayuda p {
    margin-bottom: 10px;
    line-height: 1.5;
}

.ayuda .pista {
    margin-right: 6px;
}
</style>
