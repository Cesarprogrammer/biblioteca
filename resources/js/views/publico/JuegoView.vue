<template>
    <section class="juego">
        <div class="juego__estrellas" aria-hidden="true" />
        <div class="contenedor juego__contenedor">
            <header class="juego__cabecera">
                <span class="eyebrow eyebrow--claro">Juego · Primeras líneas</span>
                <h1 class="juego__titulo font-display">¿De qué libro es esta frase?</h1>

                <div class="marcador">
                    <span class="marcador__item" title="Aciertos seguidos">
                        <v-icon icon="mdi-fire" size="18" /> Racha <strong>{{ racha }}</strong>
                    </span>
                    <span class="marcador__item">
                        <v-icon icon="mdi-check-circle-outline" size="18" /> {{ aciertos }} / {{ jugadas }}
                    </span>
                    <span v-if="premio?.sesion" class="marcador__item marcador__item--oro">
                        <v-icon icon="mdi-star-four-points" size="18" /> {{ premio.saldo }} puntos
                    </span>
                </div>
            </header>

            <div v-if="error" class="tarjeta-juego text-center">
                <p>{{ error }}</p>
                <v-btn color="secondary" rounded="pill" class="mt-4" @click="nuevaRonda">Reintentar</v-btn>
            </div>

            <div v-else class="tarjeta-juego" :class="{ 'tarjeta-juego--fallo': resultado && !resultado.acierto }">
                <!-- Frase -->
                <blockquote class="frase font-display" :aria-label="ronda?.frase">
                    <span class="frase__comilla" aria-hidden="true">“</span>
                    <span aria-hidden="true">{{ fraseVisible }}</span><span v-if="escribiendo" class="frase__cursor" aria-hidden="true">|</span>
                </blockquote>

                <!-- Opciones -->
                <div class="opciones">
                    <button
                        v-for="(o, i) in ronda?.opciones ?? []"
                        :key="o.id"
                        type="button"
                        class="opcion"
                        :class="claseOpcion(o)"
                        :disabled="!!resultado || enviando"
                        :style="{ '--i': i }"
                        @click="responder(o)"
                    >
                        <span class="opcion__letra">{{ 'ABCD'[i] }}</span>
                        <span class="opcion__texto">
                            <strong>{{ o.titulo }}</strong>
                            <small>{{ o.autor }}</small>
                        </span>
                        <v-icon v-if="resultado && o.id === resultado.correcto?.id" icon="mdi-check-circle" class="opcion__icono" />
                        <v-icon v-else-if="resultado && o.id === elegida" icon="mdi-close-circle" class="opcion__icono" />
                    </button>
                </div>

                <!-- Resultado -->
                <Transition name="resultado">
                    <div v-if="resultado" class="resultado">
                        <div class="resultado__texto">
                            <h2 class="font-display">{{ resultado.acierto ? mensajeAcierto : '¡Casi!' }}</h2>
                            <p v-if="resultado.acierto && resultado.puntos_ganados">
                                Has ganado <strong>+{{ resultado.puntos_ganados }} puntos</strong>.
                                <template v-if="premio.restantes_hoy">Te quedan {{ premio.restantes_hoy }} aciertos con premio hoy.</template>
                                <template v-else>¡Has llegado al máximo de puntos de hoy! Puedes seguir jugando por diversión.</template>
                            </p>
                            <p v-else-if="resultado.acierto && !premio.sesion">
                                <router-link :to="{ name: 'acceso', query: { modo: 'registro', redirect: '/juego' } }">Crea tu cuenta</router-link>
                                y cada acierto sumará {{ premio.puntos_por_acierto }} puntos para tus compras.
                            </p>
                            <p v-else-if="!resultado.acierto">Era <strong>«{{ resultado.correcto.titulo }}»</strong>. ¿Le das una oportunidad?</p>
                            <v-btn color="secondary" size="large" rounded="pill" append-icon="mdi-arrow-right" class="mt-4" :loading="cargando" @click="nuevaRonda">
                                Siguiente frase
                            </v-btn>
                        </div>

                        <div class="resultado__libro">
                            <router-link :to="`/libros/${resultado.correcto.id}`" class="resultado__portada">
                                <LibroPortada :libro="resultado.correcto" />
                            </router-link>
                            <div>
                                <strong class="font-display d-block">{{ resultado.correcto.titulo }}</strong>
                                <PrecioLibro :libro="resultado.correcto" class="my-2" />
                                <v-btn
                                    v-if="resultado.correcto.stock > 0"
                                    size="small"
                                    color="white"
                                    variant="flat"
                                    rounded="pill"
                                    prepend-icon="mdi-cart-plus"
                                    @click="carrito.agregar(resultado.correcto)"
                                >
                                    Añadir
                                </v-btn>
                            </div>
                        </div>
                    </div>
                </Transition>

                <!-- Confeti -->
                <div v-if="confeti" class="confeti" aria-hidden="true">
                    <span v-for="n in 40" :key="n" :style="particula(n)" />
                </div>
                <span v-if="flotante" class="flotante font-display" aria-hidden="true">+{{ flotante }}</span>
            </div>

            <p v-if="premio && !premio.sesion" class="juego__nota">
                <v-icon icon="mdi-gift-outline" size="18" />
                Juegas como invitado.
                <router-link :to="{ name: 'acceso', query: { modo: 'registro', redirect: '/juego' } }">Únete gratis</router-link>
                y gana {{ premio.puntos_por_acierto }} puntos por acierto (hasta {{ premio.max_diario }} al día).
            </p>
        </div>
    </section>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import http, { mensajeError } from '@/api/http';
import { useCarritoStore } from '@/stores/carrito';
import { useSocioStore } from '@/stores/socio';
import LibroPortada from '@/components/publico/LibroPortada.vue';
import PrecioLibro from '@/components/publico/PrecioLibro.vue';

const carrito = useCarritoStore();
const socio = useSocioStore();

const ronda = ref(null);
const premio = ref(null);
const resultado = ref(null);
const elegida = ref(null);
const cargando = ref(false);
const enviando = ref(false);
const error = ref('');

const racha = ref(0);
const aciertos = ref(0);
const jugadas = ref(0);
const confeti = ref(false);
const flotante = ref(0);
const mensajeAcierto = ref('');

const ELOGIOS = ['¡Exacto!', '¡Lectora de élite!', '¡Bravo, lector!', '¡Memoria de biblioteca!', '¡Imparable!'];

// ---- Efecto máquina de escribir ----
const fraseVisible = ref('');
const escribiendo = ref(false);
let temporizador = null;
const sinMovimiento = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

function escribir(texto) {
    clearInterval(temporizador);
    if (sinMovimiento) {
        fraseVisible.value = texto;
        return;
    }
    fraseVisible.value = '';
    escribiendo.value = true;
    let i = 0;
    temporizador = setInterval(() => {
        fraseVisible.value = texto.slice(0, ++i);
        if (i >= texto.length) {
            clearInterval(temporizador);
            escribiendo.value = false;
        }
    }, Math.max(14, Math.min(38, 1600 / texto.length)));
}

async function nuevaRonda() {
    cargando.value = true;
    error.value = '';
    try {
        const { data } = await http.get('/publico/juego');
        ronda.value = data;
        premio.value = data.premio;
        resultado.value = null;
        elegida.value = null;
        escribir(data.frase);
    } catch (e) {
        error.value = mensajeError(e, 'No se pudo cargar la ronda.');
    } finally {
        cargando.value = false;
    }
}

async function responder(opcion) {
    if (resultado.value || enviando.value) return;
    enviando.value = true;
    elegida.value = opcion.id;
    clearInterval(temporizador);
    fraseVisible.value = ronda.value.frase;
    escribiendo.value = false;

    try {
        const { data } = await http.post('/publico/juego', { token: ronda.value.token, libro_id: opcion.id });
        resultado.value = data;
        premio.value = data.premio;
        jugadas.value++;

        if (data.acierto) {
            aciertos.value++;
            racha.value++;
            mensajeAcierto.value = racha.value >= 3 ? `¡${racha.value} seguidas!` : ELOGIOS[Math.floor(Math.random() * ELOGIOS.length)];
            lanzarConfeti(data.puntos_ganados);
            if (data.premio.saldo !== null) socio.fijarPuntos(data.premio.saldo);
        } else {
            racha.value = 0;
        }
    } catch (e) {
        error.value = mensajeError(e, 'No se pudo comprobar la respuesta.');
    } finally {
        enviando.value = false;
    }
}

function lanzarConfeti(puntos) {
    if (sinMovimiento) return;
    confeti.value = true;
    flotante.value = puntos || 0;
    setTimeout(() => {
        confeti.value = false;
        flotante.value = 0;
    }, 1800);
}

const COLORES = ['#E8C27A', '#5FB3A1', '#F472B6', '#60A5FA', '#FBBF24', '#fff'];

function particula(n) {
    const angulo = (n / 40) * Math.PI * 2;
    const distancia = 120 + ((n * 37) % 160);
    return {
        '--x': `${Math.cos(angulo) * distancia}px`,
        '--y': `${Math.sin(angulo) * distancia - 60}px`,
        '--r': `${(n * 47) % 360}deg`,
        background: COLORES[n % COLORES.length],
        animationDelay: `${(n % 5) * 20}ms`,
    };
}

function claseOpcion(o) {
    if (!resultado.value) return {};
    return {
        'opcion--correcta': o.id === resultado.value.correcto?.id,
        'opcion--incorrecta': o.id === elegida.value && !resultado.value.acierto,
        'opcion--apagada': o.id !== resultado.value.correcto?.id && o.id !== elegida.value,
    };
}

onMounted(nuevaRonda);
onBeforeUnmount(() => clearInterval(temporizador));
</script>

<style scoped>
.juego {
    position: relative;
    min-height: 100vh;
    padding: 110px 0 60px;
    overflow: hidden;
    color: #fff;
    background:
        radial-gradient(900px 500px at 10% 0%, rgba(96, 165, 250, 0.22), transparent 60%),
        radial-gradient(800px 500px at 100% 100%, rgba(244, 114, 182, 0.18), transparent 60%),
        linear-gradient(160deg, #141833, #231f4a 50%, #33204d);
    margin-bottom: -96px; /* se une con el pie oscuro */
}

.juego__estrellas {
    position: absolute;
    inset: 0;
    background-image:
        radial-gradient(1.5px 1.5px at 20% 30%, rgba(255, 255, 255, 0.7), transparent),
        radial-gradient(1px 1px at 70% 20%, rgba(255, 255, 255, 0.6), transparent),
        radial-gradient(1.5px 1.5px at 40% 80%, rgba(255, 255, 255, 0.5), transparent),
        radial-gradient(1px 1px at 85% 60%, rgba(255, 255, 255, 0.6), transparent),
        radial-gradient(1px 1px at 10% 70%, rgba(255, 255, 255, 0.5), transparent);
    background-size: 400px 400px;
    opacity: 0.6;
    pointer-events: none;
}

.juego__contenedor {
    position: relative;
    max-width: 920px;
}

.juego__cabecera {
    text-align: center;
}

.eyebrow--claro {
    color: #E8C27A;
}

.juego__titulo {
    margin-top: 10px;
    font-size: clamp(2rem, 5vw, 3.2rem);
    font-weight: 600;
    line-height: 1.1;
}

.marcador {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    margin-top: 20px;
}

.marcador__item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.12);
    font-size: 0.9rem;
}

.marcador__item--oro {
    color: #E8C27A;
    border-color: rgba(232, 194, 122, 0.4);
}

.tarjeta-juego {
    position: relative;
    margin-top: 36px;
    padding: 36px 24px;
    border-radius: 28px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    backdrop-filter: blur(6px);
    box-shadow: 0 40px 80px -40px rgba(0, 0, 0, 0.6);
}

@media (min-width: 600px) {
    .tarjeta-juego {
        padding: 48px;
    }
}

.tarjeta-juego--fallo {
    animation: temblor 0.45s ease;
}

@keyframes temblor {
    20%, 60% { transform: translateX(-8px); }
    40%, 80% { transform: translateX(8px); }
}

.frase {
    position: relative;
    min-height: 4.5em;
    margin: 0;
    padding-left: 8px;
    font-size: clamp(1.4rem, 3.2vw, 2.1rem);
    font-style: italic;
    line-height: 1.4;
}

.frase__comilla {
    position: absolute;
    top: -46px;
    left: -12px;
    font-size: 6rem;
    font-style: normal;
    line-height: 1;
    color: #E8C27A;
    opacity: 0.8;
}

.frase__cursor {
    margin-left: 2px;
    color: #E8C27A;
    animation: cursor 0.8s steps(1) infinite;
}

@keyframes cursor {
    50% { opacity: 0; }
}

.opciones {
    display: grid;
    gap: 12px;
    margin-top: 32px;
}

@media (min-width: 700px) {
    .opciones {
        grid-template-columns: 1fr 1fr;
    }
}

.opcion {
    position: relative;
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 16px;
    border-radius: 18px;
    border: 1px solid rgba(255, 255, 255, 0.16);
    background: rgba(255, 255, 255, 0.06);
    color: #fff;
    font: inherit;
    text-align: left;
    cursor: pointer;
    transition: transform 0.2s ease, background-color 0.2s ease, border-color 0.2s ease, opacity 0.3s ease;
    animation: entrar 0.4s ease both;
    animation-delay: calc(var(--i) * 70ms);
}

@keyframes entrar {
    from { opacity: 0; transform: translateY(10px); }
}

.opcion:not(:disabled):hover {
    transform: translateY(-3px);
    background: rgba(255, 255, 255, 0.12);
    border-color: rgba(232, 194, 122, 0.6);
}

.opcion:disabled {
    cursor: default;
}

.opcion__letra {
    flex: none;
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.1);
    font-weight: 700;
}

.opcion__texto {
    flex: 1;
    min-width: 0;
}

.opcion__texto strong {
    display: block;
    line-height: 1.25;
}

.opcion__texto small {
    opacity: 0.65;
}

.opcion__icono {
    flex: none;
}

.opcion--correcta {
    background: rgba(52, 211, 153, 0.22);
    border-color: #34D399;
}

.opcion--correcta .opcion__letra {
    background: #34D399;
    color: #052e1f;
}

.opcion--incorrecta {
    background: rgba(248, 113, 113, 0.2);
    border-color: #F87171;
}

.opcion--incorrecta .opcion__letra {
    background: #F87171;
    color: #3b0a0a;
}

.opcion--apagada {
    opacity: 0.4;
}

.resultado {
    display: grid;
    gap: 24px;
    margin-top: 32px;
    padding-top: 28px;
    border-top: 1px solid rgba(255, 255, 255, 0.12);
}

@media (min-width: 700px) {
    .resultado {
        grid-template-columns: 1fr 260px;
        align-items: center;
    }
}

.resultado__texto h2 {
    font-size: 2rem;
    font-weight: 600;
    color: #E8C27A;
}

.resultado__texto p {
    margin-top: 6px;
    line-height: 1.6;
    opacity: 0.9;
}

.resultado__texto a {
    color: #E8C27A;
}

.resultado__libro {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 14px;
    border-radius: 18px;
    background: rgba(255, 255, 255, 0.08);
}

.resultado__portada {
    flex: none;
    width: 76px;
}

.resultado__libro :deep(.precio__final) {
    color: #fff;
}

.resultado-enter-active {
    transition: opacity 0.35s ease, transform 0.35s ease;
}

.resultado-enter-from {
    opacity: 0;
    transform: translateY(12px);
}

/* Confeti */
.confeti {
    position: absolute;
    left: 50%;
    top: 40%;
    pointer-events: none;
}

.confeti span {
    position: absolute;
    width: 9px;
    height: 14px;
    border-radius: 2px;
    animation: estallido 1.5s cubic-bezier(0.15, 0.7, 0.3, 1) forwards;
}

@keyframes estallido {
    0% { transform: translate(0, 0) rotate(0); opacity: 1; }
    80% { opacity: 1; }
    100% { transform: translate(var(--x), calc(var(--y) + 160px)) rotate(calc(var(--r) * 3)); opacity: 0; }
}

.flotante {
    position: absolute;
    left: 50%;
    top: 34%;
    font-size: 3.2rem;
    font-weight: 700;
    color: #E8C27A;
    text-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
    pointer-events: none;
    animation: subir 1.6s ease forwards;
}

@keyframes subir {
    0% { transform: translate(-50%, 20px) scale(0.6); opacity: 0; }
    25% { transform: translate(-50%, 0) scale(1.15); opacity: 1; }
    100% { transform: translate(-50%, -70px) scale(1); opacity: 0; }
}

.juego__nota {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 6px;
    margin-top: 24px;
    font-size: 0.92rem;
    opacity: 0.85;
    text-align: center;
}

.juego__nota a {
    color: #E8C27A;
    font-weight: 600;
}

@media (prefers-reduced-motion: reduce) {
    .opcion,
    .tarjeta-juego--fallo,
    .frase__cursor {
        animation: none;
    }
}
</style>
