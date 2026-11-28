<template>
    <CrudPage
        ref="crud"
        titulo="Pedidos"
        entidad="pedido"
        endpoint="/pedidos"
        :cabeceras="cabeceras"
        :parametros="filtros"
        :puede-crear="false"
        :puede-editar="false"
        :puede-eliminar="false"
        :nombre-item="(p) => p.codigo"
    >
        <template #filtros>
            <v-chip-group v-model="filtros.estado" mandatory selected-class="text-primary" color="primary">
                <v-chip v-for="e in filtrosEstado" :key="e.value" :value="e.value" variant="outlined" filter>{{ e.title }}</v-chip>
            </v-chip-group>
        </template>

        <template #item.codigo="{ item }">
            <div class="py-2">
                <div class="font-weight-medium">{{ item.codigo }}</div>
                <div class="text-caption text-medium-emphasis">{{ item.items_count }} {{ item.items_count === 1 ? 'libro' : 'libros' }}</div>
            </div>
        </template>

        <template #item.nombre="{ item }">
            <div>{{ item.nombre }}</div>
            <div class="text-caption text-medium-emphasis">{{ item.ciudad }}</div>
        </template>

        <template #item.created_at="{ value }">{{ fechaHora(value) }}</template>

        <template #item.total="{ item }">
            <strong>{{ dinero(item.total) }}</strong>
            <div class="text-caption text-medium-emphasis">{{ item.metodo_pago === 'tarjeta' ? 'Tarjeta' : 'Contra entrega' }}</div>
        </template>

        <template #item.estado="{ value }">
            <v-chip size="small" :color="ESTADOS[value].color" variant="tonal" :prepend-icon="ESTADOS[value].icono">
                {{ ESTADOS[value].texto }}
            </v-chip>
        </template>

        <template #acciones="{ item }">
            <v-btn size="small" variant="tonal" color="primary" prepend-icon="mdi-eye-outline" @click="abrir(item)">Ver</v-btn>
        </template>
    </CrudPage>

    <!-- Detalle -->
    <v-dialog v-model="dialogo" max-width="760" scrollable>
        <v-card v-if="pedido" rounded="lg">
            <v-card-title class="d-flex align-center flex-wrap ga-2 pt-4 px-6">
                Pedido {{ pedido.codigo }}
                <v-chip size="small" :color="ESTADOS[pedido.estado].color" variant="tonal">{{ ESTADOS[pedido.estado].texto }}</v-chip>
                <v-spacer />
                <v-btn icon="mdi-close" variant="text" size="small" @click="dialogo = false" />
            </v-card-title>
            <v-divider />
            <v-card-text class="px-6 py-5">
                <v-row>
                    <v-col cols="12" md="7">
                        <h3 class="text-subtitle-1 font-weight-bold mb-2">Libros</h3>
                        <v-table density="compact">
                            <tbody>
                                <tr v-for="it in pedido.items" :key="it.id">
                                    <td>{{ it.titulo }}</td>
                                    <td class="text-center">× {{ it.cantidad }}</td>
                                    <td class="text-right">{{ dinero(it.subtotal) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="2" class="text-medium-emphasis">Subtotal</td>
                                    <td class="text-right">{{ dinero(pedido.subtotal) }}</td>
                                </tr>
                                <tr v-if="pedido.descuento">
                                    <td colspan="2" class="text-medium-emphasis">Puntos canjeados ({{ pedido.puntos_usados }})</td>
                                    <td class="text-right text-success">−{{ dinero(pedido.descuento) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="2" class="text-medium-emphasis">Envío</td>
                                    <td class="text-right">{{ pedido.envio ? dinero(pedido.envio) : 'Gratis' }}</td>
                                </tr>
                                <tr>
                                    <td colspan="2" class="font-weight-bold">Total</td>
                                    <td class="text-right font-weight-bold">{{ dinero(pedido.total) }}</td>
                                </tr>
                            </tbody>
                        </v-table>
                    </v-col>
                    <v-col cols="12" md="5">
                        <h3 class="text-subtitle-1 font-weight-bold mb-2">Envío</h3>
                        <p class="font-weight-medium">{{ pedido.nombre }}</p>
                        <p>{{ pedido.direccion }}</p>
                        <p>{{ pedido.ciudad }} {{ pedido.codigo_postal }}</p>
                        <p v-if="pedido.telefono"><v-icon icon="mdi-phone-outline" size="16" /> {{ pedido.telefono }}</p>
                        <p v-if="pedido.socio?.email"><v-icon icon="mdi-email-outline" size="16" /> {{ pedido.socio.email }}</p>
                        <v-alert v-if="pedido.notas" type="info" variant="tonal" density="compact" class="mt-3" rounded="lg">{{ pedido.notas }}</v-alert>
                        <p class="text-caption text-medium-emphasis mt-3">Realizado: {{ fechaHora(pedido.created_at) }}</p>
                    </v-col>
                </v-row>
            </v-card-text>
            <v-divider />
            <v-card-actions class="px-6 py-3 flex-wrap ga-2">
                <v-btn
                    v-if="SIGUIENTE[pedido.estado]"
                    color="primary"
                    variant="flat"
                    :prepend-icon="ESTADOS[SIGUIENTE[pedido.estado]].icono"
                    :loading="cambiando"
                    @click="cambiar(SIGUIENTE[pedido.estado])"
                >
                    {{ TEXTO_ACCION[SIGUIENTE[pedido.estado]] }}
                </v-btn>
                <v-spacer />
                <v-btn
                    v-if="['pendiente', 'pagado'].includes(pedido.estado)"
                    color="error"
                    variant="text"
                    prepend-icon="mdi-close-circle-outline"
                    :disabled="cambiando"
                    @click="cancelar"
                >
                    Cancelar pedido
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>

<script setup>
import { reactive, ref } from 'vue';
import http, { mensajeError } from '@/api/http';
import CrudPage from '@/components/CrudPage.vue';
import { useNotifyStore } from '@/stores/notify';
import { dinero } from '@/utils/moneda';

const notify = useNotifyStore();
const crud = ref(null);

const ESTADOS = {
    pendiente: { texto: 'Pendiente de pago', color: 'warning', icono: 'mdi-clock-outline' },
    pagado: { texto: 'Por preparar', color: 'secondary', icono: 'mdi-cash-check' },
    enviado: { texto: 'Enviado', color: 'info', icono: 'mdi-truck-fast-outline' },
    entregado: { texto: 'Entregado', color: 'success', icono: 'mdi-check-circle-outline' },
    cancelado: { texto: 'Cancelado', color: 'grey', icono: 'mdi-close-circle-outline' },
};

const SIGUIENTE = { pendiente: 'pagado', pagado: 'enviado', enviado: 'entregado' };
const TEXTO_ACCION = { pagado: 'Marcar como pagado', enviado: 'Marcar como enviado', entregado: 'Marcar como entregado' };

const filtrosEstado = [
    { title: 'Todos', value: 'todos' },
    { title: 'Pendientes de pago', value: 'pendiente' },
    { title: 'Por preparar', value: 'pagado' },
    { title: 'Enviados', value: 'enviado' },
    { title: 'Entregados', value: 'entregado' },
    { title: 'Cancelados', value: 'cancelado' },
];

const filtros = reactive({ estado: 'todos' });

const cabeceras = [
    { title: 'Pedido', key: 'codigo' },
    { title: 'Cliente', key: 'nombre', sortable: false },
    { title: 'Fecha', key: 'created_at' },
    { title: 'Total', key: 'total', align: 'end' },
    { title: 'Estado', key: 'estado' },
];

const dialogo = ref(false);
const pedido = ref(null);
const cambiando = ref(false);

const fechaHora = (s) => new Date(s).toLocaleString('es', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });

async function abrir(item) {
    try {
        const { data } = await http.get(`/pedidos/${item.id}`);
        pedido.value = data;
        dialogo.value = true;
    } catch (e) {
        notify.error(mensajeError(e, 'No se pudo abrir el pedido.'));
    }
}

async function cambiar(estado) {
    cambiando.value = true;
    try {
        const { data } = await http.post(`/pedidos/${pedido.value.id}/estado`, { estado });
        pedido.value = data;
        notify.exito(`Pedido ${data.codigo}: ${ESTADOS[estado].texto.toLowerCase()}.`);
        crud.value.recargar();
    } catch (e) {
        notify.error(mensajeError(e, 'No se pudo cambiar el estado.'));
    } finally {
        cambiando.value = false;
    }
}

async function cancelar() {
    const ok = await crud.value.confirmar({
        titulo: 'Cancelar pedido',
        mensaje: `¿Cancelar el pedido ${pedido.value.codigo}? Se devolverá el stock y se ajustarán los puntos del cliente.`,
        textoConfirmar: 'Cancelar pedido',
        color: 'error',
        icono: 'mdi-close-circle-outline',
    });
    if (ok) cambiar('cancelado');
}
</script>
