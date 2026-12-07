<template>
    <section class="cruci">
        <div class="contenedor">
            <nav class="migas no-imprimir">
                <router-link to="/mente" class="enlace-limpio"><v-icon icon="mdi-arrow-left" size="16" /> Mente activa</router-link>
            </nav>

            <header class="cruci__cabecera">
                <div>
                    <span class="eyebrow">{{ esDelDia ? `Crucigrama del día · ${fechaHoy}` : 'Crucigrama libre' }} · {{ nombreTemas(temas, TEMAS) }}</span>
                    <h1 class="cruci__titulo font-display">Palabras entre páginas</h1>
                    <p class="cruci__bajada no-imprimir">
                        <template v-if="temas.length > 1">Pistas mezcladas de {{ temas.length }} temas: no sabrás de cuál es cada una.</template>
                        <template v-else>Pistas de {{ temas[0] === 'literatura' ? 'literatura y cultura general' : TEMAS[temas[0]].nombre.toLowerCase() }}.</template>
                        Toca una casilla y escribe; vuelve a tocarla para cambiar de dirección.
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

            <SelectorOpciones v-model="temas" :opciones="TEMAS" etiqueta="Temas" multiple class="no-imprimir mb-2" @cambio="cargar(esDelDia)" />
            <SelectorOpciones v-model="nivel" :opciones="NIVELES" etiqueta="Nivel" class="no-imprimir mb-6" @cambio="cargar(esDelDia)" />
            <p class="aviso-nivel no-imprimir">
                <v-icon icon="mdi-heart" size="18" color="#E11D48" />
                <span>
                    Nivel {{ NIVELES[nivel].nombre }}: tienes <strong>{{ NIVELES[nivel].oportunidades }} oportunidades</strong> (pierdes una
                    cada vez que completas una palabra con algún error o que «Comprobar» encuentra fallos) y
                    <strong>{{ limiteMovimientos }} movimientos</strong> (cada letra que escribes gasta uno; el crucigrama tiene {{ casillas }} casillas).
                    <template v-if="nivel === 'genio'">Además, no sabrás cuántas letras tiene cada palabra y no hay letras de ayuda.</template>
                    <template v-else-if="nivel === 'profesional'">Además, no sabrás cuántas letras tiene cada palabra.</template>
                </span>
            </p>

            <div class="cruci__cuerpo">
                <!-- Rejilla -->
                <div class="tablero-zona">
                    <!-- Marcador: oportunidades y movimientos restantes, siempre a la vista -->
                    <div v-if="cruci" class="marcador-cruci no-imprimir">
                        <div class="medidor" :class="{ 'medidor--justo': oportunidades <= 1, 'medidor--golpe': golpe }" :aria-label="`${oportunidades} de ${NIVELES[nivel].oportunidades} oportunidades`">
                            <span class="medidor__titulo"><v-icon icon="mdi-heart" size="16" color="#E11D48" /> Oportunidades</span>
                            <span class="medidor__valor"><strong>{{ oportunidades }}</strong> de {{ NIVELES[nivel].oportunidades }}</span>
                            <span class="vidas">
                                <v-icon
                                    v-for="n in NIVELES[nivel].oportunidades"
                                    :key="n"
                                    :icon="n <= oportunidades ? 'mdi-heart' : 'mdi-heart-outline'"
                                    size="16"
                                    color="#E11D48"
                                />
                            </span>
                        </div>
                        <div
                            class="medidor"
                            :class="{ 'medidor--justo': movimientosJustos, 'medidor--agotado': !movimientosRestantes }"
                            :aria-label="`${movimientosRestantes} de ${limiteMovimientos} movimientos restantes`"
                        >
                            <span class="medidor__titulo"><v-icon icon="mdi-pencil-outline" size="16" /> Movimientos</span>
                            <span class="medidor__valor"><strong>{{ movimientosRestantes }}</strong> de {{ limiteMovimientos }}</span>
                            <span class="medidor__barra">
                                <span :style="{ width: `${(movimientosRestantes / (limiteMovimientos || 1)) * 100}%` }" />
                            </span>
                        </div>
                    </div>
                    <p v-if="aviso" class="aviso-fallo no-imprimir" aria-live="assertive">{{ aviso }}</p>

                    <div class="pista-activa no-imprimir" aria-live="polite">
                        <template v-if="palabraActiva">
                            <strong>{{ palabraActiva.numero }} {{ palabraActiva.dir === 'H' ? 'Horizontal' : 'Vertical' }}</strong>
                            {{ palabraActiva.pista }}
                            <span v-if="NIVELES[nivel].largos" class="pista-activa__largo">({{ palabraActiva.palabra.length }})</span>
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
                                        :readonly="perdido"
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
                        <v-btn variant="text" size="small" prepend-icon="mdi-check-all" :disabled="perdido" @click="comprobar">Comprobar</v-btn>
                        <v-btn v-if="NIVELES[nivel].revelar" variant="text" size="small" prepend-icon="mdi-lightbulb-on-outline" :disabled="!activa || perdido" @click="revelarLetra">Revelar letra</v-btn>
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
                                <span>{{ p.pista }} <small v-if="NIVELES[nivel].largos">({{ p.palabra.length }})</small></span>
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
                    <span class="final__icono" :class="{ 'final__icono--perdido': perdido }">
                        <v-icon :icon="perdido ? 'mdi-heart-broken' : 'mdi-trophy-variant'" size="44" />
                    </span>
                    <h2 class="font-display text-h4 text-center">
                        {{ !perdido ? '¡Crucigrama resuelto!' : motivoPerdida === 'movimientos' ? 'Sin movimientos' : 'Sin oportunidades' }}
                    </h2>
                    <p v-if="perdido" class="text-center text-medium-emphasis mt-2">
                        Completaste {{ completadasAlPerder }} de {{ cruci?.palabras.length }} palabras. En la rejilla verás la solución:
                        las letras en naranja son las que faltaban o estaban mal.
                    </p>
                    <p v-else class="text-center text-medium-emphasis mt-2">
                        {{ cruci?.palabras.length }} palabras en {{ reloj }}<template v-if="reveladas"> · {{ reveladas }} letras reveladas</template>
                        · te {{ oportunidades === 1 ? 'sobró 1 oportunidad' : `sobraron ${oportunidades} oportunidades` }}
                        · usaste {{ movimientos }} de {{ limiteMovimientos }} movimientos.
                    </p>
                    <v-alert v-if="perdido" type="info" variant="tonal" rounded="lg" class="mt-4">
                        Resuelve el crucigrama sin agotar las oportunidades ni los movimientos para sumar puntos.
                    </v-alert>
                    <v-alert v-else-if="resultado?.puntos_ganados" type="success" variant="tonal" rounded="lg" class="mt-4" icon="mdi-star-four-points">
                        ¡Has ganado <strong>{{ resultado.puntos_ganados }} puntos</strong> del club!
                    </v-alert>
                    <v-alert v-else-if="resultado?.sinSesion" type="info" variant="tonal" rounded="lg" class="mt-4">
                        <router-link :to="{ name: 'acceso', query: { modo: 'registro', redirect: '/mente/crucigrama' } }">Crea tu cuenta</router-link>
                        y cada crucigrama sumará puntos.
                    </v-alert>
                    <v-alert v-else-if="resultado?.motivo" type="info" variant="tonal" rounded="lg" class="mt-4">{{ resultado.motivo }}</v-alert>
                    <div class="d-flex flex-wrap justify-center ga-2 mt-6">
                        <v-btn v-if="perdido && esDelDia" color="primary" rounded="pill" prepend-icon="mdi-refresh" @click="cargar(true)">Intentarlo de nuevo</v-btn>
                        <v-btn :color="perdido && esDelDia ? undefined : 'primary'" :variant="perdido && esDelDia ? 'tonal' : 'flat'" rounded="pill" prepend-icon="mdi-shuffle-variant" @click="cargar(false)">Otro crucigrama</v-btn>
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
import { aleatorio, barajar, celdasDe, generarCrucigrama } from '@/utils/crucigrama';
import { completarActividad, iniciarActividad } from '@/utils/mente';
import { NIVELES_BASE, TEMAS, claveTemas, intercalar, nombreTemas, temasDeUrl } from '@/utils/temas';
import SelectorOpciones from '@/components/publico/SelectorOpciones.vue';

// palabras: cuántas se intentan colocar · largos: mostrar nº de letras · revelar: permitir «Revelar letra»
// oportunidades: fallos permitidos (palabra completa con errores o «Comprobar» con fallos)
// movimientos: letras que se pueden escribir, como múltiplo de las casillas del crucigrama
const NIVELES = {
    facil: { ...NIVELES_BASE.facil, palabras: 6, largos: true, revelar: true, oportunidades: 8, movimientos: 2 },
    medio: { ...NIVELES_BASE.medio, palabras: 9, largos: true, revelar: true, oportunidades: 6, movimientos: 1.7 },
    dificil: { ...NIVELES_BASE.dificil, palabras: 12, largos: true, revelar: true, oportunidades: 5, movimientos: 1.5 },
    profesional: { ...NIVELES_BASE.profesional, palabras: 15, largos: false, revelar: true, oportunidades: 4, movimientos: 1.3 },
    genio: { ...NIVELES_BASE.genio, palabras: 18, largos: false, revelar: false, oportunidades: 3, movimientos: 1.15 },
};

const route = useRoute();

const temas = ref(temasDeUrl(route.query.tema, TEMAS, 'literatura'));
const nivel = ref(NIVELES[route.query.nivel] ? route.query.nivel : 'medio');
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
const oportunidades = ref(0);
const movimientos = ref(0); // letras escritas
const perdido = ref(false);
const motivoPerdida = ref(''); // 'oportunidades' | 'movimientos'
const completadasAlPerder = ref(0);
const corregidas = ref(new Set()); // casillas que estaban vacías o mal al perder
const aviso = ref('');
const golpe = ref(false);
const entradas = new Map();
// Letras equivocadas ya cobradas («f,c=LETRA»): el mismo error no se cobra dos veces
const cobrados = new Set();
let cronometro = null;
let temporizadorAviso = null;

const hoy = new Date();
const claveDia = `${hoy.getFullYear()}-${hoy.getMonth() + 1}-${hoy.getDate()}`;
const fechaHoy = hoy.toLocaleDateString(sitio.locale, { day: 'numeric', month: 'long' });

const reloj = computed(() => `${Math.floor(segundos.value / 60)}:${String(segundos.value % 60).padStart(2, '0')}`);
const reveladas = computed(() => reveladasSet.value.size);
const casillas = computed(() => cruci.value?.solucion.flat().filter(Boolean).length ?? 0);
const limiteMovimientos = computed(() => Math.ceil(casillas.value * NIVELES[nivel.value].movimientos));
const movimientosRestantes = computed(() => Math.max(0, limiteMovimientos.value - movimientos.value));
// Aviso visual cuando queda poco margen
const movimientosJustos = computed(() => movimientosRestantes.value <= Math.max(5, limiteMovimientos.value * 0.15));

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
        'casilla--corregida': corregidas.value.has(k),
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
    if (perdido.value) return;
    respuestas.value[f][c] = letra;
    errores.value.delete(`${f},${c}`);
    errores.value = new Set(errores.value);
    if (letra) revisarPalabrasEn(f, c);
    comprobarFin();
}

/** Letras mal puestas (casillas «f,c») dentro de un conjunto de celdas */
function letrasMal(celdas) {
    return celdas.filter(([f, c]) => respuestas.value[f][c] && respuestas.value[f][c] !== cruci.value.solucion[f][c]).map(([f, c]) => `${f},${c}`);
}

/** Al completar una palabra (en cualquier dirección) con errores, se pierde una oportunidad */
function revisarPalabrasEn(f, c) {
    for (const d of ['H', 'V']) {
        const p = palabraEn(f, c, d);
        if (!p || !palabraLlena(p)) continue;
        const celdas = celdasDe(p);
        const mal = letrasMal(celdas);
        if (mal.length) cobrar(mal, `«${p.numero} ${d === 'H' ? 'horizontal' : 'vertical'}» no es correcta.`);
    }
}

/**
 * Marca las letras mal puestas y resta una oportunidad, salvo que todas esas
 * letras equivocadas ya se hubieran cobrado antes (el mismo error no cuenta dos veces).
 */
function cobrar(mal, motivo) {
    errores.value = new Set([...errores.value, ...mal]);
    const firmas = mal.map((k) => {
        const [f, c] = k.split(',');
        return `${k}=${respuestas.value[f][c]}`;
    });
    if (perdido.value || firmas.every((s) => cobrados.has(s))) return;
    firmas.forEach((s) => cobrados.add(s));
    oportunidades.value--;

    golpe.value = true;
    setTimeout(() => (golpe.value = false), 500);
    const quedan = oportunidades.value;
    avisar(quedan ? `${motivo} Te ${quedan === 1 ? 'queda 1 oportunidad' : `quedan ${quedan} oportunidades`}.` : `${motivo} Te quedaste sin oportunidades.`);
    if (!quedan) perder('oportunidades');
}

function avisar(texto) {
    aviso.value = texto;
    clearTimeout(temporizadorAviso);
    temporizadorAviso = setTimeout(() => (aviso.value = ''), 3500);
}

/** Sin oportunidades: se muestra la solución (lo que faltaba o estaba mal, en otro color) */
function perder(motivo) {
    clearInterval(cronometro);
    perdido.value = true;
    motivoPerdida.value = motivo;
    completadasAlPerder.value = cruci.value.palabras.filter((p) => palabraLlena(p) && !letrasMal(celdasDe(p)).length).length;
    const pendientes = new Set();
    cruci.value.solucion.forEach((fila, f) =>
        fila.forEach((letra, c) => {
            if (letra && respuestas.value[f][c] !== letra) {
                pendientes.add(`${f},${c}`);
                respuestas.value[f][c] = letra;
            }
        }),
    );
    corregidas.value = pendientes;
    errores.value = new Set();
    setTimeout(() => (terminado.value = true), 900);
}

function escribir(e, f, c) {
    const letra = normalizar(e.target.value).slice(-1);
    e.target.value = letra;
    if (perdido.value) return;
    // Cada letra escrita (distinta de la que ya había) es un movimiento
    const cuenta = letra && letra !== respuestas.value[f][c];
    if (cuenta) movimientos.value++;
    const oportunidadesAntes = oportunidades.value;
    poner(f, c, letra);
    const falloAhora = oportunidades.value < oportunidadesAntes; // su aviso tiene prioridad
    if (cuenta && !movimientosRestantes.value && !terminado.value && !perdido.value) {
        avisar('Te quedaste sin movimientos y el crucigrama no está completo.');
        perder('movimientos');
        return;
    }
    if (cuenta && movimientosJustos.value && !perdido.value && !falloAhora) {
        avisar(movimientosRestantes.value === 1 ? '¡Te queda 1 movimiento!' : `¡Ojo! Te quedan ${movimientosRestantes.value} movimientos.`);
    }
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
    } else if (e.key === 'Backspace' && !respuestas.value[f][c] && !perdido.value) {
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

/** Marca todas las letras mal puestas; si hay alguna, cuesta una oportunidad */
function comprobar() {
    const todas = cruci.value.solucion.flatMap((fila, f) => fila.map((letra, c) => [f, c]).filter(([, c]) => fila[c]));
    const mal = letrasMal(todas);
    if (!mal.length) {
        avisar('¡Todo lo que has escrito es correcto!');
        return;
    }
    cobrar(mal, `Hay ${mal.length} ${mal.length === 1 ? 'letra incorrecta' : 'letras incorrectas'}.`);
}

function revelarLetra() {
    const { f, c } = activa.value;
    reveladasSet.value = new Set(reveladasSet.value).add(`${f},${c}`);
    poner(f, c, cruci.value.solucion[f][c]);
    siguiente(f, c);
}

async function comprobarFin() {
    const resuelto = cruci.value.solucion.every((fila, f) => fila.every((letra, c) => !letra || respuestas.value[f][c] === letra));
    if (!resuelto || terminado.value || perdido.value) return;
    clearInterval(cronometro);
    terminado.value = true;
    resultado.value = await completarActividad('crucigrama');
}

/**
 * Palabras con pista para el crucigrama. Con varios temas se reparten a partes iguales
 * (de forma reproducible a partir de la semilla) y se recortan a las que el generador va a usar.
 */
function bancoDe(claves, semilla) {
    if (claves.length === 1) return TEMAS[claves[0]].entradas;
    const rng = aleatorio(`${semilla}-mezcla`);
    const mezcla = intercalar(claves.map((k) => barajar(TEMAS[k].entradas, rng)), ([palabra]) => palabra);
    return mezcla.slice(0, NIVELES[nivel.value].palabras + 6);
}

function cargar(delDia) {
    esDelDia.value = delDia;
    clearInterval(cronometro);
    entradas.clear();
    // Cada combinación de temas y nivel tiene su propio crucigrama del día
    const semilla = delDia ? `cruci-${claveDia}-${claveTemas(temas.value)}-${nivel.value}` : `azar-${Date.now()}`;
    cruci.value = generarCrucigrama(semilla, NIVELES[nivel.value].palabras, bancoDe(temas.value, semilla));
    respuestas.value = cruci.value.solucion.map((fila) => fila.map(() => ''));
    errores.value = new Set();
    reveladasSet.value = new Set();
    oportunidades.value = NIVELES[nivel.value].oportunidades;
    movimientos.value = 0;
    perdido.value = false;
    motivoPerdida.value = '';
    corregidas.value = new Set();
    cobrados.clear();
    aviso.value = '';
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

onBeforeUnmount(() => {
    clearInterval(cronometro);
    clearTimeout(temporizadorAviso);
});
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

.aviso-nivel {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: -12px 0 20px;
    padding: 10px 14px;
    border-radius: 14px;
    background: rgba(var(--v-theme-secondary), 0.1);
    font-size: 0.9rem;
    font-weight: 600;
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

/* Solución mostrada al quedarse sin oportunidades */
.casilla--corregida {
    background: #FFF1E6;
}

.casilla--corregida .casilla__input {
    color: #E65100;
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

.marcador-cruci {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-bottom: 12px;
}

/* En pantallas pequeñas la rejilla no es fija: el marcador sí, para verlo siempre */
@media (max-width: 1099px) {
    .marcador-cruci {
        position: sticky;
        top: 72px;
        z-index: 3;
        padding: 6px 0;
        background: rgb(var(--v-theme-background));
    }
}

.medidor {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 10px 14px;
    border-radius: 16px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.1);
    transition: background-color 0.3s ease, border-color 0.3s ease;
}

.medidor__titulo {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    opacity: 0.75;
}

.medidor__valor {
    font-variant-numeric: tabular-nums;
}

.medidor__valor strong {
    display: inline-block;
    font-size: 1.7rem;
    line-height: 1;
}

.medidor__barra {
    height: 6px;
    border-radius: 999px;
    background: rgba(var(--v-theme-on-surface), 0.08);
    overflow: hidden;
}

.medidor__barra span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: rgb(var(--v-theme-primary));
    transition: width 0.25s ease;
}

.medidor--justo {
    background: #FFF4E5;
    border-color: #F5B66B;
    color: #7A3E00;
}

.medidor--justo .medidor__barra span {
    background: #E65100;
}

.medidor--justo .medidor__valor strong {
    animation: latido 1s ease-in-out infinite;
}

.medidor--agotado {
    background: rgba(var(--v-theme-error), 0.1);
    border-color: rgb(var(--v-theme-error));
}

@keyframes latido {
    50% { transform: scale(1.15); }
}

.vidas {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 1px;
}

.medidor--golpe {
    animation: sacudir 0.45s ease;
}

@keyframes sacudir {
    20%, 60% { transform: translateX(-4px); }
    40%, 80% { transform: translateX(4px); }
}

.aviso-fallo {
    margin: 0 0 12px;
    padding: 10px 14px;
    border-radius: 12px;
    background: rgba(var(--v-theme-error), 0.08);
    color: rgb(var(--v-theme-error));
    font-size: 0.9rem;
    font-weight: 600;
}

.final__icono--perdido {
    background: radial-gradient(circle at 30% 30%, #FDA4AF, #E11D48 65%) !important;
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
