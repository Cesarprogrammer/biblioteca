<template>
    <section class="sopa">
        <div class="contenedor">
            <nav class="migas no-imprimir">
                <router-link to="/mente" class="enlace-limpio"><v-icon icon="mdi-arrow-left" size="16" /> Mente activa</router-link>
            </nav>

            <header class="sopa__cabecera">
                <div>
                    <span class="eyebrow">{{ esDelDia ? `Sopa de letras del día · ${fechaHoy}` : 'Sopa de letras' }} · {{ nombreTemas(temas, TEMAS) }}</span>
                    <h1 class="sopa__titulo font-display">Encuentra las palabras</h1>
                    <p class="sopa__bajada no-imprimir">
                        Arrastra sobre las letras, o toca la primera y luego la última.
                        <template v-if="nivel === 'facil'">En este nivel van en horizontal y en vertical.</template>
                        <template v-else-if="nivel === 'medio'">También hay palabras en diagonal.</template>
                        <template v-else-if="nivel === 'genio'">En cualquier dirección y solo conoces la primera letra de cada palabra. ¡Suerte, genio!</template>
                        <template v-else>En cualquier dirección, ¡incluso al revés!</template>
                    </p>
                    <p class="solo-imprimir">Nombre: ______________________ &nbsp;&nbsp; Tiempo: ________ · {{ sitio.nombre }}</p>
                </div>
            </header>

            <SelectorOpciones v-model="temas" :opciones="TEMAS" etiqueta="Temas" multiple class="no-imprimir mb-2" @cambio="nueva(esDelDia)" />
            <SelectorOpciones v-model="nivel" :opciones="NIVELES" etiqueta="Nivel" class="no-imprimir mb-3" @cambio="nueva(esDelDia)" />

            <div class="opciones no-imprimir">
                <v-btn-toggle :model-value="esDelDia ? 'dia' : 'azar'" mandatory rounded="pill" density="comfortable" variant="outlined">
                    <v-btn value="dia" @click="nueva(true)">Del día</v-btn>
                    <v-btn value="azar" @click="nueva(false)">Al azar</v-btn>
                </v-btn-toggle>
                <v-btn variant="tonal" rounded="pill" prepend-icon="mdi-printer-outline" @click="imprimir">Imprimir</v-btn>
            </div>

            <p class="aviso-nivel no-imprimir">
                <v-icon icon="mdi-heart" size="18" color="#E11D48" />
                <span>
                    Nivel {{ NIVELES[nivel].nombre }}: tienes <strong>{{ NIVELES[nivel].oportunidades }} oportunidades</strong>. Cada vez que
                    marcas letras que no forman una palabra de la lista, gastas una.
                </span>
            </p>
            <MarcadorJuego
                class="no-imprimir mb-6"
                :oportunidades="{ restantes: oportunidades, total: NIVELES[nivel].oportunidades }"
                :golpe="golpe"
            />

            <div class="sopa__cuerpo">
                <!-- Rejilla -->
                <div class="zona">
                    <div
                        ref="rejilla"
                        class="rejilla"
                        :style="{ '--n': sopa.tamano }"
                        role="grid"
                        aria-label="Sopa de letras"
                        @pointerdown="alPresionar"
                        @pointermove="alMover"
                        @pointerup="alSoltar"
                        @pointercancel="cancelar"
                    >
                        <svg class="trazos" :viewBox="`0 0 ${sopa.tamano * 10} ${sopa.tamano * 10}`" aria-hidden="true">
                            <line
                                v-for="h in hallazgos"
                                :key="h.palabra"
                                v-bind="extremos(h.celdas)"
                                :stroke="h.color"
                                class="trazo"
                            />
                            <line v-for="r in reveladas" :key="`r-${r.palabra}`" v-bind="extremos(r.celdas)" class="trazo trazo--revelada" />
                            <line v-if="seleccion.length > 1" v-bind="extremos(seleccion)" class="trazo trazo--seleccion" />
                        </svg>
                        <template v-for="(fila, f) in sopa.letras" :key="f">
                            <span
                                v-for="(letra, c) in fila"
                                :key="`${f}-${c}`"
                                class="letra"
                                :class="{
                                    'letra--seleccion': enSeleccion(f, c),
                                    'letra--inicio': pendiente && pendiente[0] === f && pendiente[1] === c,
                                    'letra--hallada': enHallazgo(f, c),
                                    'letra--pista': pista && pista[0] === f && pista[1] === c,
                                }"
                            >{{ letra }}</span>
                        </template>
                    </div>

                    <div class="barra no-imprimir">
                        <span class="reloj"><v-icon icon="mdi-timer-outline" size="18" /> {{ reloj }}</span>
                        <span>{{ hallazgos.length }} / {{ sopa.palabras.length }} palabras</span>
                        <v-spacer />
                        <v-btn variant="text" size="small" prepend-icon="mdi-lightbulb-on-outline" :disabled="completa || perdido" @click="darPista">Pista</v-btn>
                        <v-btn variant="text" size="small" prepend-icon="mdi-refresh" @click="nueva(false)">Otra</v-btn>
                    </div>
                </div>

                <!-- Lista de palabras -->
                <aside class="lista">
                    <h2 class="lista__titulo">Palabras a encontrar</h2>
                    <ul>
                        <li
                            v-for="p in sopa.palabras"
                            :key="p.palabra"
                            :class="{ hallada: hallada(p.palabra), revelada: perdido && !hallada(p.palabra) }"
                            :style="{ '--color': colorDe(p.palabra) }"
                        >
                            <v-icon :icon="hallada(p.palabra) ? 'mdi-check-circle' : perdido ? 'mdi-close-circle-outline' : 'mdi-circle-outline'" size="18" />
                            {{ NIVELES[nivel].ocultas && !hallada(p.palabra) && !perdido ? oculta(p.palabra) : p.palabra }}
                        </li>
                    </ul>
                    <p v-if="mensaje" class="lista__mensaje no-imprimir" :class="`lista__mensaje--${mensaje.tipo}`">{{ mensaje.texto }}</p>
                </aside>
            </div>

            <!-- Final -->
            <v-dialog v-model="terminado" max-width="520">
                <v-card rounded="xl" class="final">
                    <span class="final__icono" :class="{ 'final__icono--perdido': perdido }">
                        <v-icon :icon="perdido ? 'mdi-heart-broken' : 'mdi-magnify-expand'" size="44" />
                    </span>
                    <h2 class="font-display text-h4 text-center">{{ perdido ? 'Sin oportunidades' : '¡Todas encontradas!' }}</h2>
                    <p v-if="perdido" class="text-center text-medium-emphasis mt-2">
                        Encontraste {{ encontradasAlPerder }} de {{ sopa.palabras.length }} palabras. Las que faltaban están marcadas en gris.
                    </p>
                    <p v-else class="text-center text-medium-emphasis mt-2">
                        {{ sopa.palabras.length }} palabras en {{ reloj }}<template v-if="pistas"> · {{ pistas }} {{ pistas === 1 ? 'pista' : 'pistas' }}</template>
                        · te {{ oportunidades === 1 ? 'sobró 1 oportunidad' : `sobraron ${oportunidades} oportunidades` }}.
                    </p>
                    <v-alert v-if="perdido" type="info" variant="tonal" rounded="lg" class="mt-4">
                        Encuentra todas las palabras sin agotar las oportunidades para sumar puntos.
                    </v-alert>
                    <v-alert v-else-if="resultado?.puntos_ganados" type="success" variant="tonal" rounded="lg" class="mt-4" icon="mdi-star-four-points">
                        ¡Has ganado <strong>{{ resultado.puntos_ganados }} puntos</strong> del club!
                    </v-alert>
                    <v-alert v-else-if="resultado?.sinSesion" type="info" variant="tonal" rounded="lg" class="mt-4">
                        <router-link :to="{ name: 'acceso', query: { modo: 'registro', redirect: '/mente/sopa' } }">Crea tu cuenta</router-link>
                        y cada sopa de letras sumará puntos.
                    </v-alert>
                    <v-alert v-else-if="resultado?.motivo" type="info" variant="tonal" rounded="lg" class="mt-4">{{ resultado.motivo }}</v-alert>
                    <div class="d-flex flex-wrap justify-center ga-2 mt-6">
                        <v-btn color="primary" rounded="pill" prepend-icon="mdi-refresh" @click="nueva(false)">Otra sopa</v-btn>
                        <v-btn to="/mente/lectura" variant="tonal" rounded="pill" prepend-icon="mdi-cellphone-off">Reto 20 minutos</v-btn>
                    </div>
                </v-card>
            </v-dialog>
        </div>
    </section>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import sitio from '@/config/sitio';
import { NIVELES, TEMAS, generarSopa, linea } from '@/utils/sopa';
import { completarActividad, iniciarActividad } from '@/utils/mente';
import { claveTemas, nombreTemas, temasDeUrl } from '@/utils/temas';
import SelectorOpciones from '@/components/publico/SelectorOpciones.vue';
import MarcadorJuego from '@/components/publico/mente/MarcadorJuego.vue';

const COLORES = ['#2F7FC1', '#E07A3F', '#5FB3A1', '#C2410C', '#7D5BA6', '#C9A227', '#E11D48', '#1E5B4F', '#0EA5E9', '#A8743A', '#65A30D', '#DB2777'];

const route = useRoute();
const hoy = new Date();
const claveDia = `${hoy.getFullYear()}-${hoy.getMonth() + 1}-${hoy.getDate()}`;
const fechaHoy = hoy.toLocaleDateString(sitio.locale, { day: 'numeric', month: 'long' });

const temas = ref(temasDeUrl(route.query.tema, TEMAS, 'literatura'));
const nivel = ref('facil');
const esDelDia = ref(true);
const sopa = ref({ tamano: 10, letras: [], palabras: [] });
const hallazgos = ref([]);
const seleccion = ref([]);
const pendiente = ref(null); // primera letra tocada (modo toque)
const pista = ref(null);
const pistas = ref(0);
const mensaje = ref(null);
const segundos = ref(0);
const terminado = ref(false);
const resultado = ref(null);
const rejilla = ref(null);
const oportunidades = ref(NIVELES.facil.oportunidades);
const perdido = ref(false);
const golpe = ref(false);
const encontradasAlPerder = ref(0);
const reveladas = ref([]); // palabras mostradas al perder
let inicio = null;
let arrastrando = false;
let cronometro = null;
let temporizadorMensaje = null;

const completa = computed(() => sopa.value.palabras.length > 0 && hallazgos.value.length === sopa.value.palabras.length);
const reloj = computed(() => `${Math.floor(segundos.value / 60)}:${String(segundos.value % 60).padStart(2, '0')}`);
const celdasHalladas = computed(() => new Set(hallazgos.value.flatMap((h) => h.celdas.map(([f, c]) => `${f},${c}`))));
const celdasSeleccion = computed(() => new Set(seleccion.value.map(([f, c]) => `${f},${c}`)));

const hallada = (palabra) => hallazgos.value.some((h) => h.palabra === palabra);
const colorDe = (palabra) => hallazgos.value.find((h) => h.palabra === palabra)?.color ?? 'transparent';
/** «MARIPOSA» → «M _ _ _ _ _ _ _» (nivel Genio) */
const oculta = (palabra) => `${palabra[0]}${' _'.repeat(palabra.length - 1)}`;
const enSeleccion = (f, c) => celdasSeleccion.value.has(`${f},${c}`);
const enHallazgo = (f, c) => celdasHalladas.value.has(`${f},${c}`);

/** Coordenadas SVG del primer y último centro de celda */
function extremos(celdas) {
    const [f1, c1] = celdas[0];
    const [f2, c2] = celdas[celdas.length - 1];
    return { x1: c1 * 10 + 5, y1: f1 * 10 + 5, x2: c2 * 10 + 5, y2: f2 * 10 + 5 };
}

function celdaEn(e) {
    const r = rejilla.value.getBoundingClientRect();
    const lado = r.width / sopa.value.tamano;
    const c = Math.floor((e.clientX - r.left) / lado);
    const f = Math.floor((e.clientY - r.top) / lado);
    if (f < 0 || c < 0 || f >= sopa.value.tamano || c >= sopa.value.tamano) return null;
    return [f, c];
}

function alPresionar(e) {
    const celda = celdaEn(e);
    if (!celda || completa.value || perdido.value) return;
    e.preventDefault();
    rejilla.value.setPointerCapture?.(e.pointerId);
    arrastrando = true;
    inicio = pendiente.value ?? celda;
    seleccion.value = linea(inicio, celda) ?? [inicio];
}

function alMover(e) {
    if (!arrastrando) return;
    const celda = celdaEn(e);
    if (!celda) return;
    const l = linea(inicio, celda);
    if (l) seleccion.value = l;
}

function alSoltar(e) {
    if (!arrastrando) return;
    arrastrando = false;
    const celda = celdaEn(e) ?? inicio;

    // Toque sin arrastrar en la misma letra: queda marcada como inicio
    if (!pendiente.value && celda[0] === inicio[0] && celda[1] === inicio[1]) {
        pendiente.value = celda;
        seleccion.value = [celda];
        return;
    }

    const celdas = linea(inicio, celda);
    pendiente.value = null;
    seleccion.value = [];
    if (celdas && celdas.length > 1) comprobar(celdas);
}

function cancelar() {
    arrastrando = false;
    seleccion.value = [];
}

function comprobar(celdas) {
    const texto = celdas.map(([f, c]) => sopa.value.letras[f][c]).join('');
    const reves = [...texto].reverse().join('');
    const encontrada = sopa.value.palabras.find((p) => !hallada(p.palabra) && (p.palabra === texto || p.palabra === reves));

    if (encontrada) {
        hallazgos.value.push({ palabra: encontrada.palabra, celdas, color: COLORES[hallazgos.value.length % COLORES.length] });
        avisar('ok', `¡${encontrada.palabra}!`);
        if (pista.value && celdas.some(([f, c]) => f === pista.value[0] && c === pista.value[1])) pista.value = null;
        if (completa.value) terminar();
    } else if (sopa.value.palabras.some((p) => p.palabra === texto || p.palabra === reves)) {
        avisar('info', 'Esa ya la encontraste.');
    } else {
        fallar(`«${texto}» no está en la lista.`);
    }
}

/** Selección equivocada: gasta una oportunidad */
function fallar(motivo) {
    oportunidades.value--;
    golpe.value = true;
    setTimeout(() => (golpe.value = false), 500);
    const quedan = oportunidades.value;
    avisar('error', quedan ? `${motivo} Te ${quedan === 1 ? 'queda 1 oportunidad' : `quedan ${quedan} oportunidades`}.` : `${motivo} Te quedaste sin oportunidades.`);
    if (!quedan) perder();
}

/** Sin oportunidades: se muestran en gris las palabras que faltaban */
function perder() {
    clearInterval(cronometro);
    perdido.value = true;
    encontradasAlPerder.value = hallazgos.value.length;
    reveladas.value = sopa.value.palabras.filter((p) => !hallada(p.palabra));
    pista.value = null;
    setTimeout(() => (terminado.value = true), 1200);
}

function avisar(tipo, texto) {
    mensaje.value = { tipo, texto };
    clearTimeout(temporizadorMensaje);
    temporizadorMensaje = setTimeout(() => (mensaje.value = null), 2200);
}

function darPista() {
    const restantes = sopa.value.palabras.filter((p) => !hallada(p.palabra));
    if (!restantes.length) return;
    const p = restantes[Math.floor(Math.random() * restantes.length)];
    pista.value = p.celdas[0];
    pistas.value++;
    const nombre = NIVELES[nivel.value].ocultas ? oculta(p.palabra) : p.palabra;
    avisar('info', `Pista: «${nombre}» empieza en la letra que parpadea.`);
}

async function terminar() {
    clearInterval(cronometro);
    setTimeout(() => (terminado.value = true), 500);
    resultado.value = await completarActividad('sopa');
}

function nueva(delDia) {
    esDelDia.value = delDia;
    clearInterval(cronometro);
    sopa.value = generarSopa(delDia ? `sopa-${claveDia}-${claveTemas(temas.value)}-${nivel.value}` : `sopa-${Date.now()}`, temas.value, nivel.value);
    hallazgos.value = [];
    seleccion.value = [];
    pendiente.value = null;
    pista.value = null;
    pistas.value = 0;
    mensaje.value = null;
    oportunidades.value = NIVELES[nivel.value].oportunidades;
    perdido.value = false;
    reveladas.value = [];
    terminado.value = false;
    resultado.value = null;
    segundos.value = 0;
    cronometro = setInterval(() => segundos.value++, 1000);
    iniciarActividad('sopa');
}

function imprimir() {
    window.print();
}

onMounted(() => {
    nueva(true);
    if (route.query.imprimir) setTimeout(imprimir, 600);
});

onBeforeUnmount(() => {
    clearInterval(cronometro);
    clearTimeout(temporizadorMensaje);
});
</script>

<style scoped>
.sopa {
    padding: 104px 0 40px;
    background: radial-gradient(800px 400px at 50% 0%, rgba(125, 91, 166, 0.1), transparent 70%);
}

.migas a {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.9rem;
    color: rgba(var(--v-theme-on-background), 0.65);
}

.sopa__cabecera {
    margin: 16px 0 20px;
}

.sopa__titulo {
    margin-top: 6px;
    font-size: clamp(2rem, 4.5vw, 3rem);
    font-weight: 600;
    line-height: 1.1;
}

.sopa__bajada {
    margin-top: 8px;
    max-width: 620px;
    color: rgba(var(--v-theme-on-background), 0.7);
}

.opciones {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 28px;
}

.opciones > .v-btn-group {
    max-width: 100%;
    overflow-x: auto;
}

@media (max-width: 599px) {
    .opciones :deep(.v-btn__prepend) {
        display: none;
    }
}

.sopa__cuerpo {
    display: grid;
    gap: 28px;
}

@media (min-width: 960px) {
    .sopa__cuerpo {
        grid-template-columns: minmax(0, 1fr) 300px;
        align-items: start;
    }
}

.zona {
    /* La rejilla siempre cabe entera en la pantalla (sin tener que desplazarse) */
    max-width: min(640px, calc(100vh - 150px));
    width: 100%;
    margin: 0 auto;
}

@media (min-width: 960px) {
    .zona {
        position: sticky;
        top: 84px;
    }
}

.rejilla {
    position: relative;
    display: grid;
    grid-template-columns: repeat(var(--n), minmax(0, 1fr));
    padding: 0;
    border-radius: 18px;
    background: rgb(var(--v-theme-surface));
    box-shadow: 0 0 0 1px rgba(var(--v-theme-on-surface), 0.1), 0 30px 60px -40px rgba(0, 0, 0, 0.45);
    touch-action: none;
    user-select: none;
    -webkit-user-select: none;
    cursor: pointer;
    overflow: hidden;
}

.trazos {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 0;
}

.trazo {
    stroke-width: 7.2;
    stroke-linecap: round;
    opacity: 0.32;
}

.trazo--seleccion {
    stroke: rgb(var(--v-theme-secondary));
    opacity: 0.4;
}

.letra {
    position: relative;
    z-index: 1;
    display: grid;
    place-items: center;
    aspect-ratio: 1;
    min-width: 0;
    font-family: 'Inter', sans-serif;
    font-size: clamp(13px, 3.4vw, 22px);
    font-weight: 600;
    color: rgba(var(--v-theme-on-surface), 0.85);
    transition: transform 0.15s ease, color 0.15s ease;
}

.letra--seleccion {
    color: rgb(var(--v-theme-on-surface));
    transform: scale(1.12);
}

.letra--inicio {
    border-radius: 50%;
    box-shadow: inset 0 0 0 2px rgb(var(--v-theme-secondary));
}

.letra--hallada {
    font-weight: 800;
    color: rgb(var(--v-theme-on-surface));
}

.letra--pista {
    animation: parpadeo 0.8s ease-in-out infinite;
    color: rgb(var(--v-theme-secondary));
}

@keyframes parpadeo {
    50% { transform: scale(1.35); }
}

.barra {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px 16px;
    margin-top: 14px;
    font-size: 0.9rem;
}

.reloj {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

.lista {
    padding: 22px;
    border-radius: 20px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
}

@media (min-width: 960px) {
    .lista {
        position: sticky;
        top: 96px;
    }
}

.lista__titulo {
    margin-bottom: 12px;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: rgb(var(--v-theme-secondary));
}

.lista ul {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
    gap: 6px 10px;
}

.lista li {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 10px;
    border-radius: 10px;
    font-weight: 600;
    letter-spacing: 0.04em;
    transition: background-color 0.3s ease;
}

.lista li.hallada {
    background: color-mix(in srgb, var(--color) 16%, transparent);
    color: rgba(var(--v-theme-on-surface), 0.55);
    text-decoration: line-through;
}

.lista li.hallada .v-icon {
    color: var(--color);
}

.lista li.revelada {
    color: rgba(var(--v-theme-on-surface), 0.45);
}

.trazo--revelada {
    stroke: #9E9E9E;
    stroke-dasharray: 3 3;
}

.aviso-nivel {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 12px;
    padding: 10px 14px;
    border-radius: 14px;
    background: rgba(125, 91, 166, 0.1);
    font-size: 0.9rem;
    font-weight: 600;
}

.final__icono--perdido {
    background: radial-gradient(circle at 30% 30%, #FDA4AF, #E11D48 65%) !important;
}

.lista__mensaje {
    margin-top: 14px;
    padding: 10px 12px;
    border-radius: 12px;
    font-size: 0.9rem;
    font-weight: 600;
}

.lista__mensaje--ok { background: rgba(var(--v-theme-success), 0.12); color: rgb(var(--v-theme-success)); }
.lista__mensaje--info { background: rgba(var(--v-theme-info), 0.1); color: rgb(var(--v-theme-info)); }
.lista__mensaje--error { background: rgba(var(--v-theme-error), 0.08); color: rgb(var(--v-theme-error)); }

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
    background: radial-gradient(circle at 30% 30%, #DDD6FE, #7D5BA6 65%);
    color: #fff;
}

.final a {
    color: rgb(var(--v-theme-primary));
    font-weight: 600;
}

.solo-imprimir {
    display: none;
}

@media (prefers-reduced-motion: reduce) {
    .letra--pista {
        animation: none;
        text-decoration: underline;
    }
}

/* ---------- Versión en papel ---------- */
@media print {
    .sopa {
        padding: 0;
        background: none;
    }

    .no-imprimir {
        display: none !important;
    }

    .solo-imprimir {
        display: block;
    }

    .sopa__cuerpo {
        grid-template-columns: 1fr;
        gap: 18px;
    }

    .zona {
        position: static;
        max-width: 14cm;
    }

    .rejilla {
        box-shadow: 0 0 0 1px #999;
        border-radius: 8px;
    }

    .trazos {
        display: none;
    }

    .letra {
        font-size: 15pt;
        color: #000;
        transform: none;
        font-weight: 600;
    }

    .lista {
        padding: 0;
        border: 0;
    }

    .lista li.hallada {
        background: none;
        text-decoration: none;
        color: #000;
    }
}
</style>
