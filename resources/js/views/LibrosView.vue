<template>
    <CrudPage
        titulo="Libros"
        entidad="libro"
        endpoint="/libros"
        :cabeceras="cabeceras"
        :campos="campos"
        :valores-por-defecto="{ stock: 10, precio: null }"
        :parametros="filtros"
        ancho-formulario="760"
        @abierto="reiniciarIsbn"
    >
        <template #filtros>
            <v-autocomplete
                v-model="filtros.categoria_id"
                :items="categorias"
                label="Categoría"
                density="compact"
                hide-details
                clearable
                style="max-width: 260px; min-width: 200px"
            />
            <v-switch
                v-model="filtros.solo_disponibles"
                label="Solo con stock"
                color="primary"
                density="compact"
                hide-details
                inset
                :true-value="1"
                :false-value="undefined"
            />
        </template>

        <!-- Autocompletar con los datos públicos del ISBN -->
        <template #formulario-antes="{ formulario, editando, limpiarError }">
            <div class="isbn mb-5">
                <div class="d-flex flex-wrap align-center ga-3">
                    <v-icon icon="mdi-barcode-scan" color="primary" />
                    <div class="flex-grow-1" style="min-width: 200px">
                        <div class="text-subtitle-2">{{ editando ? 'Completar con el ISBN' : 'Rellenar automáticamente' }}</div>
                        <div class="text-caption text-medium-emphasis">
                            Escribe o escanea el ISBN y traemos título, autor, editorial, sinopsis y portada.
                        </div>
                    </div>
                </div>
                <div class="d-flex ga-2 mt-3">
                    <v-text-field
                        v-model="isbnBuscado"
                        placeholder="978…"
                        density="compact"
                        hide-details
                        variant="outlined"
                        bg-color="surface"
                        @keydown.enter.prevent="buscarIsbn(formulario, editando, limpiarError)"
                    />
                    <v-btn color="primary" variant="flat" :loading="buscandoIsbn" height="40" @click="buscarIsbn(formulario, editando, limpiarError)">
                        Buscar
                    </v-btn>
                </div>

                <v-alert v-if="isbnMensaje" :type="isbnMensaje.tipo" variant="tonal" density="compact" class="mt-3" rounded="lg">
                    {{ isbnMensaje.texto }}
                </v-alert>

                <div v-if="autorNuevo" class="d-flex flex-wrap align-center ga-2 mt-3 text-body-2">
                    <v-icon icon="mdi-feather" size="18" />
                    El autor «{{ autorNuevo }}» no está registrado.
                    <v-btn size="small" variant="tonal" color="primary" :loading="creandoAutor" @click="crearAutor(formulario, limpiarError)">
                        Crearlo y asignarlo
                    </v-btn>
                </div>
            </div>
        </template>

        <template #item.titulo="{ item }">
            <div class="py-2">
                <div class="font-weight-medium">{{ item.titulo }}</div>
                <div class="text-caption text-medium-emphasis">ISBN {{ item.isbn }}</div>
            </div>
        </template>

        <template #item.precio="{ item }">
            <div class="text-no-wrap">
                <template v-if="item.precio_final < item.precio">
                    <s class="text-caption text-medium-emphasis mr-1">{{ dinero(item.precio) }}</s>
                    <strong class="text-deep-orange-darken-2">{{ dinero(item.precio_final) }}</strong>
                    <v-icon v-if="item.es_libro_del_dia" icon="mdi-lightning-bolt" size="16" color="amber-darken-2" title="Libro del día" />
                </template>
                <strong v-else>{{ dinero(item.precio) }}</strong>
            </div>
        </template>

        <template #item.stock="{ item }">
            <v-chip size="small" :color="item.stock === 0 ? 'error' : item.stock <= 3 ? 'warning' : 'success'" variant="tonal">
                {{ item.stock === 0 ? 'Agotado' : item.stock }}
            </v-chip>
        </template>
    </CrudPage>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import http, { mensajeError } from '@/api/http';
import CrudPage from '@/components/CrudPage.vue';
import { useNotifyStore } from '@/stores/notify';
import { dinero } from '@/utils/moneda';
import { opciones } from '@/utils/formato';

const notify = useNotifyStore();
const autores = ref([]);
const categorias = ref([]);
const filtros = reactive({ categoria_id: undefined, solo_disponibles: undefined });

const cabeceras = [
    { title: 'Título', key: 'titulo' },
    { title: 'Autor', key: 'autor.nombre', sortable: false },
    { title: 'Categoría', key: 'categoria.nombre', sortable: false },
    { title: 'Precio', key: 'precio', align: 'end' },
    { title: 'Stock', key: 'stock', align: 'center' },
];

const campos = computed(() => [
    { key: 'titulo', label: 'Título', requerido: true, cols: 8 },
    { key: 'isbn', label: 'ISBN', requerido: true, cols: 4 },
    { key: 'autor_id', label: 'Autor', type: 'select', items: autores.value, requerido: true, cols: 6, icon: 'mdi-feather' },
    { key: 'categoria_id', label: 'Categoría', type: 'select', items: categorias.value, requerido: true, cols: 6, icon: 'mdi-shape-outline' },
    { key: 'editorial', label: 'Editorial', cols: 6 },
    { key: 'anio_publicacion', label: 'Año de publicación', type: 'number', cols: 3 },
    { key: 'paginas', label: 'Páginas', type: 'number', cols: 3 },
    { key: 'precio', label: 'Precio', type: 'number', requerido: true, cols: 4, icon: 'mdi-currency-usd' },
    {
        key: 'precio_oferta', label: 'Precio de oferta', type: 'number', cols: 4, icon: 'mdi-tag-outline',
        hint: 'Opcional. Debe ser menor que el precio.',
    },
    { key: 'stock', label: 'Stock', type: 'number', requerido: true, cols: 4, icon: 'mdi-package-variant' },
    {
        key: 'portada_url', label: 'URL de la portada', cols: 6, icon: 'mdi-image-outline',
        hint: 'Opcional. Si se deja vacía, la web genera una portada.',
    },
    { key: 'sinopsis', label: 'Sinopsis (se muestra en la web)', type: 'textarea' },
    {
        key: 'primera_frase', label: 'Primera frase del libro (juego «Primeras líneas»)', type: 'textarea',
        hint: 'Opcional. Si la rellenas, el libro aparece en el juego. Nunca se muestra en la ficha.',
    },
]);

// ---- Búsqueda por ISBN ----
const isbnBuscado = ref('');
const buscandoIsbn = ref(false);
const isbnMensaje = ref(null);
const autorNuevo = ref('');
const creandoAutor = ref(false);

function reiniciarIsbn() {
    isbnBuscado.value = '';
    isbnMensaje.value = null;
    autorNuevo.value = '';
}

async function buscarIsbn(formulario, editando, limpiarError) {
    const isbn = (isbnBuscado.value || formulario.isbn || '').trim();
    if (!isbn) {
        isbnMensaje.value = { tipo: 'warning', texto: 'Escribe un ISBN para buscar.' };
        return;
    }

    buscandoIsbn.value = true;
    isbnMensaje.value = null;
    autorNuevo.value = '';

    try {
        const { data } = await http.get(`/isbn/${encodeURIComponent(isbn)}`);

        // Al crear se rellena todo; al editar solo lo que esté vacío
        const asignar = (campo, valor) => {
            if (valor === null || valor === undefined || valor === '') return;
            if (editando && formulario[campo]) return;
            formulario[campo] = valor;
            limpiarError(campo);
        };

        asignar('isbn', data.isbn);
        asignar('titulo', data.titulo);
        asignar('editorial', data.editorial);
        asignar('anio_publicacion', data.anio_publicacion);
        asignar('sinopsis', data.sinopsis);
        asignar('portada_url', data.portada_url);
        if (data.autor_id) asignar('autor_id', data.autor_id);
        else if (data.autor_nombre && !formulario.autor_id) autorNuevo.value = data.autor_nombre;

        const faltan = [!data.sinopsis && 'sinopsis', !data.portada_url && 'portada'].filter(Boolean);
        isbnMensaje.value = data.ya_existe && !editando
            ? { tipo: 'warning', texto: 'Este ISBN ya está en el catálogo. Si es otro ejemplar, edite el libro existente y aumente los ejemplares.' }
            : {
                tipo: 'success',
                texto: `Datos importados de ${data.fuente}.${faltan.length ? ` Sin ${faltan.join(' ni ')}: complétalo a mano si quieres.` : ''} Elige la categoría y revisa antes de guardar.`,
            };
    } catch (e) {
        isbnMensaje.value = { tipo: e.response?.status === 404 ? 'info' : 'error', texto: mensajeError(e, 'No se pudo consultar el ISBN.') };
    } finally {
        buscandoIsbn.value = false;
    }
}

async function crearAutor(formulario, limpiarError) {
    creandoAutor.value = true;
    try {
        const { data } = await http.post('/autores', { nombre: autorNuevo.value });
        autores.value = [...autores.value, { title: data.nombre, value: data.id }]
            .sort((a, b) => a.title.localeCompare(b.title, 'es'));
        formulario.autor_id = data.id;
        limpiarError('autor_id');
        notify.exito(`Autor «${data.nombre}» creado.`);
        autorNuevo.value = '';
    } catch (e) {
        notify.error(mensajeError(e, 'No se pudo crear el autor.'));
    } finally {
        creandoAutor.value = false;
    }
}

onMounted(async () => {
    const [a, c] = await Promise.all([
        http.get('/autores', { params: { per_page: -1, sort_by: 'nombre' } }),
        http.get('/categorias', { params: { per_page: -1, sort_by: 'nombre' } }),
    ]);
    autores.value = opciones(a.data.data, 'nombre');
    categorias.value = opciones(c.data.data, 'nombre');
});
</script>

<style scoped>
.isbn {
    padding: 14px 16px;
    border-radius: 12px;
    background: rgba(var(--v-theme-primary), 0.06);
    border: 1px dashed rgba(var(--v-theme-primary), 0.3);
}
</style>
