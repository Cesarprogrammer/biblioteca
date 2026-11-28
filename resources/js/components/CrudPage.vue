<template>
    <v-card rounded="lg" border flat>
        <v-card-title class="d-flex flex-wrap align-center ga-3 pa-4">
            <span class="text-h6">{{ titulo }}</span>
            <v-spacer />
            <v-text-field
                v-model="busqueda"
                placeholder="Buscar…"
                prepend-inner-icon="mdi-magnify"
                density="compact"
                hide-details
                clearable
                class="buscador"
            />
            <v-btn v-if="puedeCrear" color="primary" prepend-icon="mdi-plus" @click="abrirFormulario()">
                {{ textoNuevo || `Nuevo ${entidad}` }}
            </v-btn>
        </v-card-title>

        <div v-if="$slots.filtros" class="px-4 pb-3 d-flex flex-wrap align-center ga-3">
            <slot name="filtros" />
        </div>

        <v-divider />

        <v-data-table-server
            v-model:page="pagina"
            v-model:items-per-page="porPagina"
            :headers="cabecerasFinales"
            :items="items"
            :items-length="total"
            :loading="cargando"
            :search="busquedaAplicada"
            loading-text="Cargando…"
            no-data-text="No hay registros"
            hover
            @update:options="cargar"
        >
            <template v-for="nombre in slotsDeTabla" #[nombre]="scope">
                <slot :name="nombre" v-bind="scope" />
            </template>

            <template #item.acciones="{ item }">
                <div class="d-flex justify-end ga-1">
                    <slot name="acciones" :item="item" />
                    <v-btn
                        v-if="puedeEditar"
                        icon="mdi-pencil-outline"
                        size="small"
                        variant="text"
                        title="Editar"
                        @click="abrirFormulario(item)"
                    />
                    <v-btn
                        v-if="puedeEliminar"
                        icon="mdi-delete-outline"
                        size="small"
                        variant="text"
                        color="error"
                        title="Eliminar"
                        @click="eliminar(item)"
                    />
                </div>
            </template>
        </v-data-table-server>
    </v-card>

    <!-- Formulario de alta / edición -->
    <v-dialog v-model="dialogo" :max-width="anchoFormulario" persistent scrollable>
        <v-card rounded="lg">
            <v-card-title class="pt-4 px-6">
                {{ editandoId ? `Editar ${entidad}` : textoNuevo || `Nuevo ${entidad}` }}
            </v-card-title>
            <v-divider />
            <v-card-text class="px-6 pt-5">
                <v-form ref="form" @submit.prevent="guardar">
                    <!-- Contenido extra (p. ej. autocompletar por ISBN); recibe el formulario para modificarlo -->
                    <slot name="formulario-antes" :formulario="formulario" :editando="!!editandoId" :limpiar-error="limpiarError" />
                    <v-row dense>
                        <v-col v-for="c in camposVisibles" :key="c.key" cols="12" :md="c.cols ?? 12">
                            <v-autocomplete
                                v-if="c.type === 'select'"
                                v-model="formulario[c.key]"
                                :items="c.items ?? []"
                                :label="etiqueta(c)"
                                :rules="reglas(c)"
                                :error-messages="errores[c.key]"
                                :prepend-inner-icon="c.icon"
                                :hint="c.hint"
                                persistent-hint
                                no-data-text="Sin resultados"
                                @update:model-value="limpiarError(c.key)"
                            />
                            <v-textarea
                                v-else-if="c.type === 'textarea'"
                                v-model="formulario[c.key]"
                                :label="etiqueta(c)"
                                :rules="reglas(c)"
                                :error-messages="errores[c.key]"
                                rows="3"
                                auto-grow
                                :hint="c.hint"
                                :persistent-hint="!!c.hint"
                                @update:model-value="limpiarError(c.key)"
                            />
                            <v-switch
                                v-else-if="c.type === 'switch'"
                                v-model="formulario[c.key]"
                                :label="c.label"
                                :error-messages="errores[c.key]"
                                color="primary"
                                inset
                                hide-details="auto"
                            />
                            <v-text-field
                                v-else
                                v-model="formulario[c.key]"
                                :type="c.type ?? 'text'"
                                :label="etiqueta(c)"
                                :rules="reglas(c)"
                                :error-messages="errores[c.key]"
                                :prepend-inner-icon="c.icon"
                                :hint="editandoId ? c.hintEditar ?? c.hint : c.hint"
                                :persistent-hint="!!(editandoId ? c.hintEditar ?? c.hint : c.hint)"
                                :autocomplete="c.type === 'password' ? 'new-password' : undefined"
                                @update:model-value="limpiarError(c.key)"
                            />
                        </v-col>
                    </v-row>
                    <button type="submit" hidden />
                </v-form>
            </v-card-text>
            <v-divider />
            <v-card-actions class="px-6 py-3">
                <v-spacer />
                <v-btn variant="text" :disabled="guardando" @click="dialogo = false">Cancelar</v-btn>
                <v-btn color="primary" variant="flat" :loading="guardando" @click="guardar">Guardar</v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>

    <ConfirmDialog ref="confirmacion" />
</template>

<script setup>
import { computed, nextTick, ref, useSlots, watch } from 'vue';
import http, { erroresValidacion, mensajeError } from '@/api/http';
import { useNotifyStore } from '@/stores/notify';
import ConfirmDialog from './ConfirmDialog.vue';

const props = defineProps({
    titulo: { type: String, required: true },
    /** Nombre singular en minúsculas: "libro", "autor"… */
    entidad: { type: String, required: true },
    endpoint: { type: String, required: true },
    cabeceras: { type: Array, required: true },
    /**
     * Campos del formulario:
     * { key, label, type: text|email|number|date|password|textarea|select|switch,
     *   cols, items, requerido: true|'crear', icon, hint, hintEditar, soloCrear }
     */
    campos: { type: Array, default: () => [] },
    valoresPorDefecto: { type: [Object, Function], default: () => ({}) },
    /** Filtros adicionales enviados a la API (reactivos). */
    parametros: { type: Object, default: () => ({}) },
    nombreItem: { type: Function, default: (item) => item.nombre ?? item.titulo ?? item.name ?? `#${item.id}` },
    textoNuevo: { type: String, default: '' },
    puedeCrear: { type: Boolean, default: true },
    puedeEditar: { type: Boolean, default: true },
    puedeEliminar: { type: Boolean, default: true },
    anchoFormulario: { type: [Number, String], default: 640 },
});

const emit = defineEmits(['guardado', 'eliminado', 'abierto']);

const slots = useSlots();
const notify = useNotifyStore();

// ---- Listado ----
const items = ref([]);
const total = ref(0);
const cargando = ref(false);
const pagina = ref(1);
const porPagina = ref(10);
const busqueda = ref('');
const busquedaAplicada = ref('');
let ultimasOpciones = null;
let temporizador = null;

const slotsDeTabla = computed(() =>
    Object.keys(slots).filter((n) => (n.startsWith('item.') && n !== 'item.acciones') || n.startsWith('header.')),
);

const hayAcciones = computed(() => props.puedeEditar || props.puedeEliminar || !!slots.acciones);

const cabecerasFinales = computed(() =>
    hayAcciones.value
        ? [...props.cabeceras, { title: 'Acciones', key: 'acciones', sortable: false, align: 'end', width: 1, nowrap: true }]
        : props.cabeceras,
);

watch(busqueda, (valor) => {
    clearTimeout(temporizador);
    temporizador = setTimeout(() => {
        busquedaAplicada.value = (valor ?? '').trim();
    }, 350);
});

watch(
    () => props.parametros,
    () => {
        if (pagina.value !== 1) {
            pagina.value = 1; // dispara update:options
        } else {
            recargar();
        }
    },
    { deep: true },
);

let peticionActual = 0;

async function cargar(opciones) {
    ultimasOpciones = opciones;
    const { page, itemsPerPage, sortBy } = opciones;
    const id = ++peticionActual;
    cargando.value = true;

    try {
        const { data } = await http.get(props.endpoint, {
            params: {
                page,
                per_page: itemsPerPage,
                search: busquedaAplicada.value || undefined,
                sort_by: sortBy?.[0]?.key,
                sort_dir: sortBy?.[0]?.order,
                ...props.parametros,
            },
        });
        if (id !== peticionActual) return; // respuesta obsoleta
        items.value = data.data;
        total.value = data.total;
    } catch (e) {
        if (id === peticionActual) notify.error(mensajeError(e, 'No se pudo cargar el listado.'));
    } finally {
        if (id === peticionActual) cargando.value = false;
    }
}

function recargar() {
    if (ultimasOpciones) {
        cargar({ ...ultimasOpciones, page: pagina.value });
    }
}

// ---- Formulario ----
const dialogo = ref(false);
const form = ref(null);
const formulario = ref({});
const editandoId = ref(null);
const errores = ref({});
const guardando = ref(false);

const camposVisibles = computed(() => props.campos.filter((c) => !(c.soloCrear && editandoId.value)));

function etiqueta(c) {
    return esRequerido(c) ? `${c.label} *` : c.label;
}

function esRequerido(c) {
    return c.requerido === true || (c.requerido === 'crear' && !editandoId.value);
}

function reglas(c) {
    const lista = [];
    if (esRequerido(c)) {
        lista.push((v) => (v !== null && v !== undefined && String(v).trim() !== '') || 'Campo obligatorio');
    }
    if (c.type === 'email') {
        lista.push((v) => !v || /.+@.+\..+/.test(v) || 'Correo no válido');
    }
    return lista.concat(c.reglas ?? []);
}

function limpiarError(key) {
    if (errores.value[key]) {
        const { [key]: _, ...resto } = errores.value;
        errores.value = resto;
    }
}

function abrirFormulario(item = null) {
    const base = typeof props.valoresPorDefecto === 'function' ? props.valoresPorDefecto() : { ...props.valoresPorDefecto };
    const datos = { ...base };

    if (item) {
        for (const c of props.campos) {
            if (c.soloCrear) continue;
            datos[c.key] = c.type === 'password' ? '' : item[c.key] ?? base[c.key] ?? null;
        }
    }

    formulario.value = datos;
    editandoId.value = item?.id ?? null;
    errores.value = {};
    dialogo.value = true;
    emit('abierto', item);
    nextTick(() => form.value?.resetValidation());
}

async function guardar() {
    const { valid } = await form.value.validate();
    if (!valid) return;

    guardando.value = true;
    errores.value = {};

    try {
        const { data } = editandoId.value
            ? await http.put(`${props.endpoint}/${editandoId.value}`, formulario.value)
            : await http.post(props.endpoint, formulario.value);

        notify.exito(editandoId.value ? 'Cambios guardados.' : `${capitalizar(props.entidad)} creado correctamente.`);
        dialogo.value = false;
        emit('guardado', data);
        recargar();
    } catch (e) {
        errores.value = erroresValidacion(e);
        if (!Object.keys(errores.value).length) {
            notify.error(mensajeError(e, 'No se pudo guardar.'));
        } else {
            const sinCampo = Object.keys(errores.value).filter((k) => !camposVisibles.value.some((c) => c.key === k));
            if (sinCampo.length) notify.error(errores.value[sinCampo[0]][0]);
        }
    } finally {
        guardando.value = false;
    }
}

// ---- Eliminación ----
const confirmacion = ref(null);

async function eliminar(item) {
    const ok = await confirmacion.value.abrir({
        titulo: `Eliminar ${props.entidad}`,
        mensaje: `¿Desea eliminar «${props.nombreItem(item)}»? Esta acción no se puede deshacer.`,
        textoConfirmar: 'Eliminar',
        color: 'error',
        icono: 'mdi-delete-alert-outline',
    });
    if (!ok) return;

    try {
        await http.delete(`${props.endpoint}/${item.id}`);
        notify.exito(`${capitalizar(props.entidad)} eliminado.`);
        emit('eliminado', item);
        if (items.value.length === 1 && pagina.value > 1) {
            pagina.value -= 1;
        } else {
            recargar();
        }
    } catch (e) {
        notify.error(mensajeError(e, 'No se pudo eliminar.'));
    }
}

function capitalizar(texto) {
    return texto.charAt(0).toUpperCase() + texto.slice(1);
}

defineExpose({ recargar, abrirFormulario, confirmar: (o) => confirmacion.value.abrir(o) });
</script>

<style scoped>
.buscador {
    max-width: 320px;
    min-width: 200px;
}
</style>
