<template>
    <section class="cruci">
        <div class="contenedor">
            <nav class="migas no-imprimir">
                <router-link to="/mente" class="enlace-limpio"><v-icon icon="mdi-arrow-left" size="16" /> Mente activa</router-link>
            </nav>

            <header class="cruci__cabecera">
                <div>
                    <span class="eyebrow">{{ esDelDia ? `Crucigrama del día · ${fechaHoy}` : 'Crucigrama libre' }}</span>
                    <h1 class="cruci__titulo font-display">Palabras entre páginas</h1>
                    <p class="cruci__bajada no-imprimir">
                        Pistas de literatura y cultura general. Toca una casilla y escribe; vuelve a tocarla para cambiar de dirección.
                    </p>
                    <p class="solo-imprimir">Nombre: ______________________ &nbsp;&nbsp; Tiempo: ________ · {{ sitio.nombre }}</p>
                </div>
                <div class="acciones no-imprimir">
                    <v-btn-toggle :model-value="esDelDia ? 'dia' : 'libre'" mandatory rounded="pill" density="comfortable" color="primary" variant="outlined">
                        <v-btn value="dia" @click="cargar(true)">Del día</v-btn>
                        <v-btn value="libre" @click="cargar(false)">Nuevo al azar</v-btn>
                    </v-btn-toggle>
                    <v-btn variant="tonal" rounded="pill" prepend-icon="mdi-printer-outline" @click="imprimir">Imprimir</v-btn>
                </div>
            </header>

            <div class="cruci__cuerpo">
                <!-- Rejilla -->
                <div class="tablero-zona">
                    <div class="pista-activa no-imprimir" aria-live="polite">
                        <template v-if="palabraActiva">
                            <strong>{{ palabraActiva.numero }} {{ palabraActiva.dir === 'H' ? 'Horizontal' : 'Vertical' }}</strong>
                            {{ palabraActiva.pista }}
                            <span class="pista-activa__largo">({{ palabraActiva.palabra.length }})</span>
                        </template>
                        <template v-else>Toca una casilla o una pista para empezar.</template>
                    </div>

                    <div
                        v-if="cruci"
                        class="rejilla"
                        :style="{ '--columnas': cruci.columnas, maxWidth: `${cruci.columnas * 40}px` }"
                        role="grid"
                        aria-label="Crucigrama"
                    >
                        <template v-for="(fila, f) in cruci.solucion" :key="f">
                            <div
                                v-for="(letra, c) in fila"
                                :key="`${f}-${c}`"
                                class="casilla"
                                :class="claseCasilla(f, c, letra)"
                                role="gridcell"
                            >
                                <template v-if="letra">
                                    <span v-if="cruci.numeros.get(`${f},${c}`)" class="casilla__num">{{ cruci.numeros.get(`${f},${c}`) }}</span>
                                    <input
                                        :ref="(el) => registrar(el, f, c)"
                                        :value="respuestas[f][c]"
                                        class="casilla__input"
                                        maxlength="2"
                                        autocomplete="off"
                                        autocapitalize="characters"
                                        spellcheck="false"
                                        :aria-label="`Fila ${f + 1}, columna ${c + 1}`"
                                        @focus="enfocar(f, c)"
                                        @click="alPulsar(f, c)"
                                        @input="escribir($event, f, c)"
                                        @keydown="tecla($event, f, c)"
                                    />
                                </template>
                            </div>
                        </template>
                    </div>

                    <div class="barra-acciones no-imprimir">
                        <span class="reloj"><v-icon icon="mdi-timer-outline" size="18" /> {{ reloj }}</span>
                        <span class="text-medium-emphasis">{{ completadas }} / {{ cruci?.palabras.length ?? 0 }} palabras</span>
                        <v-spacer />
                        <v-btn variant="text" size="small" prepend-icon="mdi-check-all" @click="comprobar">Comprobar</v-btn>
                        <v-btn variant="text" size="small" prepend-icon="mdi-lightbulb-on-outline" :disabled="!activa" @click="revelarLetra">Revelar letra</v-btn>
                    </div>
                </div>

                <!-- Pistas -->
                <div class="pistas">
                    <div v-for="grupo in grupos" :key="grupo.titulo" class="pistas__grupo">
                        <h2 class="pistas__titulo">{{ grupo.titulo }}</h2>
                        <ol>
                            <li
                                v-for="p in grupo.lista"
                                :key="p.id"
                                :class="{ activa: palabraActiva?.id === p.id, hecha: palabraLlena(p) }"
                                @click="seleccionarPalabra(p)"
                            >
                                <strong>{{ p.numero }}</strong>
                                <span>{{ p.pista }} <small>({{ p.palabra.length }})</small></span>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>

            <!-- Soluciones invertidas (solo al imprimir) -->
            <div v-if="cruci" class="soluciones solo-imprimir">
                <p>Soluciones:
                    <span v-for="p in cruci.palabras" :key="p.id">{{ p.numero }}{{ p.dir === 'H' ? 'H' : 'V' }} {{ p.palabra }} · </span>
                </p>
            </div>

            <!-- Final -->
            <v-dialog v-model="terminado" max-width="520">
                <v-card rounded="xl" class="final">
                    <span class="final__icono"><v-icon icon="mdi-trophy-variant" size="44" /></span>
                    <h2 class="font-display text-h4 text-center">¡Crucigrama resuelto!</h2>
                    <p class="text-center text-medium-emphasis mt-2">
                        {{ cruci?.palabras.length }} palabras en {{ reloj }}<template v-if="reveladas"> · {{ reveladas }} letras reveladas</template>.
                    </p>
                    <v-alert v-if="resultado?.puntos_ganados" type="success" variant="tonal" rounded="lg" class="mt-4" icon="mdi-star-four-points">
                        ¡Has ganado <strong>{{ resultado.puntos_ganados }} puntos</strong> del club!
                    </v-alert>
                    <v-alert v-else-if="resultado?.sinSesion" type="info" variant="tonal" rounded="lg" class="mt-4">
                        <router-link :to="{ name: 'acceso', query: { modo: 'registro', redirect: '/mente/crucigrama' } }">Crea tu cuenta</router-link>
                        y cada crucigrama sumará puntos.
                    </v-alert>
                    <v-alert v-else-if="resultado?.motivo" type="info" variant="tonal" rounded="lg" class="mt-4">{{ resultado.motivo }}</v-alert>
                    <div class="d-flex flex-wrap justify-center ga-2 mt-6">
                        <v-btn color="primary" rounded="pill" prepend-icon="mdi-shuffle-variant" @click="cargar(false)">Otro crucigrama</v-btn>
                        <v-btn to="/mente/lectura" variant="tonal" rounded="pill" prepend-icon="mdi-cellphone-off">Reto 20 minutos</v-btn>
                    </div>
                </v-card>
            </v-dialog>
        </div>
    </section>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import sitio from '@/config/sitio';
import { celdasDe, generarCrucigrama } from '@/utils/crucigrama';
import { completarActividad, iniciarActividad } from '@/utils/mente';

const route = useRoute();

const cruci = ref(null);
const respuestas = ref([]);
const errores = ref(new Set());
const reveladasSet = ref(new Set());
const activa = ref(null); // { f, c }
const dir = ref('H');
const esDelDia = ref(true);
const segundos = ref(0);
const terminado = ref(false);
const resultado = ref(null);
const entradas = new Map();
let cronometro = null;

const hoy = new Date();
const claveDia = `${hoy.getFullYear()}-${hoy.getMonth() + 1}-${hoy.getDate()}`;
const fechaHoy = hoy.toLocaleDateString(sitio.locale, { day: 'numeric', month: 'long' });

const reloj = computed(() => `${Math.floor(segundos.value / 60)}:${String(segundos.value % 60).padStart(2, '0')}`);
const reveladas = computed(() => reveladasSet.value.size);

const grupos = computed(() => [
    { titulo: 'Horizontales', lista: cruci.value?.horizontales ?? [] },
    { titulo: 'Verticales', lista: cruci.value?.verticales ?? [] },
]);

/** Palabra que pasa por la casilla activa en la dirección actual (o en la otra si no hay) */
const palabraActiva = computed(() => {
    if (!activa.value || !cruci.value) return null;
    return palabraEn(activa.value.f, activa.value.c, dir.value) ?? palabraEn(activa.value.f, activa.value.c, dir.value === 'H' ? 'V' : 'H');
});

const celdasActivas = computed(() => new Set((palabraActiva.value ? celdasDe(palabraActiva.value) : []).map(([f, c]) => `${f},${c}`)));

const completadas = computed(() => cruci.value?.palabras.filter((p) => palabraLlena(p)).length ?? 0);

function palabraEn(f, c, d) {
    return cruci.value.palabras.find((p) => p.dir === d && celdasDe(p).some(([pf, pc]) => pf === f && pc === c));
}

function palabraLlena(p) {
    return celdasDe(p).every(([f, c]) => respuestas.value[f]?.[c]);
}

function claseCasilla(f, c, letra) {
    if (!letra) return 'casilla--negra';
    const k = `${f},${c}`;
    return {
        'casilla--activa': activa.value?.f === f && activa.value?.c === c,
        'casilla--palabra': celdasActivas.value.has(k),
        'casilla--error': errores.value.has(k),
        'casilla--revelada': reveladasSet.value.has(k),
    };
}

function registrar(el, f, c) {
    if (el) entradas.set(`${f},${c}`, el);
}

function ir(f, c) {
    const el = entradas.get(`${f},${c}`);
    if (el) {
        el.focus();
        el.select?.();
    }
}

function enfocar(f, c) {
    activa.value = { f, c };
    // Si la dirección actual no tiene palabra aquí, usar la otra
    if (!palabraEn(f, c, dir.value)) dir.value = dir.value === 'H' ? 'V' : 'H';
}

function alPulsar(f, c) {
    // Segunda pulsación en la misma casilla: cambiar de dirección si hay palabra en la otra
    if (activa.value?.f === f && activa.value?.c === c && palabraEn(f, c, dir.value === 'H' ? 'V' : 'H')) {
        dir.value = dir.value === 'H' ? 'V' : 'H';
    }
}

function seleccionarPalabra(p) {
    dir.value = p.dir;
    const vacia = celdasDe(p).find(([f, c]) => !respuestas.value[f][c]) ?? [p.fila, p.col];
    ir(...vacia);
}

function normalizar(t) {
    return t.toUpperCase().replace(/Ñ/g, '\u0001').normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\u0001/g, 'Ñ').replace(/[^A-ZÑ]/g, '');
}

function siguiente(f, c, paso = 1) {
    const [df, dc] = dir.value === 'H' ? [0, paso] : [paso, 0];
    const nf = f + df;
    const nc = c + dc;
    if (cruci.value.solucion[nf]?.[nc]) ir(nf, nc);
}

function poner(f, c, letra) {
    respuestas.value[f][c] = letra;
    errores.value.delete(`${f},${c}`);
    errores.value = new Set(errores.value);
    comprobarFin();
}

function escribir(e, f, c) {
    const letra = normalizar(e.target.value).slice(-1);
    e.target.value = letra;
    poner(f, c, letra);
    if (letra) siguiente(f, c);
}

function tecla(e, f, c) {
    const mover = { ArrowRight: ['H', 0, 1], ArrowLeft: ['H', 0, -1], ArrowDown: ['V', 1, 0], ArrowUp: ['V', -1, 0] }[e.key];
    if (mover) {
        e.preventDefault();
        const [d, df, dc] = mover;
        if (dir.value !== d && palabraEn(f, c, d)) {
            dir.value = d;
            return;
        }
        if (cruci.value.solucion[f + df]?.[c + dc]) ir(f + df, c + dc);
    } else if (e.key === 'Backspace' && !respuestas.value[f][c]) {
        e.preventDefault();
        const [df, dc] = dir.value === 'H' ? [0, -1] : [-1, 0];
        if (cruci.value.solucion[f + df]?.[c + dc]) {
            poner(f + df, c + dc, '');
            ir(f + df, c + dc);
        }
    } else if (e.key === 'Tab' || e.key === 'Enter') {
        e.preventDefault();
        const lista = cruci.value.palabras;
        const i = lista.findIndex((p) => p.id === palabraActiva.value?.id);
        seleccionarPalabra(lista[(i + (e.shiftKey ? -1 : 1) + lista.length) % lista.length]);
    }
}

function comprobar() {
    const mal = new Set();
    cruci.value.solucion.forEach((fila, f) =>
        fila.forEach((letra, c) => {
            if (letra && respuestas.value[f][c] && respuestas.value[f][c] !== letra) mal.add(`${f},${c}`);
        }),
    );
    errores.value = mal;
}

function revelarLetra() {
    const { f, c } = activa.value;
    reveladasSet.value = new Set(reveladasSet.value).add(`${f},${c}`);
    poner(f, c, cruci.value.solucion[f][c]);
    siguiente(f, c);
}

async function comprobarFin() {
    const resuelto = cruci.value.solucion.every((fila, f) => fila.every((letra, c) => !letra || respuestas.value[f][c] === letra));
    if (!resuelto || terminado.value) return;
    clearInterval(cronometro);
    terminado.value = true;
    resultado.value = await completarActividad('crucigrama');
}

function cargar(delDia) {
    esDelDia.value = delDia;
    clearInterval(cronometro);
    entradas.clear();
    cruci.value = generarCrucigrama(delDia ? `cruci-${claveDia}` : `azar-${Date.now()}`, 12);
    respuestas.value = cruci.value.solucion.map((fila) => fila.map(() => ''));
    errores.value = new Set();
    reveladasSet.value = new Set();
    activa.value = null;
    terminado.value = false;
    resultado.value = null;
    segundos.value = 0;
    cronometro = setInterval(() => segundos.value++, 1000);
    iniciarActividad('crucigrama');
    nextTick(() => {
        const p = cruci.value.horizontales[0] ?? cruci.value.palabras[0];
        if (p && window.matchMedia('(min-width: 960px)').matches) seleccionarPalabra(p);
    });
}

function imprimir() {
    window.print();
}

onMounted(() => {
    cargar(true);
    if (route.query.imprimir) setTimeout(imprimir, 600);
});

onBeforeUnmount(() => clearInterval(cronometro));
</script>

<style scoped>
.cruci {
    padding: 104px 0 40px;
    background: radial-gradient(800px 400px at 50% 0%, rgba(var(--v-theme-primary), 0.08), transparent 70%);
}

.migas a {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.9rem;
    color: rgba(var(--v-theme-on-background), 0.65);
}

.cruci__cabecera {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 20px;
    margin: 16px 0 28px;
}

.cruci__titulo {
    margin-top: 6px;
    font-size: clamp(2rem, 4.5vw, 3rem);
    font-weight: 600;
    line-height: 1.1;
}

.cruci__bajada {
    margin-top: 8px;
    max-width: 560px;
    color: rgba(var(--v-theme-on-background), 0.7);
}

.acciones {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.cruci__cuerpo {
    display: grid;
    gap: 32px;
}

@media (min-width: 1100px) {
    .cruci__cuerpo {
        grid-template-columns: minmax(0, 1.25fr) minmax(320px, 1fr);
        align-items: start;
    }
}

.tablero-zona {
    position: sticky;
    top: 84px;
}

@media (max-width: 1099px) {
    .tablero-zona {
        position: static;
    }
}

.pista-activa {
    min-height: 52px;
    margin-bottom: 14px;
    padding: 12px 16px;
    border-radius: 14px;
    background: rgb(var(--v-theme-primary));
    color: rgb(var(--v-theme-on-primary));
    line-height: 1.4;
}

.pista-activa strong {
    margin-right: 6px;
}

.pista-activa__largo {
    opacity: 0.75;
}

.rejilla {
    display: grid;
    grid-template-columns: repeat(var(--columnas), minmax(0, 1fr));
    width: 100%;
    margin: 0 auto;
    border-radius: 6px;
}

.casilla {
    position: relative;
    min-width: 0;
    aspect-ratio: 1;
    background: #fff;
    box-shadow: 0 0 0 1px #2b2b2b;
}

.casilla--negra {
    background: transparent;
    box-shadow: none;
}

.casilla--palabra {
    background: #E3F1EC;
}

.casilla--activa {
    background: #FFE7A8;
}

.casilla--error .casilla__input {
    color: #C62828;
    text-decoration: line-through;
}

.casilla--revelada .casilla__input {
    color: #2F7FC1;
}

.casilla__num {
    position: absolute;
    top: 1px;
    left: 2px;
    font-size: clamp(7px, 1.4vw, 10px);
    font-weight: 700;
    line-height: 1;
    color: #333;
    pointer-events: none;
}

.casilla__input {
    display: block;
    width: 100%;
    min-width: 0;
    height: 100%;
    padding: 0;
    border: 0;
    background: transparent;
    text-align: center;
    text-transform: uppercase;
    font-family: 'Inter', sans-serif;
    font-size: clamp(13px, 2.8vw, 20px);
    font-weight: 700;
    color: #1d1d1d;
    caret-color: transparent;
    outline: none;
    cursor: pointer;
}

.barra-acciones {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px 16px;
    margin-top: 16px;
    font-size: 0.9rem;
}

.reloj {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

.pistas {
    display: grid;
    gap: 20px;
}

@media (min-width: 700px) and (max-width: 1099px) {
    .pistas {
        grid-template-columns: 1fr 1fr;
    }
}

.pistas__grupo {
    padding: 20px;
    border-radius: 20px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
}

.pistas__titulo {
    margin-bottom: 10px;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: rgb(var(--v-theme-secondary));
}

.pistas ol {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 2px;
}

.pistas li {
    display: flex;
    gap: 10px;
    padding: 7px 10px;
    border-radius: 10px;
    line-height: 1.4;
    cursor: pointer;
    transition: background-color 0.15s ease;
}

.pistas li:hover {
    background: rgba(var(--v-theme-on-surface), 0.05);
}

.pistas li.activa {
    background: rgba(var(--v-theme-primary), 0.12);
}

.pistas li.hecha span {
    color: rgba(var(--v-theme-on-surface), 0.45);
    text-decoration: line-through;
}

.pistas li strong {
    min-width: 20px;
    color: rgb(var(--v-theme-primary));
}

.pistas small {
    color: rgba(var(--v-theme-on-surface), 0.5);
}

.final {
    padding: 28px;
    text-align: center;
}

.final__icono {
    display: inline-grid;
    place-items: center;
    width: 84px;
    height: 84px;
    margin-bottom: 12px;
    border-radius: 50%;
    background: radial-gradient(circle at 30% 30%, #FDE68A, #E8A93A 60%, #B7791F);
    color: #fff;
}

.final a {
    color: rgb(var(--v-theme-primary));
    font-weight: 600;
}

.solo-imprimir {
    display: none;
}

/* ---------- Versión en papel ---------- */
@media print {
    .cruci {
        padding: 0;
        background: none;
    }

    .no-imprimir {
        display: none !important;
    }

    .solo-imprimir {
        display: block;
    }

    .cruci__cabecera {
        margin: 0 0 12px;
    }

    .cruci__titulo {
        font-size: 22pt;
    }

    .cruci__cuerpo {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .tablero-zona {
        position: static;
    }

    .rejilla {
        max-width: 15cm !important;
    }

    .casilla--palabra,
    .casilla--activa {
        background: #fff;
    }

    .casilla__input {
        color: transparent;
    }

    .pistas {
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }

    .pistas__grupo {
        padding: 0;
        border: 0;
    }

    .pistas li {
        padding: 1px 0;
        font-size: 9.5pt;
    }

    .pistas li.hecha span {
        text-decoration: none;
        color: #000;
    }

    .pistas li.activa {
        background: none;
    }

    .soluciones {
        margin-top: 18px;
        font-size: 7pt;
        color: #555;
        transform: rotate(180deg);
    }
}
</style>
