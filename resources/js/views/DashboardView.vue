<template>
    <div>
        <div class="d-flex flex-wrap align-center ga-3 mb-6">
            <div>
                <h2 class="text-h5 font-weight-bold">Hola, {{ auth.user?.name }}</h2>
                <p class="text-medium-emphasis">Así va la librería hoy</p>
            </div>
            <v-spacer />
            <v-btn variant="tonal" prepend-icon="mdi-plus" to="/admin/libros">Nuevo libro</v-btn>
            <v-btn color="primary" prepend-icon="mdi-package-variant-closed" to="/admin/pedidos">Ver pedidos</v-btn>
        </div>

        <v-row>
            <v-col v-for="t in tarjetas" :key="t.titulo" cols="12" sm="6" lg="3">
                <v-card rounded="lg" border flat :to="t.to" class="h-100">
                    <v-card-text class="d-flex align-center ga-4">
                        <v-avatar :color="t.color" variant="tonal" size="52" rounded="lg">
                            <v-icon :icon="t.icono" size="28" />
                        </v-avatar>
                        <div>
                            <div class="text-h5 font-weight-bold">
                                <v-progress-circular v-if="cargando" indeterminate size="20" width="2" />
                                <template v-else>{{ t.valor }}</template>
                            </div>
                            <div class="text-body-2 text-medium-emphasis">{{ t.titulo }}</div>
                            <div v-if="t.detalle && !cargando" class="text-caption text-medium-emphasis">{{ t.detalle }}</div>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <v-row class="mt-2">
            <!-- Ventas 14 días -->
            <v-col cols="12" lg="8">
                <v-card rounded="lg" border flat class="h-100">
                    <v-card-title class="d-flex align-center ga-2 pt-4">
                        <v-icon icon="mdi-chart-bar" color="primary" />
                        Ventas de los últimos 14 días
                        <v-spacer />
                        <span class="text-body-2 text-medium-emphasis">{{ dinero(totalSerie) }} en total</span>
                    </v-card-title>
                    <v-card-text>
                        <div class="grafico" role="img" :aria-label="`Ventas diarias, máximo ${dinero(maxSerie)}`">
                            <div v-for="d in datos.serie" :key="d.dia" class="grafico__col" :title="`${fechaCorta(d.dia)}: ${dinero(d.total)} · ${d.pedidos} pedidos`">
                                <span class="grafico__valor">{{ d.total ? dinero(d.total) : '' }}</span>
                                <span class="grafico__barra" :class="{ hoy: d.dia === hoy }" :style="{ height: `${maxSerie ? Math.max(2, (d.total / maxSerie) * 100) : 2}%` }" />
                                <span class="grafico__dia">{{ etiquetaDia(d.dia) }}</span>
                            </div>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>

            <!-- Más vendidos -->
            <v-col cols="12" lg="4">
                <v-card rounded="lg" border flat class="h-100">
                    <v-card-title class="d-flex align-center ga-2 pt-4">
                        <v-icon icon="mdi-trophy-outline" color="secondary" />
                        Más vendidos
                    </v-card-title>
                    <v-list density="comfortable">
                        <v-list-item v-for="(l, i) in datos.mas_vendidos" :key="l.libro_id" :title="l.titulo" :subtitle="`${l.unidades} uds · ${dinero(l.importe)}`">
                            <template #prepend>
                                <v-avatar :color="i === 0 ? 'secondary' : undefined" variant="tonal" size="32">{{ i + 1 }}</v-avatar>
                            </template>
                        </v-list-item>
                        <v-list-item v-if="!cargando && !datos.mas_vendidos.length" title="Aún no hay ventas" />
                    </v-list>
                </v-card>
            </v-col>
        </v-row>

        <v-row class="mt-2">
            <!-- Por preparar -->
            <v-col cols="12" lg="7">
                <v-card rounded="lg" border flat class="h-100">
                    <v-card-title class="d-flex align-center ga-2 pt-4">
                        <v-icon icon="mdi-package-variant" color="warning" />
                        Pedidos por preparar
                    </v-card-title>
                    <v-table density="comfortable">
                        <thead>
                            <tr>
                                <th>Pedido</th>
                                <th>Cliente</th>
                                <th class="text-right">Total</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="p in datos.por_preparar" :key="p.id">
                                <td>
                                    <strong>{{ p.codigo }}</strong>
                                    <div class="text-caption text-medium-emphasis">{{ p.items_count }} {{ p.items_count === 1 ? 'libro' : 'libros' }}</div>
                                </td>
                                <td>{{ p.nombre }}<div class="text-caption text-medium-emphasis">{{ p.ciudad }}</div></td>
                                <td class="text-right">{{ dinero(p.total) }}</td>
                                <td>
                                    <v-chip size="small" variant="tonal" :color="p.estado === 'pagado' ? 'secondary' : 'warning'">
                                        {{ p.estado === 'pagado' ? 'Pagado' : 'Pago pendiente' }}
                                    </v-chip>
                                </td>
                            </tr>
                            <tr v-if="!cargando && !datos.por_preparar.length">
                                <td colspan="4" class="text-center text-medium-emphasis py-6">
                                    <v-icon icon="mdi-check-circle-outline" color="success" class="mr-1" /> Todo enviado
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-card>
            </v-col>

            <!-- Stock bajo -->
            <v-col cols="12" lg="5">
                <v-card rounded="lg" border flat class="h-100">
                    <v-card-title class="d-flex align-center ga-2 pt-4">
                        <v-icon icon="mdi-alert-outline" color="error" />
                        Stock bajo
                    </v-card-title>
                    <v-list density="comfortable">
                        <v-list-item v-for="l in datos.stock_bajo" :key="l.id" :title="l.titulo" to="/admin/libros">
                            <template #append>
                                <v-chip size="small" :color="l.stock === 0 ? 'error' : 'warning'" variant="tonal">
                                    {{ l.stock === 0 ? 'Agotado' : `${l.stock} uds` }}
                                </v-chip>
                            </template>
                        </v-list-item>
                        <v-list-item v-if="!cargando && !datos.stock_bajo.length" title="Todo el catálogo tiene stock" />
                    </v-list>
                </v-card>
            </v-col>
        </v-row>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import http, { mensajeError } from '@/api/http';
import { useAuthStore } from '@/stores/auth';
import { useNotifyStore } from '@/stores/notify';
import { dinero } from '@/utils/moneda';

const auth = useAuthStore();
const notify = useNotifyStore();
const cargando = ref(true);
const datos = ref({ totales: {}, serie: [], por_preparar: [], stock_bajo: [], mas_vendidos: [] });

const hoy = (() => {
    const f = new Date();
    return `${f.getFullYear()}-${String(f.getMonth() + 1).padStart(2, '0')}-${String(f.getDate()).padStart(2, '0')}`;
})();

const tarjetas = computed(() => {
    const t = datos.value.totales;
    return [
        { titulo: 'Ventas de hoy', valor: dinero(t.ventas_hoy ?? 0), icono: 'mdi-cash-register', color: 'success', to: '/admin/pedidos' },
        { titulo: 'Ventas del mes', valor: dinero(t.ventas_mes ?? 0), detalle: `${t.pedidos_mes ?? 0} pedidos`, icono: 'mdi-chart-line', color: 'primary', to: '/admin/pedidos' },
        { titulo: 'Por preparar', valor: t.por_preparar ?? 0, icono: 'mdi-package-variant', color: t.por_preparar ? 'warning' : 'success', to: '/admin/pedidos' },
        { titulo: 'Clientes', valor: t.clientes ?? 0, detalle: `${t.resenas ?? 0} reseñas · ${t.sin_stock ?? 0} ${t.sin_stock === 1 ? 'libro agotado' : 'libros agotados'}`, icono: 'mdi-account-heart-outline', color: 'secondary', to: '/admin/socios' },
    ];
});

const maxSerie = computed(() => Math.max(0, ...datos.value.serie.map((d) => d.total)));
const totalSerie = computed(() => datos.value.serie.reduce((t, d) => t + d.total, 0));

const fechaCorta = (s) => new Date(`${s}T00:00:00`).toLocaleDateString('es', { weekday: 'short', day: 'numeric', month: 'short' });
const etiquetaDia = (s) => (s === hoy ? 'Hoy' : new Date(`${s}T00:00:00`).toLocaleDateString('es', { day: 'numeric' }));

onMounted(async () => {
    try {
        const { data } = await http.get('/dashboard');
        datos.value = data;
    } catch (e) {
        notify.error(mensajeError(e, 'No se pudo cargar el resumen.'));
    } finally {
        cargando.value = false;
    }
});
</script>

<style scoped>
.grafico {
    display: grid;
    grid-template-columns: repeat(14, 1fr);
    gap: 6px;
    height: 240px;
    padding-top: 24px;
}

.grafico__col {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    align-items: center;
    min-width: 0;
}

.grafico__barra {
    width: 100%;
    max-width: 34px;
    border-radius: 6px 6px 2px 2px;
    background: rgba(var(--v-theme-primary), 0.35);
    transition: height 0.6s ease, background-color 0.2s ease;
}

.grafico__col:hover .grafico__barra,
.grafico__barra.hoy {
    background: rgb(var(--v-theme-primary));
}

.grafico__valor {
    position: absolute;
    top: -20px;
    font-size: 0.66rem;
    white-space: nowrap;
    color: rgba(var(--v-theme-on-surface), 0.6);
    opacity: 0;
    transition: opacity 0.2s ease;
}

.grafico__col:hover .grafico__valor {
    opacity: 1;
}

.grafico__dia {
    margin-top: 6px;
    font-size: 0.72rem;
    color: rgba(var(--v-theme-on-surface), 0.55);
}
</style>
