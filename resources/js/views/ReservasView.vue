<template>
    <CrudPage
        ref="crud"
        titulo="Reservas y lista de espera"
        entidad="reserva"
        endpoint="/reservas"
        texto-nuevo="Apuntar a la lista"
        :cabeceras="cabeceras"
        :campos="campos"
        :parametros="filtros"
        :puede-editar="false"
        :puede-eliminar="false"
        :nombre-item="(r) => r.libro?.titulo"
    >
        <template #filtros>
            <v-chip-group v-model="filtros.estado" mandatory selected-class="text-primary" color="primary">
                <v-chip v-for="e in estados" :key="e.value" :value="e.value" variant="outlined" filter>{{ e.title }}</v-chip>
            </v-chip-group>
        </template>

        <template #item.libro.titulo="{ item }">
            <div class="py-2">
                <div class="font-weight-medium">{{ item.libro?.titulo }}</div>
                <div class="text-caption text-medium-emphasis">
                    {{ item.libro?.ubicacion || 'Sin ubicación' }} · ISBN {{ item.libro?.isbn }}
                </div>
            </div>
        </template>

        <template #item.socio.apellido="{ item }">
            <div>{{ item.socio?.apellido }}, {{ item.socio?.nombre }}</div>
            <div class="text-caption text-medium-emphasis">{{ item.socio?.telefono || item.socio?.email || item.socio?.documento }}</div>
        </template>

        <template #item.created_at="{ value }">{{ fechaHora(value) }}</template>

        <template #item.estado="{ item }">
            <v-chip size="small" :color="ESTADOS[item.estado]?.color" variant="tonal" :prepend-icon="ESTADOS[item.estado]?.icono">
                {{ ESTADOS[item.estado]?.texto }}
            </v-chip>
        </template>

        <template #item.detalle="{ item }">
            <span v-if="item.estado === 'pendiente'" class="text-body-2">
                {{ item.posicion === 1 ? 'Siguiente en la cola' : `Puesto ${item.posicion} en la cola` }}
            </span>
            <span v-else-if="item.estado === 'disponible'" class="text-body-2" :class="{ 'text-error': caducaPronto(item) }">
                Recoger antes del {{ fechaHora(item.expira_at) }}
            </span>
            <span v-else class="text-medium-emphasis text-body-2">—</span>
        </template>

        <template #acciones="{ item }">
            <v-btn
                v-if="item.estado === 'disponible'"
                size="small"
                variant="tonal"
                color="primary"
                prepend-icon="mdi-book-arrow-right-outline"
                :to="{ path: '/admin/prestamos', query: { libro_id: item.libro_id, socio_id: item.socio_id } }"
            >
                Prestar
            </v-btn>
            <v-btn
                v-if="['pendiente', 'disponible'].includes(item.estado)"
                icon="mdi-close-circle-outline"
                size="small"
                variant="text"
                color="error"
                title="Cancelar reserva"
                @click="cancelar(item)"
            />
        </template>
    </CrudPage>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import http, { mensajeError } from '@/api/http';
import CrudPage from '@/components/CrudPage.vue';
import { useNotifyStore } from '@/stores/notify';
import { opciones } from '@/utils/formato';

const notify = useNotifyStore();
const crud = ref(null);

const ESTADOS = {
    pendiente: { texto: 'En espera', color: 'secondary', icono: 'mdi-timer-sand' },
    disponible: { texto: 'Para recoger', color: 'success', icono: 'mdi-check-decagram' },
    completada: { texto: 'Prestado', color: 'info', icono: 'mdi-book-check-outline' },
    cancelada: { texto: 'Cancelada', color: 'grey', icono: 'mdi-close-circle-outline' },
    expirada: { texto: 'Expirada', color: 'error', icono: 'mdi-timer-off-outline' },
};

const estados = [
    { title: 'Vigentes', value: 'vigentes' },
    { title: 'Para recoger', value: 'disponible' },
    { title: 'En espera', value: 'pendiente' },
    { title: 'Todas', value: 'todas' },
];

const filtros = reactive({ estado: 'vigentes' });

const cabeceras = [
    { title: 'Libro', key: 'libro.titulo', sortable: false },
    { title: 'Socio', key: 'socio.apellido', sortable: false },
    { title: 'Reservado', key: 'created_at' },
    { title: 'Estado', key: 'estado' },
    { title: 'Detalle', key: 'detalle', sortable: false },
];

const libros = ref([]);
const socios = ref([]);

const campos = computed(() => [
    {
        key: 'libro_id', label: 'Libro (sin ejemplares disponibles)', type: 'select', items: libros.value, requerido: true, icon: 'mdi-book-outline',
        hint: 'Solo se puede reservar un libro cuando todos sus ejemplares están prestados.',
    },
    { key: 'socio_id', label: 'Socio', type: 'select', items: socios.value, requerido: true, icon: 'mdi-account-outline' },
]);

const fechaHora = (s) => (s ? new Date(s).toLocaleString('es', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) : '—');
const caducaPronto = (r) => new Date(r.expira_at) - Date.now() < 6 * 3600 * 1000;

async function cancelar(item) {
    const ok = await crud.value.confirmar({
        titulo: 'Cancelar reserva',
        mensaje: `¿Cancelar la reserva de «${item.libro?.titulo}» de ${item.socio?.nombre} ${item.socio?.apellido}?`
            + (item.estado === 'disponible' ? ' El ejemplar apartado pasará al siguiente de la lista.' : ''),
        textoConfirmar: 'Cancelar reserva',
        color: 'error',
        icono: 'mdi-bookmark-remove-outline',
    });
    if (!ok) return;

    try {
        await http.post(`/reservas/${item.id}/cancelar`);
        notify.exito('Reserva cancelada.');
        crud.value.recargar();
    } catch (e) {
        notify.error(mensajeError(e, 'No se pudo cancelar.'));
    }
}

onMounted(async () => {
    const [l, s] = await Promise.all([
        http.get('/libros', { params: { per_page: -1, sort_by: 'titulo' } }),
        http.get('/socios', { params: { per_page: -1, solo_activos: 1 } }),
    ]);
    libros.value = l.data.data
        .filter((x) => x.ejemplares_disponibles === 0)
        .map((x) => ({ title: x.titulo, value: x.id }));
    socios.value = opciones(s.data.data, 'nombre_completo');
});
</script>
