<template>
    <div>
        <section class="cabecera">
            <div class="contenedor">
                <span class="eyebrow">Catálogo</span>
                <h1 class="cabecera__titulo font-display">
                    {{ categoriaActual ? categoriaActual.nombre : filtros.ofertas ? 'Ofertas' : 'Todos los libros' }}
                </h1>
                <p class="cabecera__bajada">
                    {{ categoriaActual?.descripcion || (filtros.ofertas ? 'Grandes historias a precios pequeños. ¡Aprovecha antes de que se agoten!' : 'Encuentra tu próxima lectura entre todos nuestros títulos.') }}
                </p>

                <form class="buscador" role="search" @submit.prevent="aplicarBusqueda">
                    <v-icon icon="mdi-magnify" class="buscador__icono" />
                    <input
                        v-model="termino"
                        type="search"
                        class="buscador__input"
                        placeholder="Título, autor, editorial o ISBN…"
                        aria-label="Buscar en el catálogo"
                    />
                    <v-btn v-if="termino" icon="mdi-close" variant="text" size="small" aria-label="Limpiar" @click="limpiarBusqueda" />
                    <v-btn type="submit" color="primary" rounded="pill">Buscar</v-btn>
                </form>
            </div>
        </section>

        <section class="contenedor cuerpo">
            <!-- Filtros -->
            <aside class="filtros">
                <div class="filtros__bloque">
                    <h2 class="filtros__titulo">Categorías</h2>
                    <button class="filtro" :class="{ activo: !filtros.categoria }" @click="actualizar({ categoria: undefined })">
                        <v-icon icon="mdi-view-grid-outline" size="18" />
                        <span>Todas</span>
                    </button>
                    <button
                        v-for="c in categorias"
                        :key="c.id"
                        class="filtro"
                        :class="{ activo: filtros.categoria === c.id }"
                        @click="actualizar({ categoria: c.id })"
                    >
                        <v-icon :icon="iconoCategoria(c.nombre)" size="18" />
                        <span>{{ c.nombre }}</span>
                        <span class="filtro__cuenta">{{ c.libros_count }}</span>
                    </button>
                </div>

                <div class="filtros__bloque">
                    <h2 class="filtros__titulo">Filtrar</h2>
                    <v-switch
                        :model-value="filtros.ofertas"
                        label="🔥 Solo ofertas"
                        color="deep-orange-darken-2"
                        density="compact"
                        hide-details
                        inset
                        @update:model-value="(v) => actualizar({ ofertas: v ? 1 : undefined })"
                    />
                    <v-switch
                        :model-value="filtros.disponibles"
                        label="Solo en stock"
                        color="primary"
                        density="compact"
                        hide-details
                        inset
                        @update:model-value="(v) => actualizar({ disponibles: v ? 1 : undefined })"
                    />
                </div>
            </aside>

            <!-- Resultados -->
            <div class="resultados">
                <div class="resultados__barra">
                    <p class="text-medium-emphasis">
                        <template v-if="!cargando">
                            <strong class="text-high-emphasis">{{ total }}</strong>
                            {{ total === 1 ? 'resultado' : 'resultados' }}
                            <template v-if="filtros.q"> para «{{ filtros.q }}»</template>
                        </template>
                        <template v-else>Buscando…</template>
                    </p>
                    <v-select
                        :model-value="filtros.orden"
                        :items="ordenes"
                        label="Ordenar por"
                        density="compact"
                        hide-details
                        variant="outlined"
                        rounded="lg"
                        class="resultados__orden"
                        @update:model-value="(v) => actualizar({ orden: v === 'titulo' ? undefined : v })"
                    />
                </div>

                <div v-if="cargando" class="rejilla">
                    <div v-for="n in 8" :key="n">
                        <div class="esqueleto" />
                        <div class="esqueleto esqueleto--linea" />
                        <div class="esqueleto esqueleto--linea corta" />
                    </div>
                </div>

                <div v-else-if="libros.length" class="rejilla">
                    <LibroCard v-for="(libro, i) in libros" :key="libro.id" v-revelar="(i % 4) * 60" :libro="libro" />
                </div>

                <div v-else class="vacio">
                    <span class="vacio__icono"><v-icon icon="mdi-book-search-outline" size="40" /></span>
                    <h3 class="font-display text-h5 mt-4">No encontramos ese libro</h3>
                    <p class="text-medium-emphasis mt-2">Prueba con otras palabras o quita algún filtro.</p>
                    <v-btn class="mt-6" variant="tonal" color="primary" rounded="pill" @click="limpiarTodo">Ver todo el catálogo</v-btn>
                </div>

                <div v-if="paginas > 1" class="d-flex justify-center mt-12">
                    <v-pagination
                        :model-value="filtros.page"
                        :length="paginas"
                        :total-visible="5"
                        rounded="circle"
                        active-color="primary"
                        @update:model-value="(p) => actualizar({ page: p }, false)"
                    />
                </div>
            </div>
        </section>
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import http from '@/api/http';
import vRevelar from '@/directives/revelar';
import { iconoCategoria } from '@/utils/categorias';
import LibroCard from '@/components/publico/LibroCard.vue';

const route = useRoute();
const router = useRouter();

const libros = ref([]);
const categorias = ref([]);
const total = ref(0);
const paginas = ref(1);
const cargando = ref(true);
const termino = ref('');

const ordenes = [
    { title: 'Título (A–Z)', value: 'titulo' },
    { title: 'Más vendidos', value: 'vendidos' },
    { title: 'Mejor valorados', value: 'valorados' },
    { title: 'Precio: menor a mayor', value: 'precio_asc' },
    { title: 'Precio: mayor a menor', value: 'precio_desc' },
    { title: 'Novedades', value: 'novedades' },
    { title: 'Año de publicación', value: 'recientes' },
];

// Los filtros viven en la URL: se pueden compartir y el botón "atrás" funciona
const filtros = computed(() => ({
    q: route.query.q || '',
    categoria: route.query.categoria ? Number(route.query.categoria) : undefined,
    disponibles: route.query.disponibles === '1',
    ofertas: route.query.ofertas === '1',
    orden: route.query.orden || 'titulo',
    page: Number(route.query.page) || 1,
}));

const categoriaActual = computed(() => categorias.value.find((c) => c.id === filtros.value.categoria));

function actualizar(cambios, reiniciarPagina = true) {
    const query = { ...route.query, ...cambios };
    if (reiniciarPagina) delete query.page;
    for (const k of Object.keys(query)) {
        if (query[k] === undefined || query[k] === '' || query[k] === null) delete query[k];
    }
    router.push({ query });
}

function aplicarBusqueda() {
    actualizar({ q: termino.value.trim() || undefined });
}

function limpiarBusqueda() {
    termino.value = '';
    actualizar({ q: undefined });
}

function limpiarTodo() {
    termino.value = '';
    router.push({ query: {} });
}

let peticion = 0;

async function cargar() {
    const id = ++peticion;
    cargando.value = true;
    const f = filtros.value;
    termino.value = f.q;

    try {
        const { data } = await http.get('/publico/libros', {
            params: {
                q: f.q || undefined,
                categoria: f.categoria,
                disponibles: f.disponibles ? 1 : undefined,
                ofertas: f.ofertas ? 1 : undefined,
                orden: f.orden,
                page: f.page,
                per_page: 12,
            },
        });
        if (id !== peticion) return;
        libros.value = data.data;
        total.value = data.total;
        paginas.value = data.last_page;
    } finally {
        if (id === peticion) cargando.value = false;
    }
}

watch(() => route.query, (nueva, vieja) => {
    if (route.name !== 'catalogo') return;
    cargar();
    if (nueva.page !== vieja?.page) window.scrollTo({ top: 0, behavior: 'smooth' });
});

onMounted(async () => {
    cargar();
    const { data } = await http.get('/publico/categorias');
    categorias.value = data.filter((c) => c.libros_count > 0);
});
</script>

<style scoped>
.cabecera {
    padding: 128px 0 56px;
    background:
        radial-gradient(700px 360px at 90% 0%, rgba(var(--v-theme-secondary), 0.18), transparent 65%),
        radial-gradient(600px 360px at 0% 100%, rgba(var(--v-theme-primary), 0.12), transparent 60%);
    border-bottom: 1px solid rgba(var(--v-theme-on-surface), 0.06);
}

.cabecera__titulo {
    margin-top: 10px;
    font-size: clamp(2.2rem, 5vw, 3.6rem);
    font-weight: 600;
    line-height: 1.05;
}

.cabecera__bajada {
    margin-top: 12px;
    max-width: 560px;
    color: rgba(var(--v-theme-on-background), 0.65);
    font-size: 1.05rem;
}

.buscador {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 28px;
    max-width: 640px;
    padding: 6px 6px 6px 18px;
    border-radius: 999px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.1);
    box-shadow: 0 14px 32px -20px rgba(0, 0, 0, 0.35);
}

.buscador:focus-within {
    border-color: rgba(var(--v-theme-primary), 0.55);
    box-shadow: 0 0 0 4px rgba(var(--v-theme-primary), 0.12);
}

.buscador__icono {
    opacity: 0.5;
}

.buscador__input {
    flex: 1;
    min-width: 0;
    padding: 10px 4px;
    border: 0;
    outline: none;
    background: transparent;
    font-size: 1rem;
    color: rgb(var(--v-theme-on-surface));
}

.buscador__input::-webkit-search-cancel-button {
    display: none;
}

.cuerpo {
    display: grid;
    gap: 40px;
    padding-top: 40px;
}

@media (min-width: 960px) {
    .cuerpo {
        grid-template-columns: 250px 1fr;
        gap: 56px;
    }
    .filtros {
        position: sticky;
        top: 96px;
        align-self: start;
    }
}

.filtros__bloque + .filtros__bloque {
    margin-top: 32px;
}

.filtros__titulo {
    margin-bottom: 10px;
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: rgba(var(--v-theme-on-surface), 0.5);
}

.filtro {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    padding: 9px 12px;
    border-radius: 10px;
    font-size: 0.95rem;
    text-align: left;
    color: rgba(var(--v-theme-on-surface), 0.78);
    transition: all 0.15s;
}

.filtro:hover {
    background: rgba(var(--v-theme-on-surface), 0.05);
}

.filtro.activo {
    background: rgba(var(--v-theme-primary), 0.1);
    color: rgb(var(--v-theme-primary));
    font-weight: 600;
}

.filtro__cuenta {
    margin-left: auto;
    font-size: 0.78rem;
    opacity: 0.6;
}

@media (max-width: 959px) {
    .filtros__bloque:first-child {
        display: flex;
        gap: 8px;
        overflow-x: auto;
        padding-bottom: 6px;
    }
    .filtros__bloque:first-child .filtros__titulo {
        display: none;
    }
    .filtro {
        width: auto;
        flex-shrink: 0;
        border: 1px solid rgba(var(--v-theme-on-surface), 0.1);
        border-radius: 999px;
    }
    .filtro__cuenta {
        display: none;
    }
}

.resultados__barra {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 28px;
}

.resultados__orden {
    max-width: 240px;
    min-width: 200px;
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
    height: 14px;
    margin-top: 14px;
}

.esqueleto--linea.corta {
    width: 60%;
    margin-top: 8px;
}

@keyframes brillo {
    to {
        background-position: -100% 0;
    }
}

.vacio {
    padding: 72px 16px;
    text-align: center;
    border-radius: 22px;
    border: 1px dashed rgba(var(--v-theme-on-surface), 0.15);
}

.vacio__icono {
    display: inline-grid;
    place-items: center;
    width: 84px;
    height: 84px;
    border-radius: 50%;
    background: rgba(var(--v-theme-secondary), 0.15);
    color: rgb(var(--v-theme-secondary));
}
</style>
