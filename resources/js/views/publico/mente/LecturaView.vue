<template>
    <section class="lectura" :class="`lectura--${fase}`">
        <div class="contenedor lectura__contenedor">
            <nav class="migas">
                <router-link to="/mente" class="enlace-limpio"><v-icon icon="mdi-arrow-left" size="16" /> Mente activa</router-link>
            </nav>

            <!-- ===== Preparación ===== -->
            <template v-if="fase === 'inicio'">
                <span class="eyebrow eyebrow--claro">Reto sin pantalla</span>
                <h1 class="lectura__titulo font-display">Lee {{ minutos }} minutos.<br /><em>Solo tú y el papel.</em></h1>
                <p class="lectura__texto">
                    Elige un libro, pulsa empezar y deja el celular boca abajo (o lejos). No hace falta mirar:
                    el reloj sigue contando aunque la pantalla se apague. Cuando vuelvas, verás tu logro.
                </p>

                <div class="duraciones" role="radiogroup" aria-label="Duración">
                    <button
                        v-for="m in [20, 30, 45]"
                        :key="m"
                        type="button"
                        role="radio"
                        :aria-checked="minutos === m"
                        :class="{ activo: minutos === m }"
                        @click="minutos = m"
                    >
                        <strong class="font-display">{{ m }}</strong> min
                    </button>
                </div>

                <ul class="pasos">
                    <li><v-icon icon="mdi-book-open-page-variant-outline" /> Ten tu libro a mano</li>
                    <li><v-icon icon="mdi-bell-off-outline" /> Silencia las notificaciones</li>
                    <li><v-icon icon="mdi-cellphone-arrow-down" /> Celular boca abajo</li>
                </ul>

                <v-btn color="secondary" size="x-large" rounded="pill" prepend-icon="mdi-play" class="mt-8" @click="empezar">
                    Empezar a leer
                </v-btn>
                <p v-if="!socio.autenticado" class="lectura__nota">
                    <router-link :to="{ name: 'acceso', query: { modo: 'registro', redirect: '/mente/lectura' } }">Con tu cuenta</router-link>,
                    completar el reto suma {{ PUNTOS }} puntos del club (una vez al día).
                </p>
            </template>

            <!-- ===== En curso ===== -->
            <template v-else-if="fase === 'leyendo'">
                <div class="temporizador" role="timer" :aria-label="`Quedan ${restanteTexto}`">
                    <svg viewBox="0 0 200 200" aria-hidden="true">
                        <circle cx="100" cy="100" r="88" class="temporizador__pista" />
                        <circle cx="100" cy="100" r="88" class="temporizador__avance" :style="{ strokeDashoffset: 553 * (1 - progreso) }" />
                    </svg>
                    <div class="temporizador__centro">
                        <strong class="font-display">{{ restanteTexto }}</strong>
                        <span>de lectura sin pantalla</span>
                    </div>
                </div>

                <div v-if="miradas > 0" class="aviso-vuelta">
                    <span class="aviso-vuelta__emoji">👀</span>
                    <div>
                        <strong>¡Te pillamos mirando la pantalla!</strong>
                        <span>Aún quedan {{ restanteTexto }}. Vuelve a tu libro, aquí te esperamos.</span>
                    </div>
                </div>
                <p v-else class="lectura__texto text-center">Ya puedes dejar el celular. Disfruta de la lectura.</p>

                <v-btn variant="text" color="white" class="mt-6" @click="abandonar">Terminar antes</v-btn>
            </template>

            <!-- ===== Terminado ===== -->
            <template v-else>
                <span class="logro" aria-hidden="true">🏆</span>
                <h1 class="lectura__titulo font-display">¡{{ minutos }} minutos de lectura!</h1>
                <p class="lectura__texto">
                    {{ miradas === 0 ? 'Y sin mirar la pantalla ni una vez. ¡Impresionante!' : `Miraste la pantalla ${miradas} ${miradas === 1 ? 'vez' : 'veces'}; la próxima, ¡a por cero!` }}
                    Leer sin interrupciones entrena la concentración profunda.
                </p>
                <v-alert v-if="resultado?.puntos_ganados" type="success" variant="tonal" rounded="lg" class="mt-4 mx-auto" max-width="460" icon="mdi-star-four-points">
                    Has ganado <strong>{{ resultado.puntos_ganados }} puntos</strong> del club.
                </v-alert>
                <v-alert v-else-if="resultado?.motivo" type="info" variant="tonal" rounded="lg" class="mt-4 mx-auto" max-width="460">{{ resultado.motivo }}</v-alert>
                <div class="d-flex flex-wrap justify-center ga-3 mt-8">
                    <v-btn color="secondary" rounded="pill" size="large" prepend-icon="mdi-refresh" @click="fase = 'inicio'">Otra sesión</v-btn>
                    <v-btn to="/catalogo" variant="outlined" color="white" rounded="pill" size="large" prepend-icon="mdi-bookshelf">Mi próxima lectura</v-btn>
                </div>
            </template>
        </div>
    </section>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { useSocioStore } from '@/stores/socio';
import { completarActividad, iniciarActividad } from '@/utils/mente';

const PUNTOS = 30;
const socio = useSocioStore();

const fase = ref('inicio'); // inicio | leyendo | fin
const minutos = ref(20);
const inicio = ref(0);
const ahora = ref(Date.now());
const miradas = ref(0);
const resultado = ref(null);
let intervalo = null;

const total = computed(() => minutos.value * 60 * 1000);
const transcurrido = computed(() => Math.max(0, ahora.value - inicio.value));
const progreso = computed(() => Math.min(1, transcurrido.value / total.value));
const restanteTexto = computed(() => {
    const s = Math.ceil(Math.max(0, total.value - transcurrido.value) / 1000);
    return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
});

function empezar() {
    iniciarActividad('lectura');
    inicio.value = Date.now();
    ahora.value = inicio.value;
    miradas.value = 0;
    resultado.value = null;
    fase.value = 'leyendo';
    intervalo = setInterval(tic, 1000);
    document.addEventListener('visibilitychange', alVolver);
}

function tic() {
    ahora.value = Date.now();
    if (progreso.value >= 1) terminar();
}

// Al volver a la página antes de tiempo, contar una «mirada»
function alVolver() {
    if (document.visibilityState !== 'visible' || fase.value !== 'leyendo') return;
    ahora.value = Date.now();
    if (progreso.value >= 1) terminar();
    else miradas.value++;
}

async function terminar() {
    detener();
    fase.value = 'fin';
    campanita();
    resultado.value = await completarActividad('lectura');
}

function abandonar() {
    detener();
    fase.value = 'inicio';
}

function detener() {
    clearInterval(intervalo);
    document.removeEventListener('visibilitychange', alVolver);
}

/** Un sonido suave al terminar (si el navegador lo permite) */
function campanita() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        [523.25, 659.25, 783.99].forEach((frecuencia, i) => {
            const osc = ctx.createOscillator();
            const vol = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = frecuencia;
            vol.gain.setValueAtTime(0.0001, ctx.currentTime + i * 0.18);
            vol.gain.exponentialRampToValueAtTime(0.2, ctx.currentTime + i * 0.18 + 0.02);
            vol.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + i * 0.18 + 1.2);
            osc.connect(vol).connect(ctx.destination);
            osc.start(ctx.currentTime + i * 0.18);
            osc.stop(ctx.currentTime + i * 0.18 + 1.3);
        });
    } catch {
        // sin audio
    }
}

onBeforeUnmount(detener);
</script>

<style scoped>
.lectura {
    min-height: 100vh;
    padding: 104px 0 80px;
    margin-bottom: -96px; /* se une con el pie oscuro */
    color: #fff;
    background:
        radial-gradient(700px 420px at 20% 10%, rgba(232, 194, 122, 0.2), transparent 70%),
        radial-gradient(700px 500px at 90% 100%, rgba(95, 179, 161, 0.18), transparent 70%),
        linear-gradient(160deg, #132a24, #10261F 50%, #0b1c17);
    transition: background 1s ease;
}

.lectura--leyendo {
    background: radial-gradient(700px 500px at 50% 40%, rgba(232, 194, 122, 0.12), transparent 70%), #0b1714;
}

.lectura__contenedor {
    max-width: 760px;
    text-align: center;
}

.migas {
    text-align: left;
}

.migas a {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.9rem;
    color: rgba(255, 255, 255, 0.65);
}

.eyebrow--claro {
    display: inline-block;
    margin-top: 32px;
    color: #E8C27A;
}

.lectura__titulo {
    margin: 12px 0 16px;
    font-size: clamp(2.4rem, 6vw, 3.8rem);
    font-weight: 600;
    line-height: 1.05;
}

.lectura__titulo em {
    color: #E8C27A;
}

.lectura__texto {
    max-width: 560px;
    margin: 0 auto;
    font-size: 1.08rem;
    line-height: 1.7;
    color: rgba(255, 255, 255, 0.78);
}

.duraciones {
    display: inline-flex;
    gap: 10px;
    margin-top: 32px;
    padding: 6px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.08);
}

.duraciones button {
    padding: 10px 22px;
    border: 0;
    border-radius: 999px;
    background: none;
    color: rgba(255, 255, 255, 0.75);
    font: inherit;
    cursor: pointer;
}

.duraciones button strong {
    font-size: 1.4rem;
}

.duraciones button.activo {
    background: #E8C27A;
    color: #1d1d1d;
}

.pasos {
    list-style: none;
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px 26px;
    margin: 32px 0 0;
    padding: 0;
    color: rgba(255, 255, 255, 0.8);
}

.pasos li {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.lectura__nota {
    margin-top: 18px;
    font-size: 0.92rem;
    color: rgba(255, 255, 255, 0.7);
}

.lectura__nota a {
    color: #E8C27A;
    font-weight: 600;
}

.temporizador {
    position: relative;
    width: min(320px, 78vw);
    margin: 40px auto 24px;
}

.temporizador svg {
    width: 100%;
    transform: rotate(-90deg);
}

.temporizador__pista {
    fill: none;
    stroke: rgba(255, 255, 255, 0.08);
    stroke-width: 10;
}

.temporizador__avance {
    fill: none;
    stroke: #E8C27A;
    stroke-width: 10;
    stroke-linecap: round;
    stroke-dasharray: 553;
    transition: stroke-dashoffset 1s linear;
}

.temporizador__centro {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.temporizador__centro strong {
    font-size: clamp(3rem, 12vw, 4.4rem);
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}

.temporizador__centro span {
    color: rgba(255, 255, 255, 0.6);
}

.aviso-vuelta {
    display: inline-flex;
    align-items: center;
    gap: 14px;
    max-width: 520px;
    padding: 16px 20px;
    border-radius: 18px;
    background: rgba(232, 194, 122, 0.14);
    border: 1px solid rgba(232, 194, 122, 0.35);
    text-align: left;
}

.aviso-vuelta__emoji {
    font-size: 2rem;
}

.aviso-vuelta strong,
.aviso-vuelta span {
    display: block;
}

.logro {
    display: block;
    margin-top: 40px;
    font-size: 5rem;
    animation: celebrar 0.8s cubic-bezier(0.3, 1.6, 0.5, 1);
}

@keyframes celebrar {
    from { transform: scale(0) rotate(-20deg); }
}

@media (prefers-reduced-motion: reduce) {
    .logro {
        animation: none;
    }

    .temporizador__avance {
        transition: none;
    }
}
</style>
