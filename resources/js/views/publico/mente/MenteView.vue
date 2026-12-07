<template>
    <div>
        <!-- ============ Cabecera ============ -->
        <section class="mente-hero">
            <div class="mente-hero__burbujas" aria-hidden="true">
                <span v-for="n in 6" :key="n" />
            </div>
            <div class="contenedor mente-hero__grid">
                <div>
                    <span class="eyebrow">Mente activa</span>
                    <h1 class="mente-hero__titulo font-display">Menos pantalla,<br /><em>más mente.</em></h1>
                    <p class="mente-hero__texto">
                        Memorama, crucigrama y sopa de letras para ejercitar la memoria, el vocabulario y la concentración, con temas de
                        literatura, animales, deportes, música, el espacio y más, que puedes combinar para un reto mayor. Y un reto para leer
                        sin el celular cerca. Puedes jugar aquí o imprimir y hacerlo en papel, con lápiz, como antes.
                    </p>
                    <div class="d-flex flex-wrap ga-3 mt-6">
                        <v-btn to="/mente/lectura" color="primary" size="large" rounded="pill" prepend-icon="mdi-cellphone-off">
                            Reto 20 minutos sin pantalla
                        </v-btn>
                        <v-btn to="/mente/crucigrama?imprimir=1" variant="outlined" size="large" rounded="pill" prepend-icon="mdi-printer-outline">
                            Imprimir el crucigrama del día
                        </v-btn>
                    </div>
                </div>

                <div class="progreso-dia" v-revelar>
                    <h2 class="font-display text-h6 mb-1">Tu entrenamiento de hoy</h2>
                    <p class="text-body-2 text-medium-emphasis mb-4">
                        <template v-if="estado.sesion">Cada actividad suma puntos del club una vez al día.</template>
                        <template v-else>
                            <router-link :to="{ name: 'acceso', query: { modo: 'registro', redirect: '/mente' } }">Únete gratis</router-link>
                            y cada actividad sumará puntos para tus libros.
                        </template>
                    </p>
                    <ul>
                        <li v-for="a in estado.actividades" :key="a.clave" :class="{ hecha: a.completada_hoy }">
                            <v-icon :icon="a.completada_hoy ? 'mdi-check-circle' : ICONOS[a.clave]" />
                            <span>{{ a.nombre }}</span>
                            <strong>+{{ a.puntos }}</strong>
                        </li>
                    </ul>
                    <div class="progreso-dia__barra"><span :style="{ width: `${porcentajeHoy}%` }" /></div>
                    <small class="text-medium-emphasis">{{ hechasHoy }} de {{ estado.actividades.length }} completadas hoy</small>
                </div>
            </div>
        </section>

        <!-- ============ Actividades ============ -->
        <section class="contenedor seccion-mente">
            <div class="actividades">
                <router-link v-for="(a, i) in actividades" :key="a.to" :to="a.to" class="actividad enlace-limpio" :style="{ '--tono': a.tono }" v-revelar="i * 90">
                    <span class="actividad__icono"><v-icon :icon="a.icono" size="34" /></span>
                    <span class="actividad__etiqueta">{{ a.etiqueta }}</span>
                    <h2 class="actividad__titulo font-display">{{ a.titulo }}</h2>
                    <p class="actividad__texto">{{ a.texto }}</p>
                    <span class="actividad__beneficio"><v-icon icon="mdi-brain" size="16" /> {{ a.beneficio }}</span>
                    <span class="actividad__ir">Empezar <v-icon icon="mdi-arrow-right" size="18" /></span>
                </router-link>
            </div>
        </section>

        <!-- ============ Habilidades ============ -->
        <section class="contenedor seccion-mente pt-0">
            <div class="text-center mb-10" v-revelar>
                <span class="eyebrow">Para pensar de verdad</span>
                <h2 class="titulo-seccion font-display">Entrena tu mente</h2>
                <p class="habilidades__bajada">Cinco juegos, cinco habilidades. Cada uno con cinco niveles, de Fácil a Genio.</p>
            </div>
            <div class="habilidades">
                <router-link v-for="(h, i) in habilidades" :key="h.to" :to="h.to" class="habilidad enlace-limpio" :style="{ '--tono': h.tono }" v-revelar="i * 70">
                    <span class="actividad__icono"><v-icon :icon="h.icono" size="30" /></span>
                    <span class="actividad__etiqueta">{{ h.etiqueta }}</span>
                    <h3 class="habilidad__titulo font-display">{{ h.titulo }}</h3>
                    <p class="actividad__texto">{{ h.texto }}</p>
                    <span class="actividad__ir">Jugar <v-icon icon="mdi-arrow-right" size="18" /></span>
                </router-link>
            </div>
        </section>

        <!-- ============ Hábitos ============ -->
        <section class="seccion-mente seccion-mente--tinte">
            <div class="contenedor">
                <div class="text-center mb-10" v-revelar>
                    <span class="eyebrow">Pequeños hábitos, gran diferencia</span>
                    <h2 class="titulo-seccion font-display">Ideas para soltar el celular</h2>
                </div>
                <div class="habitos">
                    <div v-for="(h, i) in habitos" :key="h.titulo" class="habito" v-revelar="i * 70">
                        <span class="habito__emoji">{{ h.emoji }}</span>
                        <h3 class="font-display">{{ h.titulo }}</h3>
                        <p>{{ h.texto }}</p>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import http from '@/api/http';
import vRevelar from '@/directives/revelar';

const ICONOS = {
    memorama: 'mdi-cards-outline',
    crucigrama: 'mdi-grid',
    sopa: 'mdi-alphabetical-variant',
    lectura: 'mdi-book-clock-outline',
    asociativa: 'mdi-link-variant',
    matematico: 'mdi-calculator-variant-outline',
    logica: 'mdi-lock-question',
    atencion: 'mdi-eye-outline',
    visual: 'mdi-view-grid-outline',
};

const habilidades = [
    {
        to: '/mente/asociaciones',
        icono: 'mdi-link-variant',
        etiqueta: 'Memoria asociativa',
        titulo: 'Parejas asociadas',
        texto: 'Memoriza parejas de imagen y palabra sin relación entre sí y recuérdalas después.',
        tono: '#C2410C',
    },
    {
        to: '/mente/calculo',
        icono: 'mdi-calculator-variant-outline',
        etiqueta: 'Razonamiento matemático',
        titulo: 'Cálculo y series',
        texto: 'Cálculo mental, porcentajes, ecuaciones y series numéricas. Con la explicación de cada respuesta.',
        tono: '#1E5B4F',
    },
    {
        to: '/mente/codigo',
        icono: 'mdi-lock-question',
        etiqueta: 'Deducción lógica',
        titulo: 'Descifra el código',
        texto: 'Adivina la combinación secreta usando solo las pistas de cada intento.',
        tono: '#7D5BA6',
    },
    {
        to: '/mente/atencion',
        icono: 'mdi-eye-outline',
        etiqueta: 'Atención selectiva',
        titulo: 'Color y palabra',
        texto: '¿De qué color es la tinta? Parece fácil hasta que la palabra dice otro color.',
        tono: '#2F7FC1',
    },
    {
        to: '/mente/patrones',
        icono: 'mdi-view-grid-outline',
        etiqueta: 'Memoria visual',
        titulo: 'Recuerda el patrón',
        texto: 'Las casillas se iluminan un instante. ¿Recuerdas cuáles eran? Cada ronda, una más.',
        tono: '#5FB3A1',
    },
];

const estado = ref({ sesion: false, actividades: [] });
const hechasHoy = computed(() => estado.value.actividades.filter((a) => a.completada_hoy).length);
const porcentajeHoy = computed(() => (estado.value.actividades.length ? (hechasHoy.value / estado.value.actividades.length) * 100 : 0));

const actividades = [
    {
        to: '/mente/memorama',
        icono: 'mdi-cards-outline',
        etiqueta: 'Memoria',
        titulo: 'Memorama',
        texto: 'Empareja cada libro con su autor, cada animal con su nombre y mucho más. Diez temas y cinco niveles, de Fácil a Genio.',
        beneficio: 'Memoria a corto plazo y atención',
        tono: '#2F7FC1',
    },
    {
        to: '/mente/crucigrama',
        icono: 'mdi-grid',
        etiqueta: 'Palabras',
        titulo: 'Crucigrama del día',
        texto: 'Un crucigrama nuevo cada día para cada tema y nivel, de Fácil a Genio. Juégalo aquí o imprímelo.',
        beneficio: 'Vocabulario y razonamiento',
        tono: '#1E5B4F',
    },
    {
        to: '/mente/sopa',
        icono: 'mdi-alphabetical-variant',
        etiqueta: 'Atención',
        titulo: 'Sopa de letras',
        texto: 'Busca palabras de literatura, autores, animales, frutas, deportes y más. Cinco niveles: en Genio solo conoces la primera letra.',
        beneficio: 'Atención visual y paciencia',
        tono: '#7D5BA6',
    },
    {
        to: '/juego',
        icono: 'mdi-format-quote-open',
        etiqueta: 'Cultura',
        titulo: 'Primeras líneas',
        texto: '¿Reconoces un libro solo por su primera frase? Pon a prueba tu memoria lectora.',
        beneficio: 'Memoria a largo plazo',
        tono: '#7D2F3D',
    },
    {
        to: '/mente/lectura',
        icono: 'mdi-cellphone-off',
        etiqueta: 'Desconexión',
        titulo: 'Reto 20 minutos',
        texto: 'Deja el celular boca abajo y lee en papel. Si vuelves a la pantalla antes de tiempo, te lo recordamos.',
        beneficio: 'Concentración profunda',
        tono: '#A8743A',
    },
];

const habitos = [
    { emoji: '🛏️', titulo: 'Un libro en la mesita', texto: 'Deja el celular cargando fuera del dormitorio y un libro donde antes estaba el teléfono.' },
    { emoji: '⏰', titulo: 'La primera hora, sin pantalla', texto: 'Empieza el día leyendo unas páginas antes de mirar mensajes o noticias.' },
    { emoji: '🍽️', titulo: 'Comidas sin celular', texto: 'Una caja o un cajón para los teléfonos durante la comida. La conversación lo agradece.' },
    { emoji: '✏️', titulo: 'Juegos en papel', texto: 'Imprime el crucigrama o la sopa de letras del día y llévalos para la sala de espera o el transporte.' },
    { emoji: '👨‍👩‍👧', titulo: 'Leer en compañía', texto: 'Lean en voz alta en familia o en pareja: es otra forma de pasar tiempo juntos.' },
    { emoji: '🔕', titulo: 'Menos notificaciones', texto: 'Silencia las apps que no necesitas. Menos interrupciones, más concentración.' },
];

onMounted(async () => {
    try {
        const { data } = await http.get('/publico/mente');
        estado.value = data;
    } catch {
        // la página funciona igual sin el estado
    }
});
</script>

<style scoped>
.mente-hero {
    position: relative;
    overflow: hidden;
    padding: 128px 0 64px;
    background:
        radial-gradient(700px 400px at 10% 10%, rgba(47, 127, 193, 0.14), transparent 70%),
        radial-gradient(600px 380px at 90% 90%, rgba(var(--v-theme-secondary), 0.16), transparent 70%);
}

.mente-hero__burbujas span {
    position: absolute;
    border-radius: 50%;
    border: 2px solid rgba(var(--v-theme-primary), 0.12);
    animation: flotar 9s ease-in-out infinite;
}

.mente-hero__burbujas span:nth-child(1) { width: 120px; height: 120px; top: 18%; right: 8%; }
.mente-hero__burbujas span:nth-child(2) { width: 60px; height: 60px; top: 60%; right: 30%; animation-delay: -2s; }
.mente-hero__burbujas span:nth-child(3) { width: 200px; height: 200px; bottom: -60px; left: 40%; animation-delay: -4s; }
.mente-hero__burbujas span:nth-child(4) { width: 40px; height: 40px; top: 22%; left: 46%; animation-delay: -1s; }
.mente-hero__burbujas span:nth-child(5) { width: 90px; height: 90px; top: 8%; left: 4%; animation-delay: -6s; }
.mente-hero__burbujas span:nth-child(6) { width: 26px; height: 26px; bottom: 20%; right: 10%; animation-delay: -3s; }

@keyframes flotar {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-16px); }
}

.mente-hero__grid {
    position: relative;
    display: grid;
    gap: 40px;
    align-items: center;
}

@media (min-width: 960px) {
    .mente-hero__grid {
        grid-template-columns: 1.4fr 1fr;
        gap: 64px;
    }
}

.mente-hero__titulo {
    margin: 12px 0 16px;
    font-size: clamp(2.6rem, 6vw, 4.2rem);
    font-weight: 600;
    line-height: 1.02;
    letter-spacing: -0.02em;
}

.mente-hero__titulo em {
    color: rgb(var(--v-theme-primary));
}

.mente-hero__texto {
    max-width: 560px;
    font-size: 1.1rem;
    line-height: 1.7;
    color: rgba(var(--v-theme-on-background), 0.75);
}

.progreso-dia {
    padding: 28px;
    border-radius: 24px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    box-shadow: 0 30px 60px -40px rgba(0, 0, 0, 0.4);
}

.progreso-dia a {
    color: rgb(var(--v-theme-primary));
    font-weight: 600;
}

.progreso-dia ul {
    list-style: none;
    margin: 0 0 18px;
    padding: 0;
    display: grid;
    gap: 10px;
}

.progreso-dia li {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 14px;
    border-radius: 14px;
    background: rgba(var(--v-theme-on-surface), 0.04);
}

.progreso-dia li span {
    flex: 1;
}

.progreso-dia li strong {
    color: rgb(var(--v-theme-secondary));
}

.progreso-dia li.hecha {
    background: rgba(var(--v-theme-success), 0.1);
}

.progreso-dia li.hecha .v-icon {
    color: rgb(var(--v-theme-success));
}

.progreso-dia__barra {
    height: 8px;
    margin-bottom: 6px;
    border-radius: 999px;
    background: rgba(var(--v-theme-on-surface), 0.08);
    overflow: hidden;
}

.progreso-dia__barra span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, rgb(var(--v-theme-primary)), rgb(var(--v-theme-success)));
    transition: width 0.8s ease;
}

.seccion-mente {
    padding: 72px 0;
}

.seccion-mente--tinte {
    background: rgba(var(--v-theme-primary), 0.05);
}

.actividades {
    display: grid;
    gap: 20px;
}

@media (min-width: 700px) {
    .actividades {
        grid-template-columns: 1fr 1fr;
    }
}

/* Con un número impar de actividades, la última ocupa todo el ancho */
@media (min-width: 700px) {
    .actividad:last-child:nth-child(odd) {
        grid-column: 1 / -1;
    }
}

.actividad {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 30px;
    border-radius: 26px;
    overflow: hidden;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.actividad::after {
    content: '';
    position: absolute;
    right: -60px;
    top: -60px;
    width: 180px;
    height: 180px;
    border-radius: 50%;
    background: color-mix(in srgb, var(--tono) 12%, transparent);
    transition: transform 0.4s ease;
}

.actividad:hover {
    transform: translateY(-4px);
    box-shadow: 0 30px 60px -36px color-mix(in srgb, var(--tono) 70%, transparent);
}

.actividad:hover::after {
    transform: scale(1.3);
}

.actividad__icono {
    display: grid;
    place-items: center;
    width: 64px;
    height: 64px;
    margin-bottom: 8px;
    border-radius: 20px;
    background: var(--tono);
    color: #fff;
    box-shadow: 0 14px 26px -12px var(--tono);
}

.actividad__etiqueta {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--tono);
}

.actividad__titulo {
    font-size: 1.7rem;
    font-weight: 600;
    line-height: 1.15;
}

.actividad__texto {
    line-height: 1.6;
    color: rgba(var(--v-theme-on-surface), 0.7);
}

.actividad__beneficio {
    display: inline-flex;
    align-self: flex-start;
    align-items: center;
    gap: 6px;
    margin-top: 6px;
    padding: 4px 12px;
    border-radius: 999px;
    background: rgba(var(--v-theme-on-surface), 0.05);
    font-size: 0.82rem;
}

.actividad__ir {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 12px;
    font-weight: 700;
    color: var(--tono);
}

.habilidades__bajada {
    margin-top: 8px;
    color: rgba(var(--v-theme-on-background), 0.7);
}

.habilidades {
    display: grid;
    gap: 16px;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
}

.habilidad {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 24px;
    border-radius: 24px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    border-top: 4px solid var(--tono);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.habilidad:hover {
    transform: translateY(-4px);
    box-shadow: 0 30px 60px -36px color-mix(in srgb, var(--tono) 70%, transparent);
}

.habilidad .actividad__icono {
    width: 54px;
    height: 54px;
    border-radius: 16px;
}

.habilidad__titulo {
    font-size: 1.35rem;
    font-weight: 600;
    line-height: 1.2;
}

.habilidad .actividad__ir {
    margin-top: auto;
    padding-top: 8px;
}

.titulo-seccion {
    margin-top: 6px;
    font-size: clamp(1.9rem, 3.6vw, 2.6rem);
    font-weight: 600;
}

.habitos {
    display: grid;
    gap: 16px;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
}

.habito {
    padding: 24px;
    border-radius: 22px;
    background: rgb(var(--v-theme-surface));
}

.habito__emoji {
    font-size: 2rem;
}

.habito h3 {
    margin: 10px 0 6px;
    font-size: 1.2rem;
    font-weight: 600;
}

.habito p {
    line-height: 1.6;
    color: rgba(var(--v-theme-on-surface), 0.7);
}

@media (prefers-reduced-motion: reduce) {
    .mente-hero__burbujas span {
        animation: none;
    }
}
</style>
