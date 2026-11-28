<template>
    <div>
        <section class="ficha">
            <div class="ficha__fondo" :style="fondo" aria-hidden="true" />
            <div class="contenedor">
                <nav class="migas" aria-label="Ruta de navegación">
                    <router-link to="/" class="enlace-limpio">Inicio</router-link>
                    <v-icon icon="mdi-chevron-right" size="16" />
                    <router-link to="/catalogo" class="enlace-limpio">Catálogo</router-link>
                    <template v-if="libro?.categoria">
                        <v-icon icon="mdi-chevron-right" size="16" />
                        <router-link :to="{ path: '/catalogo', query: { categoria: libro.categoria.id } }" class="enlace-limpio">
                            {{ libro.categoria.nombre }}
                        </router-link>
                    </template>
                </nav>

                <div v-if="noEncontrado" class="vacio">
                    <v-icon icon="mdi-book-remove-outline" size="48" color="secondary" />
                    <h1 class="font-display text-h4 mt-4">Este libro no existe</h1>
                    <v-btn to="/catalogo" color="primary" rounded="pill" class="mt-6">Volver al catálogo</v-btn>
                </div>

                <div v-else class="ficha__grid">
                    <div class="ficha__portada">
                        <div v-if="!libro" class="esqueleto" />
                        <template v-else>
                            <LibroPortada :libro="libro" />
                            <span v-if="libro.es_libro_del_dia" class="sello-dia">⚡ Libro del día</span>
                        </template>
                        <div class="ficha__sombra" aria-hidden="true" />
                    </div>

                    <div v-if="libro" class="ficha__info">
                        <router-link :to="{ path: '/catalogo', query: { categoria: libro.categoria?.id } }" class="etiqueta enlace-limpio">
                            <v-icon :icon="iconoCategoria(libro.categoria?.nombre)" size="16" />
                            {{ libro.categoria?.nombre }}
                        </router-link>

                        <h1 class="ficha__titulo font-display">{{ libro.titulo }}</h1>
                        <p class="ficha__autor">
                            de <strong>{{ libro.autor?.nombre }}</strong>
                            <span v-if="libro.anio_publicacion" class="text-medium-emphasis"> · {{ libro.anio_publicacion }}</span>
                        </p>

                        <a v-if="opiniones.total" href="#resenas" class="valoracion enlace-limpio">
                            <Estrellas :valor="opiniones.media" :tam="18" />
                            <strong>{{ opiniones.media }}</strong>
                            <span>· {{ opiniones.total }} {{ opiniones.total === 1 ? 'reseña' : 'reseñas' }}</span>
                        </a>

                        <!-- ===== Compra ===== -->
                        <div class="compra">
                            <div class="compra__precio">
                                <PrecioLibro :libro="libro" tam="grande" />
                                <span v-if="libro.es_libro_del_dia" class="compra__nota">Precio especial solo por hoy</span>
                            </div>

                            <p class="compra__stock" :class="`compra__stock--${tonoStock}`">
                                <span class="punto" />
                                <template v-if="libro.stock < 1">Agotado por ahora</template>
                                <template v-else-if="libro.stock <= 3">¡Solo quedan {{ libro.stock }}! Date prisa</template>
                                <template v-else>En stock · Envío en 24-48 h</template>
                            </p>

                            <div v-if="libro.stock > 0" class="compra__acciones">
                                <div class="cantidad" role="group" aria-label="Cantidad">
                                    <button type="button" aria-label="Menos" :disabled="cantidad <= 1" @click="cantidad--">
                                        <v-icon icon="mdi-minus" size="18" />
                                    </button>
                                    <span>{{ cantidad }}</span>
                                    <button type="button" aria-label="Más" :disabled="cantidad >= maxCantidad" @click="cantidad++">
                                        <v-icon icon="mdi-plus" size="18" />
                                    </button>
                                </div>
                                <v-btn color="primary" size="x-large" rounded="pill" prepend-icon="mdi-cart-plus" class="flex-grow-1" @click="anadir">
                                    Añadir al carrito
                                </v-btn>
                                <v-btn
                                    :icon="favorito ? 'mdi-heart' : 'mdi-heart-outline'"
                                    :color="favorito ? 'pink-darken-1' : undefined"
                                    variant="outlined"
                                    size="large"
                                    :aria-label="favorito ? 'Quitar de favoritos' : 'Guardar en favoritos'"
                                    @click="alternarFavorito"
                                />
                            </div>
                            <div v-else class="compra__acciones">
                                <v-btn
                                    :prepend-icon="favorito ? 'mdi-heart' : 'mdi-heart-outline'"
                                    color="primary"
                                    variant="tonal"
                                    size="large"
                                    rounded="pill"
                                    @click="alternarFavorito"
                                >
                                    {{ favorito ? 'En tus favoritos' : 'Guardar para más tarde' }}
                                </v-btn>
                            </div>

                            <ul class="compra__ventajas">
                                <li><v-icon icon="mdi-truck-fast-outline" size="18" /> Envío gratis desde {{ dinero(sitio.envioGratisDesde) }}</li>
                                <li><v-icon icon="mdi-trophy-outline" size="18" /> Ganas <strong>{{ Math.floor(libro.precio_final / 10) }} puntos</strong> del club</li>
                            </ul>
                        </div>

                        <p v-if="libro.sinopsis" class="ficha__sinopsis">{{ libro.sinopsis }}</p>

                        <dl class="datos">
                            <div v-for="d in datos" :key="d.etiqueta" class="dato">
                                <dt>{{ d.etiqueta }}</dt>
                                <dd>{{ d.valor || '—' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div v-else class="ficha__info">
                        <div class="esqueleto esqueleto--linea" style="width: 30%" />
                        <div class="esqueleto esqueleto--linea alta" />
                        <div class="esqueleto esqueleto--linea" style="width: 50%" />
                        <div class="esqueleto esqueleto--bloque" />
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== Reseñas ===== -->
        <section v-if="libro" id="resenas" class="contenedor bloque">
            <div class="resenas">
                <aside class="resenas__resumen" v-revelar>
                    <span class="eyebrow">Opiniones de lectores</span>
                    <h2 class="bloque__titulo font-display mt-1">Reseñas</h2>

                    <div v-if="opiniones.total" class="media">
                        <strong class="media__num font-display">{{ opiniones.media }}</strong>
                        <div>
                            <Estrellas :valor="opiniones.media" :tam="20" />
                            <span class="d-block text-medium-emphasis text-body-2">{{ opiniones.total }} {{ opiniones.total === 1 ? 'reseña' : 'reseñas' }}</span>
                        </div>
                    </div>
                    <p v-else class="text-medium-emphasis mt-2">Todavía nadie ha opinado. ¡Estrena las reseñas de este libro!</p>

                    <ul v-if="opiniones.total" class="reparto">
                        <li v-for="n in [5, 4, 3, 2, 1]" :key="n">
                            <span>{{ n }} ★</span>
                            <span class="reparto__barra"><span :style="{ width: `${(opiniones.reparto[n] / opiniones.total) * 100}%` }" /></span>
                            <span class="reparto__n">{{ opiniones.reparto[n] }}</span>
                        </li>
                    </ul>

                    <!-- Formulario -->
                    <div class="mi-resena">
                        <template v-if="socio.autenticado">
                            <h3 class="font-display text-h6">{{ opiniones.mia ? 'Tu reseña' : '¿Lo has leído? Cuéntanos' }}</h3>
                            <p v-if="!opiniones.mia" class="text-caption text-medium-emphasis mb-2">
                                Gana <strong>30 puntos</strong> con tu primera reseña de este libro (mínimo 20 caracteres).
                            </p>
                            <Estrellas v-model="formResena.puntuacion" editable :tam="30" class="my-2" />
                            <v-text-field v-model="formResena.titulo" label="Título (opcional)" density="comfortable" variant="outlined" rounded="lg" hide-details class="mb-3" />
                            <v-textarea
                                v-model="formResena.texto"
                                label="¿Qué te pareció?"
                                variant="outlined"
                                rounded="lg"
                                rows="3"
                                auto-grow
                                counter="2000"
                                :error-messages="erroresResena.texto"
                            />
                            <div class="d-flex flex-wrap ga-2">
                                <v-btn color="primary" rounded="pill" :loading="enviando" :disabled="!formResena.puntuacion" @click="enviarResena">
                                    {{ opiniones.mia ? 'Actualizar reseña' : 'Publicar reseña' }}
                                </v-btn>
                                <v-btn v-if="opiniones.mia" variant="text" color="error" rounded="pill" @click="borrarResena">Eliminar</v-btn>
                            </div>
                        </template>
                        <template v-else>
                            <h3 class="font-display text-h6">¿Lo has leído?</h3>
                            <p class="text-body-2 text-medium-emphasis mt-1 mb-3">Entra en tu cuenta para dejar tu opinión y ganar puntos.</p>
                            <v-btn :to="{ name: 'acceso', query: { redirect: `${route.path}#resenas` } }" color="primary" variant="tonal" rounded="pill">
                                Entrar para opinar
                            </v-btn>
                        </template>
                    </div>
                </aside>

                <div class="resenas__lista">
                    <article v-for="(r, i) in opiniones.resenas" :key="r.id" class="resena" :class="{ 'resena--mia': r.es_mia }" v-revelar="i * 60">
                        <header>
                            <span class="resena__avatar">{{ r.autor.charAt(0) }}</span>
                            <div>
                                <strong>{{ r.autor }}</strong>
                                <span v-if="r.es_mia" class="resena__tuya">tú</span>
                                <span class="d-block text-caption text-medium-emphasis">{{ fechaRelativa(r.created_at) }}</span>
                            </div>
                            <Estrellas :valor="r.puntuacion" :tam="15" class="ml-auto" />
                        </header>
                        <h4 v-if="r.titulo" class="font-display">{{ r.titulo }}</h4>
                        <p v-if="r.texto">{{ r.texto }}</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- Autor -->
        <section v-if="libro?.autor" class="contenedor bloque">
            <div class="autor" v-revelar>
                <span class="autor__avatar font-display">{{ iniciales(libro.autor.nombre) }}</span>
                <div>
                    <span class="eyebrow">Sobre el autor</span>
                    <h2 class="font-display autor__nombre">{{ libro.autor.nombre }}</h2>
                    <p class="text-medium-emphasis">
                        <template v-if="libro.autor.nacionalidad">{{ libro.autor.nacionalidad }}</template>
                        <template v-if="libro.autor.fecha_nacimiento"> · Nacido en {{ libro.autor.fecha_nacimiento.slice(0, 4) }}</template>
                    </p>
                    <p v-if="libro.autor.biografia" class="mt-3">{{ libro.autor.biografia }}</p>
                </div>
            </div>
        </section>

        <section v-if="delAutor.length" class="contenedor bloque">
            <h2 class="bloque__titulo font-display" v-revelar>Más de {{ libro.autor.nombre }}</h2>
            <div class="rejilla">
                <LibroCard v-for="(l, i) in delAutor" :key="l.id" v-revelar="i * 60" :libro="l" />
            </div>
        </section>

        <section v-if="relacionados.length" class="contenedor bloque">
            <h2 class="bloque__titulo font-display" v-revelar>Quienes lo compraron también leen</h2>
            <div class="rejilla">
                <LibroCard v-for="(l, i) in relacionados" :key="l.id" v-revelar="i * 60" :libro="l" />
            </div>
        </section>
    </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import http, { erroresValidacion, mensajeError } from '@/api/http';
import sitio from '@/config/sitio';
import vRevelar from '@/directives/revelar';
import { iconoCategoria } from '@/utils/categorias';
import { dinero } from '@/utils/moneda';
import { useCarritoStore } from '@/stores/carrito';
import { useSocioStore } from '@/stores/socio';
import { useNotifyStore } from '@/stores/notify';
import LibroCard from '@/components/publico/LibroCard.vue';
import LibroPortada from '@/components/publico/LibroPortada.vue';
import PrecioLibro from '@/components/publico/PrecioLibro.vue';
import Estrellas from '@/components/publico/Estrellas.vue';

const route = useRoute();
const router = useRouter();
const carrito = useCarritoStore();
const socio = useSocioStore();
const notify = useNotifyStore();

const libro = ref(null);
const delAutor = ref([]);
const relacionados = ref([]);
const noEncontrado = ref(false);
const cantidad = ref(1);

const maxCantidad = computed(() => Math.max(1, Math.min(10, (libro.value?.stock ?? 1) - carrito.cantidadDe(libro.value?.id))));
const favorito = computed(() => libro.value && socio.esFavorito(libro.value.id));
const tonoStock = computed(() => (libro.value.stock < 1 ? 'agotado' : libro.value.stock <= 3 ? 'pocos' : 'ok'));

const datos = computed(() => [
    { etiqueta: 'Editorial', valor: libro.value.editorial },
    { etiqueta: 'Año', valor: libro.value.anio_publicacion },
    { etiqueta: 'Páginas', valor: libro.value.paginas },
    { etiqueta: 'ISBN', valor: libro.value.isbn },
]);

const fondo = computed(() => ({
    background: `radial-gradient(800px 400px at 15% 20%, rgba(var(--v-theme-${libro.value?.es_libro_del_dia ? 'secondary' : 'primary'}), 0.16), transparent 65%)`,
}));

function iniciales(nombre) {
    return nombre
        .split(' ')
        .filter((p) => p.length > 2 || p === p.toUpperCase())
        .map((p) => p[0])
        .slice(0, 2)
        .join('');
}

function fechaRelativa(iso) {
    const dias = Math.round((Date.now() - new Date(iso).getTime()) / 86400000);
    if (dias <= 0) return 'Hoy';
    if (dias === 1) return 'Ayer';
    if (dias < 30) return `Hace ${dias} días`;
    return new Date(iso).toLocaleDateString(sitio.locale, { day: 'numeric', month: 'long', year: 'numeric' });
}

function anadir() {
    carrito.agregar(libro.value, cantidad.value);
    cantidad.value = 1;
}

async function alternarFavorito() {
    if (!socio.autenticado) {
        notify.mostrar('Entra en tu cuenta para guardar favoritos.', 'info');
        router.push({ name: 'acceso', query: { redirect: route.fullPath } });
        return;
    }
    notify.exito(await socio.alternarFavorito(libro.value.id));
}

// ---- Reseñas ----
const opiniones = ref({ media: null, total: 0, reparto: {}, resenas: [], mia: null });
const formResena = reactive({ puntuacion: 0, titulo: '', texto: '' });
const erroresResena = ref({});
const enviando = ref(false);

async function cargarResenas(id) {
    const { data } = await http.get(`/publico/libros/${id}/resenas`);
    opiniones.value = data;
    Object.assign(formResena, { puntuacion: data.mia?.puntuacion ?? 0, titulo: data.mia?.titulo ?? '', texto: data.mia?.texto ?? '' });
}

async function enviarResena() {
    enviando.value = true;
    erroresResena.value = {};
    try {
        const { data } = await http.post(`/portal/libros/${libro.value.id}/resena`, formResena);
        notify.exito(data.message);
        if (data.puntos_ganados) socio.fijarPuntos((socio.socio?.puntos ?? 0) + data.puntos_ganados);
        await cargarResenas(libro.value.id);
    } catch (e) {
        erroresResena.value = erroresValidacion(e);
        if (!Object.keys(erroresResena.value).length) notify.error(mensajeError(e, 'No se pudo publicar la reseña.'));
    } finally {
        enviando.value = false;
    }
}

async function borrarResena() {
    if (!window.confirm('¿Eliminar tu reseña?')) return;
    await http.delete(`/portal/libros/${libro.value.id}/resena`);
    notify.exito('Reseña eliminada.');
    await cargarResenas(libro.value.id);
}

async function cargar(id) {
    libro.value = null;
    noEncontrado.value = false;
    delAutor.value = [];
    relacionados.value = [];
    cantidad.value = 1;

    try {
        const { data } = await http.get(`/publico/libros/${id}`);
        libro.value = data.libro;
        delAutor.value = data.del_autor;
        relacionados.value = data.relacionados;
        document.title = `${data.libro.titulo} · ${sitio.nombre}`;
        await cargarResenas(id);
    } catch (e) {
        if (e.response?.status === 404) noEncontrado.value = true;
    }
}

watch(
    () => route.params.id,
    (id) => {
        if (id) {
            cargar(id);
            window.scrollTo({ top: 0 });
        }
    },
    { immediate: true },
);
</script>
<style scoped>
.ficha {
    position: relative;
    padding: 112px 0 40px;
}

.ficha__fondo {
    position: absolute;
    inset: 0;
    z-index: 0;
    pointer-events: none;
}

.ficha > .contenedor {
    position: relative;
}

.migas {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    font-size: 0.875rem;
    color: rgba(var(--v-theme-on-background), 0.6);
}

.migas a:hover {
    color: rgb(var(--v-theme-primary));
}

.ficha__grid {
    display: grid;
    gap: 48px;
    margin-top: 36px;
}

@media (min-width: 960px) {
    .ficha__grid {
        grid-template-columns: 340px 1fr;
        gap: 72px;
        align-items: start;
    }
}

.ficha__portada {
    position: relative;
    width: min(300px, 70vw);
    margin-inline: auto;
    transform: perspective(1200px) rotateY(8deg) rotateZ(-1deg);
    transition: transform 0.6s cubic-bezier(0.2, 0.7, 0.2, 1);
}

.ficha__portada:hover {
    transform: perspective(1200px) rotateY(0deg) rotateZ(0deg);
}

@media (min-width: 960px) {
    .ficha__portada {
        width: 100%;
        position: sticky;
        top: 100px;
    }
}

.ficha__sombra {
    position: absolute;
    left: 8%;
    right: 8%;
    bottom: -26px;
    height: 30px;
    border-radius: 50%;
    background: radial-gradient(closest-side, rgba(0, 0, 0, 0.28), transparent);
    filter: blur(6px);
    z-index: -1;
}

.etiqueta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 0.82rem;
    font-weight: 600;
    background: rgba(var(--v-theme-primary), 0.1);
    color: rgb(var(--v-theme-primary));
}

.ficha__titulo {
    margin-top: 16px;
    font-size: clamp(2.2rem, 5vw, 3.6rem);
    font-weight: 600;
    line-height: 1.04;
    letter-spacing: -0.025em;
    text-wrap: balance;
}

.ficha__autor {
    margin-top: 12px;
    font-size: 1.15rem;
}

.estado {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-top: 28px;
    padding: 16px 20px;
    border-radius: 16px;
}

.estado--ok {
    background: rgba(var(--v-theme-success), 0.1);
    color: rgb(var(--v-theme-success));
}

.estado--agotado {
    background: rgba(var(--v-theme-warning), 0.12);
    color: rgb(var(--v-theme-warning));
}

.estado__icono {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: currentColor;
}

.estado__icono .v-icon {
    color: rgb(var(--v-theme-surface));
}

.estado strong {
    color: rgb(var(--v-theme-on-surface));
}

.estado__detalle {
    font-size: 0.9rem;
    color: rgba(var(--v-theme-on-surface), 0.68);
}

.ficha__sinopsis {
    margin-top: 28px;
    font-size: 1.12rem;
    line-height: 1.75;
    color: rgba(var(--v-theme-on-background), 0.82);
}

.ficha__sinopsis::first-letter {
    float: left;
    margin: 6px 10px 0 0;
    font-family: 'Fraunces', Georgia, serif;
    font-size: 3.6rem;
    line-height: 0.8;
    font-weight: 600;
    color: rgb(var(--v-theme-primary));
}

.datos {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1px;
    margin-top: 32px;
    border-radius: 16px;
    overflow: hidden;
    background: rgba(var(--v-theme-on-surface), 0.08);
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
}

@media (min-width: 600px) {
    .datos {
        grid-template-columns: repeat(4, 1fr);
    }
}

.dato {
    padding: 16px 18px;
    background: rgb(var(--v-theme-surface));
}

.dato dt {
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: rgba(var(--v-theme-on-surface), 0.5);
}

.dato dd {
    margin-top: 4px;
    font-weight: 500;
    word-break: break-word;
}

/* Estado del socio respecto al libro */
.mio {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    margin-top: 14px;
    padding: 14px 18px;
    border-radius: 14px;
    font-size: 0.95rem;
    line-height: 1.5;
}

.mio span {
    flex: 1;
    min-width: 200px;
}

.mio--prestamo {
    background: rgba(var(--v-theme-info), 0.1);
}

.mio--prestamo .v-icon {
    color: rgb(var(--v-theme-info));
}

.mio--listo {
    background: rgba(var(--v-theme-success), 0.12);
}

.mio--listo .v-icon {
    color: rgb(var(--v-theme-success));
}

.mio--espera {
    background: rgba(var(--v-theme-secondary), 0.12);
}

.mio--espera .v-icon {
    color: rgb(var(--v-theme-secondary));
}

.mio a,
.mio__accion {
    font-weight: 600;
    color: rgb(var(--v-theme-primary));
    background: none;
    border: 0;
    cursor: pointer;
}

.reservar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px 18px;
    margin-top: 18px;
}

.reservar__nota {
    font-size: 0.9rem;
    color: rgba(var(--v-theme-on-background), 0.65);
}

.aviso {
    display: flex;
    gap: 12px;
    margin-top: 24px;
    padding: 16px 18px;
    border-radius: 14px;
    border: 1px dashed rgba(var(--v-theme-primary), 0.35);
    font-size: 0.93rem;
    line-height: 1.6;
}

.aviso a {
    color: rgb(var(--v-theme-primary));
    font-weight: 600;
}

/* Autor */
.bloque {
    padding-top: 72px;
}

.bloque__titulo {
    margin-bottom: 28px;
    font-size: clamp(1.6rem, 3vw, 2.2rem);
    font-weight: 600;
}

.autor {
    display: flex;
    gap: 24px;
    align-items: flex-start;
    padding: 32px;
    border-radius: 22px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.07);
}

.autor__avatar {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 72px;
    height: 72px;
    border-radius: 50%;
    font-size: 1.6rem;
    font-weight: 600;
    background: rgb(var(--v-theme-secondary));
    color: #1d1d1d;
}

.autor__nombre {
    margin-top: 4px;
    font-size: 1.7rem;
    font-weight: 600;
}

.rejilla {
    display: grid;
    gap: 36px 24px;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
}

@media (min-width: 600px) {
    .rejilla {
        grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
    }
}

.vacio {
    padding: 96px 0;
    text-align: center;
}

/* Esqueletos */
.esqueleto {
    aspect-ratio: 2 / 3;
    border-radius: 6px;
    background: linear-gradient(
        100deg,
        rgba(var(--v-theme-on-surface), 0.06) 30%,
        rgba(var(--v-theme-on-surface), 0.12) 50%,
        rgba(var(--v-theme-on-surface), 0.06) 70%
    );
    background-size: 300% 100%;
    animation: brillo 1.4s ease infinite;
}

.esqueleto--linea {
    aspect-ratio: auto;
    height: 18px;
    margin-bottom: 16px;
}

.esqueleto--linea.alta {
    height: 52px;
}

.esqueleto--bloque {
    aspect-ratio: auto;
    height: 160px;
    margin-top: 24px;
}

@keyframes brillo {
    to {
        background-position: -100% 0;
    }
}
</style>

<style scoped>
/* ================= Compra y reseñas ================= */
.sello-dia {
    position: absolute;
    top: 14px;
    left: -10px;
    z-index: 5;
    padding: 6px 14px;
    border-radius: 4px 999px 999px 4px;
    background: linear-gradient(120deg, #E8A93A, #C2410C);
    color: #fff;
    font-weight: 700;
    font-size: 0.85rem;
    box-shadow: 0 8px 18px -8px rgba(194, 65, 12, 0.8);
}

.valoracion {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
    font-size: 0.95rem;
}

.valoracion span {
    color: rgba(var(--v-theme-on-background), 0.6);
}

.compra {
    margin-top: 24px;
    padding: 24px;
    border-radius: 22px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    box-shadow: 0 24px 50px -36px rgba(0, 0, 0, 0.4);
}

.compra__precio {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 6px 14px;
}

.compra__nota {
    font-size: 0.85rem;
    font-weight: 600;
    color: #C2410C;
}

.compra__stock {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
    font-size: 0.92rem;
    font-weight: 600;
}

.compra__stock .punto {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: currentColor;
}

.compra__stock--ok { color: rgb(var(--v-theme-success)); }
.compra__stock--pocos { color: #C2410C; }
.compra__stock--agotado { color: rgba(var(--v-theme-on-surface), 0.55); }

.compra__stock--pocos .punto {
    animation: parpadeo 1.4s ease-in-out infinite;
}

@keyframes parpadeo {
    50% { opacity: 0.25; }
}

.compra__acciones {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-top: 18px;
}

.cantidad {
    display: inline-flex;
    align-items: center;
    height: 52px;
    border: 1px solid rgba(var(--v-theme-on-surface), 0.18);
    border-radius: 999px;
}

.cantidad button {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border: 0;
    background: none;
    color: inherit;
    cursor: pointer;
    border-radius: 50%;
}

.cantidad button:disabled {
    opacity: 0.3;
    cursor: not-allowed;
}

.cantidad span {
    min-width: 26px;
    text-align: center;
    font-weight: 700;
}

.compra__ventajas {
    list-style: none;
    margin: 18px 0 0;
    padding: 16px 0 0;
    border-top: 1px dashed rgba(var(--v-theme-on-surface), 0.12);
    display: grid;
    gap: 8px;
    font-size: 0.9rem;
    color: rgba(var(--v-theme-on-surface), 0.75);
}

.compra__ventajas li {
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Reseñas */
#resenas {
    scroll-margin-top: 90px;
}

.resenas {
    display: grid;
    gap: 40px;
}

@media (min-width: 960px) {
    .resenas {
        grid-template-columns: 360px 1fr;
        gap: 64px;
        align-items: start;
    }

    .resenas__resumen {
        position: sticky;
        top: 96px;
    }
}

.media {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-top: 14px;
}

.media__num {
    font-size: 3.6rem;
    font-weight: 600;
    line-height: 1;
}

.reparto {
    list-style: none;
    margin: 18px 0 0;
    padding: 0;
    display: grid;
    gap: 6px;
    font-size: 0.85rem;
}

.reparto li {
    display: grid;
    grid-template-columns: 34px 1fr 24px;
    align-items: center;
    gap: 10px;
}

.reparto__barra {
    height: 8px;
    border-radius: 999px;
    background: rgba(var(--v-theme-on-surface), 0.08);
    overflow: hidden;
}

.reparto__barra span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: #E8A93A;
}

.reparto__n {
    text-align: right;
    color: rgba(var(--v-theme-on-surface), 0.55);
}

.mi-resena {
    margin-top: 28px;
    padding: 22px;
    border-radius: 20px;
    background: rgba(var(--v-theme-primary), 0.06);
    border: 1px solid rgba(var(--v-theme-primary), 0.14);
}

.resenas__lista {
    display: grid;
    gap: 16px;
}

.resena {
    padding: 22px 24px;
    border-radius: 20px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.07);
}

.resena--mia {
    border-color: rgba(var(--v-theme-primary), 0.4);
}

.resena header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 10px;
}

.resena__avatar {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(var(--v-theme-secondary), 0.2);
    color: rgb(var(--v-theme-secondary));
    font-weight: 700;
}

.resena__tuya {
    margin-left: 6px;
    padding: 1px 8px;
    border-radius: 999px;
    background: rgba(var(--v-theme-primary), 0.12);
    color: rgb(var(--v-theme-primary));
    font-size: 0.72rem;
    font-weight: 700;
}

.resena h4 {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 4px;
}

.resena p {
    line-height: 1.65;
    color: rgba(var(--v-theme-on-surface), 0.8);
}

@media (prefers-reduced-motion: reduce) {
    .compra__stock--pocos .punto {
        animation: none;
    }
}
</style>
