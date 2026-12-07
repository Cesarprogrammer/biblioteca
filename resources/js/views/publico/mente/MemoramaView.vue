<template>
    <section class="memo">
        <div class="contenedor">
            <nav class="migas">
                <router-link to="/mente" class="enlace-limpio"><v-icon icon="mdi-arrow-left" size="16" /> Mente activa</router-link>
            </nav>

            <header class="memo__cabecera">
                <div>
                    <span class="eyebrow">Memorama · {{ nombreTemas(temas, TEMAS_MEMO) }}</span>
                    <h1 class="memo__titulo font-display">{{ TITULOS[modo] }}</h1>
                </div>

                <div class="opciones">
                    <v-btn-toggle v-model="modo" mandatory rounded="pill" density="comfortable" color="primary" variant="outlined" @update:model-value="nuevaPartida">
                        <v-btn v-for="m in modosTema" :key="m.valor" :value="m.valor">{{ m.nombre }}</v-btn>
                    </v-btn-toggle>
                </div>
            </header>

            <SelectorOpciones :model-value="temas" :opciones="TEMAS_MEMO" etiqueta="Temas" multiple class="mt-5 mb-2" @update:model-value="elegirTemas" />
            <p v-if="temas.includes('literatura') && !esLiteratura" class="nota-temas">
                En la mezcla, Literatura aporta libros del catálogo: empareja cada portada con su título.
            </p>
            <SelectorOpciones v-model="nivel" :opciones="NIVELES" etiqueta="Nivel" @cambio="nuevaPartida" />
            <p class="aviso-nivel">
                <v-icon icon="mdi-heart" size="18" color="#E11D48" />
                <span>
                    Nivel {{ NIVELES[nivel].nombre }}: tienes <strong>{{ NIVELES[nivel].oportunidades }} oportunidades</strong>; cada pareja
                    fallida gasta una.
                    <template v-if="NIVELES[nivel].barajarCada">
                        Además, cada {{ NIVELES[nivel].barajarCada }} fallos las cartas que siguen boca abajo cambian de lugar.
                    </template>
                </span>
            </p>
            <p v-if="aviso" class="aviso-fallo">{{ aviso }}</p>

            <MarcadorJuego
                class="mt-4"
                :oportunidades="{ restantes: oportunidades, total: NIVELES[nivel].oportunidades }"
                :golpe="golpe"
            />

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
                    :disabled="carta.hecha || bloqueado || perdido"
                    @click="voltear(carta)"
                >
                    <span class="carta__interior">
                        <span class="carta__dorso" aria-hidden="true">
                            <v-icon :icon="iconoDorso" size="28" />
                        </span>
                        <span class="carta__cara" aria-hidden="true">
                            <span v-if="carta.tipo === 'libro'" class="carta__libro">
                                <LibroPortada :libro="carta.libro" />
                            </span>
                            <span v-else-if="carta.tipo === 'emoji'" class="carta__emoji">{{ carta.emoji }}</span>
                            <span v-else-if="carta.tipo === 'palabra'" class="carta__autor">
                                <span class="carta__nombre carta__nombre--palabra font-display">{{ carta.etiqueta }}</span>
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
                    <div v-if="perdido" class="text-center">
                        <v-icon icon="mdi-heart-broken" size="56" color="#E11D48" />
                        <h2 class="font-display text-h4 mt-2">Sin oportunidades</h2>
                        <p class="text-medium-emphasis mt-2">
                            Encontraste {{ encontradas }} de {{ pares }} parejas. Te mostramos dónde estaba cada carta.
                        </p>
                    </div>
                    <template v-else>
                        <div class="final__estrellas" aria-label="Valoración">
                            <v-icon v-for="n in 3" :key="n" :icon="n <= estrellas ? 'mdi-star' : 'mdi-star-outline'" size="44" :color="n <= estrellas ? 'amber-darken-1' : 'grey-lighten-1'" />
                        </div>
                        <h2 class="font-display text-h4 text-center">{{ ['', '¡Bien hecho!', '¡Muy bien!', '¡Memoria de elefante!'][estrellas] }}</h2>
                        <p class="text-center text-medium-emphasis mt-2">
                            {{ pares }} parejas en {{ movimientos }} movimientos y {{ reloj }}
                            · te {{ oportunidades === 1 ? 'sobró 1 oportunidad' : `sobraron ${oportunidades} oportunidades` }}.
                        </p>
                    </template>
                    <v-alert v-if="perdido" type="info" variant="tonal" rounded="lg" class="mt-4">
                        Encuentra todas las parejas sin agotar las oportunidades para sumar puntos.
                    </v-alert>
                    <v-alert v-else-if="resultado?.puntos_ganados" type="success" variant="tonal" rounded="lg" class="mt-4" icon="mdi-star-four-points">
                        ¡Has ganado <strong>{{ resultado.puntos_ganados }} puntos</strong> del club!
                    </v-alert>
                    <v-alert v-else-if="resultado?.sinSesion" type="info" variant="tonal" rounded="lg" class="mt-4">
                        <router-link :to="{ name: 'acceso', query: { modo: 'registro', redirect: '/mente/memorama' } }">Crea tu cuenta</router-link>
                        y cada partida sumará puntos para tus libros.
                    </v-alert>
                    <v-alert v-else-if="resultado?.motivo" type="info" variant="tonal" rounded="lg" class="mt-4">{{ resultado.motivo }}</v-alert>

                    <template v-if="esLiteratura">
                        <h3 class="text-subtitle-2 mt-6 mb-3">Los libros de esta partida</h3>
                        <div class="final__libros">
                            <router-link v-for="l in librosPartida.slice(0, 5)" :key="l.id" :to="`/libros/${l.id}`" class="final__libro" @click="terminado = false">
                                <LibroPortada :libro="l" />
                            </router-link>
                        </div>
                    </template>
                    <template v-else>
                        <h3 class="text-subtitle-2 mt-6 mb-3">Las palabras de esta partida</h3>
                        <div class="d-flex flex-wrap ga-2">
                            <v-chip v-for="e in entradasPartida" :key="e.clave" size="small" variant="tonal">{{ e.emoji ?? '📖' }}&nbsp;{{ e.palabra }}</v-chip>
                        </div>
                    </template>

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
import { useRoute } from 'vue-router';
import http from '@/api/http';
import { completarActividad, iniciarActividad } from '@/utils/mente';
import { NIVELES_BASE, TEMA_LITERATURA, TEMAS_GENERALES, intercalar, nombreTemas, temasDeUrl } from '@/utils/temas';
import LibroPortada from '@/components/publico/LibroPortada.vue';
import SelectorOpciones from '@/components/publico/SelectorOpciones.vue';
import MarcadorJuego from '@/components/publico/mente/MarcadorJuego.vue';

// oportunidades: parejas fallidas permitidas. Calibradas con una simulación: un jugador con memoria
// perfecta falla de media 3 / 4 / 6 / 7 veces (Fácil a Profesional) y ~30 en Genio.
// barajarCada: en «Genio», cada N fallos se reordenan las cartas boca abajo
const NIVELES = {
    facil: { ...NIVELES_BASE.facil, pares: 6, oportunidades: 10 },
    medio: { ...NIVELES_BASE.medio, pares: 8, oportunidades: 12 },
    dificil: { ...NIVELES_BASE.dificil, pares: 10, oportunidades: 14 },
    profesional: { ...NIVELES_BASE.profesional, pares: 12, oportunidades: 16 },
    genio: { ...NIVELES_BASE.genio, pares: 15, oportunidades: 45, barajarCada: 4 },
};

// Literatura usa los libros del catálogo; el resto, emojis y palabras
const TEMAS_MEMO = { literatura: TEMA_LITERATURA, ...TEMAS_GENERALES };

const MODOS = {
    literatura: [
        { valor: 'autor', nombre: 'Autor y obra' },
        { valor: 'portadas', nombre: 'Portadas' },
    ],
    general: [
        { valor: 'imagen', nombre: 'Imagen y palabra' },
        { valor: 'iguales', nombre: 'Parejas iguales' },
    ],
};

const TITULOS = {
    autor: 'Cada libro con su autor',
    portadas: 'Encuentra las parejas',
    imagen: 'Cada imagen con su nombre',
    iguales: 'Encuentra las parejas',
};

const route = useRoute();
const temasIniciales = temasDeUrl(route.query.tema, TEMAS_MEMO, 'literatura');

const catalogo = ref([]);
const cargando = ref(true);
const temas = ref(temasIniciales);
const modo = ref(temasIniciales.length === 1 && temasIniciales[0] === 'literatura' ? 'autor' : 'imagen');
const nivel = ref('facil');
const cartas = ref([]);
const librosPartida = ref([]);
const entradasPartida = ref([]);
const seleccion = ref([]);
const bloqueado = ref(false);
const movimientos = ref(0);
const segundos = ref(0);
const terminado = ref(false);
const resultado = ref(null);
const oportunidades = ref(NIVELES.facil.oportunidades);
const fallos = ref(0);
const perdido = ref(false);
const golpe = ref(false);
const aviso = ref('');
let cronometro = null;
let empezado = false;
let temporizadorAviso = null;

// Solo Literatura: se juega con sus modos propios (autor y obra / portadas)
const esLiteratura = computed(() => temas.value.length === 1 && temas.value[0] === 'literatura');
const modosTema = computed(() => (esLiteratura.value ? MODOS.literatura : MODOS.general));
const iconoDorso = computed(() => {
    if (esLiteratura.value) return 'mdi-bookshelf';
    return temas.value.length > 1 ? 'mdi-shuffle-variant' : TEMAS_MEMO[temas.value[0]].icono;
});
// Parejas reales de la partida (el catálogo podría tener menos autores distintos que los pedidos)
const pares = computed(() => cartas.value.length / 2 || NIVELES[nivel.value].pares);
const encontradas = computed(() => cartas.value.filter((c) => c.hecha).length / 2);
const columnas = computed(() => (pares.value <= 8 ? 4 : pares.value === 10 ? 5 : 6));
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
    oportunidades.value = NIVELES[nivel.value].oportunidades;
    fallos.value = 0;
    perdido.value = false;
    aviso.value = '';

    if (!esLiteratura.value) {
        // Uno o varios temas: se toman por turnos para que todos aparezcan.
        // Cada pareja es «imagen ↔ palabra»: emoji ↔ palabra, o (Literatura) portada ↔ título.
        // Sin palabras ni imágenes repetidas (p. ej. SOL está en «Naturaleza» y en «Espacio»).
        const emojis = new Set();
        entradasPartida.value = intercalar(temas.value.map(entradasDeTema), (e) => e.clave)
            .filter((e) => !e.emoji || (!emojis.has(e.emoji) && emojis.add(e.emoji)))
            .slice(0, NIVELES[nivel.value].pares);
        librosPartida.value = entradasPartida.value.filter((e) => e.libro).map((e) => e.libro);

        const imagen = (e, lado) =>
            e.libro
                ? { uid: `${e.clave}-${lado}`, par: e.clave, tipo: 'libro', libro: e.libro, etiqueta: e.palabra }
                : { uid: `${e.clave}-${lado}`, par: e.clave, tipo: 'emoji', emoji: e.emoji, etiqueta: e.palabra };
        cartas.value = barajar(
            entradasPartida.value.flatMap((e) => [
                imagen(e, 'a'),
                modo.value === 'imagen' ? { uid: `${e.clave}-b`, par: e.clave, tipo: 'palabra', etiqueta: e.palabra } : imagen(e, 'b'),
            ]).map((c) => ({ ...c, visible: false, hecha: false, fallo: false })),
        );
        return;
    }

    // En «Autor y obra» cada autor una sola vez, para que no haya parejas ambiguas
    const vistos = new Set();
    const candidatos = barajar(catalogo.value).filter((l) => {
        if (modo.value !== 'autor') return true;
        if (!l.autor || vistos.has(l.autor.id)) return false;
        vistos.add(l.autor.id);
        return true;
    });
    librosPartida.value = candidatos.slice(0, NIVELES[nivel.value].pares);

    cartas.value = barajar(
        librosPartida.value.flatMap((libro) => [
            { uid: `${libro.id}-a`, par: libro.id, tipo: 'libro', libro, etiqueta: libro.titulo },
            modo.value === 'autor'
                ? { uid: `${libro.id}-b`, par: libro.id, tipo: 'autor', libro, etiqueta: libro.autor.nombre }
                : { uid: `${libro.id}-b`, par: libro.id, tipo: 'libro', libro, etiqueta: libro.titulo },
        ]).map((c) => ({ ...c, visible: false, hecha: false, fallo: false })),
    );
}

/** Cambia de sitio las cartas aún boca abajo; las parejas encontradas se quedan donde están */
function barajarPendientes() {
    const posiciones = cartas.value.map((c, i) => (c.hecha ? -1 : i)).filter((i) => i >= 0);
    const mezcladas = barajar(posiciones.map((i) => cartas.value[i]));
    const nuevas = [...cartas.value];
    posiciones.forEach((pos, k) => (nuevas[pos] = mezcladas[k]));
    cartas.value = nuevas;
}

/**
 * Parejas de un tema, ya barajadas: { clave, palabra, emoji? , libro? }.
 * Literatura (en una mezcla) aporta libros del catálogo: su portada es la «imagen» y su título, la «palabra».
 */
function entradasDeTema(clave) {
    if (clave === 'literatura') {
        return barajar(catalogo.value).map((libro) => ({ clave: `libro-${libro.id}`, palabra: libro.titulo, libro }));
    }
    return barajar(TEMAS_MEMO[clave].entradas).map(([palabra, , emoji]) => ({ clave: palabra, palabra, emoji }));
}

function elegirTemas(nuevos) {
    temas.value = nuevos;

    // Literatura sola tiene sus propios modos; en mezcla se juega como los demás temas
    if (!modosTema.value.some((m) => m.valor === modo.value)) modo.value = modosTema.value[0].valor;
    nuevaPartida();
}

function avisar(texto) {
    aviso.value = texto;
    clearTimeout(temporizadorAviso);
    temporizadorAviso = setTimeout(() => (aviso.value = ''), 3000);
}

/** Pareja fallida: gasta una oportunidad; en Genio, cada N fallos se mezclan las cartas */
function fallar() {
    fallos.value++;
    oportunidades.value--;
    golpe.value = true;
    setTimeout(() => (golpe.value = false), 500);

    if (!oportunidades.value) {
        perder();
        return;
    }
    const cada = NIVELES[nivel.value].barajarCada;
    if (cada && fallos.value % cada === 0) {
        barajarPendientes();
        avisar('¡Las cartas boca abajo cambiaron de lugar!');
    } else if (oportunidades.value <= 3) {
        avisar(oportunidades.value === 1 ? '¡Te queda 1 oportunidad!' : `¡Ojo! Te quedan ${oportunidades.value} oportunidades.`);
    }
}

/** Sin oportunidades: se destapan todas las cartas para ver dónde estaban */
function perder() {
    clearInterval(cronometro);
    perdido.value = true;
    cartas.value.forEach((c) => (c.visible = true));
    setTimeout(() => (terminado.value = true), 1400);
}

function voltear(carta) {
    if (bloqueado.value || carta.visible || carta.hecha || perdido.value) return;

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
            fallar();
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
    } catch {
        // Sin catálogo, los temas de emojis siguen funcionando
    } finally {
        nuevaPartida();
        cargando.value = false;
    }
});

onBeforeUnmount(() => {
    clearInterval(cronometro);
    clearTimeout(temporizadorAviso);
});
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

.nota-temas {
    margin: -4px 0 8px;
    font-size: 0.85rem;
    color: rgba(var(--v-theme-on-background), 0.6);
}

.aviso-fallo {
    margin: 10px 0 0;
    padding: 10px 14px;
    border-radius: 12px;
    background: rgba(var(--v-theme-error), 0.08);
    color: rgb(var(--v-theme-error));
    font-size: 0.9rem;
    font-weight: 600;
}

.aviso-nivel {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 12px;
    padding: 10px 14px;
    border-radius: 14px;
    background: rgba(var(--v-theme-secondary), 0.1);
    font-size: 0.9rem;
    font-weight: 600;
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

.carta__emoji {
    display: grid;
    place-items: center;
    width: 100%;
    height: 100%;
    font-size: clamp(2rem, 6vw, 3.2rem);
    line-height: 1;
    background: linear-gradient(170deg, #EEF6FC, #D9EAF6);
}

.carta__nombre--palabra {
    max-width: 100%;
    font-size: clamp(0.6rem, 1.4vw, 0.9rem);
    letter-spacing: 0.04em;
    overflow-wrap: anywhere;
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
