<template>
    <CrudPage
        ref="crud"
        titulo="Préstamos"
        entidad="préstamo"
        endpoint="/prestamos"
        :cabeceras="cabeceras"
        :campos="campos"
        :valores-por-defecto="valoresPorDefecto"
        :parametros="filtros"
        :puede-editar="false"
        :puede-eliminar="false"
        ancho-formulario="680"
        @guardado="cargarOpciones"
    >
        <template #filtros>
            <v-chip-group v-model="filtros.estado" color="primary" selected-class="font-weight-bold" mandatory>
                <v-chip value="todos" filter variant="outlined">Todos</v-chip>
                <v-chip value="activo" filter variant="outlined">Activos</v-chip>
                <v-chip value="vencido" filter variant="outlined">Vencidos</v-chip>
                <v-chip value="devuelto" filter variant="outlined">Devueltos</v-chip>
            </v-chip-group>
        </template>

        <template #item.libro="{ item }">
            <div class="py-2">
                <div class="font-weight-medium">{{ item.libro?.titulo }}</div>
                <div class="text-caption text-medium-emphasis">ISBN {{ item.libro?.isbn }}</div>
            </div>
        </template>

        <template #item.socio="{ item }">
            <div>{{ item.socio?.apellido }}, {{ item.socio?.nombre }}</div>
            <div class="text-caption text-medium-emphasis">{{ item.socio?.documento }}</div>
        </template>

        <template #item.fecha_prestamo="{ value }">{{ fecha(value) }}</template>

        <template #item.fecha_devolucion_prevista="{ item }">
            <span :class="{ 'text-error font-weight-medium': item.vencido }">
                {{ fecha(item.fecha_devolucion_prevista) }}
            </span>
        </template>

        <template #item.estado="{ item }">
            <v-chip v-if="item.estado === 'devuelto'" size="small" color="success" variant="tonal">
                Devuelto {{ fecha(item.fecha_devolucion) }}
            </v-chip>
            <v-chip v-else-if="item.vencido" size="small" color="error" variant="tonal" prepend-icon="mdi-alert">
                Vencido
            </v-chip>
            <v-chip v-else size="small" color="info" variant="tonal">Activo</v-chip>
        </template>

        <template #acciones="{ item }">
            <v-btn
                v-if="item.estado === 'activo'"
                size="small"
                color="primary"
                variant="tonal"
                prepend-icon="mdi-keyboard-return"
                @click="devolver(item)"
            >
                Devolver
            </v-btn>
        </template>
    </CrudPage>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import http, { mensajeError } from '@/api/http';
import CrudPage from '@/components/CrudPage.vue';
import { useNotifyStore } from '@/stores/notify';
import { fecha, hoy, opciones } from '@/utils/formato';

const notify = useNotifyStore();
const route = useRoute();
const router = useRouter();
const crud = ref(null);
const libros = ref([]);
const socios = ref([]);
const filtros = reactive({ estado: 'activo' });

const cabeceras = [
    { title: '#', key: 'id', width: 70 },
    { title: 'Libro', key: 'libro', sortable: false },
    { title: 'Socio', key: 'socio', sortable: false },
    { title: 'Préstamo', key: 'fecha_prestamo' },
    { title: 'Devolución prevista', key: 'fecha_devolucion_prevista' },
    { title: 'Estado', key: 'estado' },
];

const campos = computed(() => [
    {
        key: 'socio_id', label: 'Socio', type: 'select', items: socios.value, requerido: true,
        icon: 'mdi-account-outline', hint: 'Solo socios activos',
    },
    {
        key: 'libro_id', label: 'Libro', type: 'select', items: libros.value, requerido: true,
        icon: 'mdi-book-outline', hint: 'Solo libros con ejemplares disponibles',
    },
    { key: 'fecha_prestamo', label: 'Fecha de préstamo', type: 'date', requerido: true, cols: 6 },
    { key: 'fecha_devolucion_prevista', label: 'Devolución prevista', type: 'date', requerido: true, cols: 6 },
    { key: 'observaciones', label: 'Observaciones', type: 'textarea' },
]);

const valoresPorDefecto = () => ({
    fecha_prestamo: hoy(),
    fecha_devolucion_prevista: hoy(14),
});

async function cargarOpciones() {
    const [l, s, r] = await Promise.all([
        http.get('/libros', { params: { per_page: -1, solo_disponibles: 1 } }),
        http.get('/socios', { params: { per_page: -1, solo_activos: 1 } }),
        http.get('/reservas', { params: { per_page: -1, estado: 'disponible' } }),
    ]);
    libros.value = opciones(l.data.data, (x) => `${x.titulo} — ${x.autor?.nombre ?? ''} (${x.ejemplares_disponibles} disp.)`);

    // Ejemplares apartados por reserva: solo se pueden prestar al socio que reservó
    for (const reserva of r.data.data) {
        if (libros.value.some((o) => o.value === reserva.libro_id)) continue;
        libros.value.push({
            title: `${reserva.libro.titulo} — apartado para ${reserva.socio.nombre} ${reserva.socio.apellido}`,
            value: reserva.libro_id,
        });
    }
    socios.value = opciones(s.data.data, (x) => `${x.nombre_completo} · ${x.documento}`);
}

async function devolver(item) {
    const ok = await crud.value.confirmar({
        titulo: 'Registrar devolución',
        mensaje: `¿Confirmar la devolución de «${item.libro?.titulo}» por ${item.socio?.nombre} ${item.socio?.apellido}?`,
        textoConfirmar: 'Devolver',
        icono: 'mdi-keyboard-return',
    });
    if (!ok) return;

    try {
        const { data } = await http.post(`/prestamos/${item.id}/devolver`);
        notify.exito(
            data.apartado_para
                ? `Devolución registrada. Aparte el ejemplar: está reservado para ${data.apartado_para}.`
                : 'Devolución registrada.',
        );
        crud.value.recargar();
        cargarOpciones();
    } catch (e) {
        notify.error(mensajeError(e, 'No se pudo registrar la devolución.'));
    }
}

onMounted(async () => {
    await cargarOpciones();

    // Desde «Reservas → Prestar»: abrir el formulario ya relleno
    const { libro_id, socio_id } = route.query;
    if (libro_id && socio_id) {
        crud.value.abrirFormulario({ libro_id: Number(libro_id), socio_id: Number(socio_id) });
        router.replace({ query: {} });
    }
});
</script>
