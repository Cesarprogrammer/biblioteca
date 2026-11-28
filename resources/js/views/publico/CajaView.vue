<template>
    <section class="caja">
        <div class="contenedor">
            <header class="caja__cabecera">
                <span class="eyebrow">Casi tuyo</span>
                <h1 class="caja__titulo font-display">Finalizar compra</h1>
            </header>

            <div v-if="!carrito.items.length" class="vacio">
                <v-icon icon="mdi-cart-outline" size="48" color="secondary" />
                <h2 class="font-display text-h5 mt-3">Tu carrito está vacío</h2>
                <v-btn to="/catalogo" color="primary" rounded="pill" class="mt-5">Explorar libros</v-btn>
            </div>

            <div v-else class="caja__grid">
                <!-- ===== Formulario ===== -->
                <v-form ref="form" class="caja__form" @submit.prevent="pagar">
                    <section class="paso">
                        <h2 class="paso__titulo"><span>1</span> Datos de envío</h2>
                        <v-row dense>
                            <v-col cols="12" md="7">
                                <v-text-field v-model="envio.nombre" label="Nombre completo *" variant="outlined" rounded="lg"
                                    autocomplete="name" :rules="[requerido]" :error-messages="errores.nombre" />
                            </v-col>
                            <v-col cols="12" md="5">
                                <v-text-field v-model="envio.telefono" label="Teléfono" variant="outlined" rounded="lg" autocomplete="tel" />
                            </v-col>
                            <v-col cols="12">
                                <v-text-field v-model="envio.direccion" label="Calle, número, colonia *" variant="outlined" rounded="lg"
                                    autocomplete="street-address" :rules="[requerido]" :error-messages="errores.direccion" />
                            </v-col>
                            <v-col cols="12" md="7">
                                <v-text-field v-model="envio.ciudad" label="Ciudad *" variant="outlined" rounded="lg"
                                    autocomplete="address-level2" :rules="[requerido]" :error-messages="errores.ciudad" />
                            </v-col>
                            <v-col cols="12" md="5">
                                <v-text-field v-model="envio.codigo_postal" label="Código postal" variant="outlined" rounded="lg" autocomplete="postal-code" />
                            </v-col>
                            <v-col cols="12">
                                <v-textarea v-model="envio.notas" label="Notas para la entrega (opcional)" variant="outlined" rounded="lg" rows="2" auto-grow />
                            </v-col>
                        </v-row>
                    </section>

                    <section class="paso">
                        <h2 class="paso__titulo"><span>2</span> Forma de pago</h2>
                        <div class="metodos" role="radiogroup">
                            <button
                                v-for="m in metodos"
                                :key="m.valor"
                                type="button"
                                role="radio"
                                :aria-checked="metodo === m.valor"
                                class="metodo"
                                :class="{ activo: metodo === m.valor }"
                                @click="metodo = m.valor"
                            >
                                <v-icon :icon="m.icono" size="26" />
                                <span>
                                    <strong>{{ m.titulo }}</strong>
                                    <small>{{ m.texto }}</small>
                                </span>
                                <v-icon :icon="metodo === m.valor ? 'mdi-radiobox-marked' : 'mdi-radiobox-blank'" class="ml-auto" />
                            </button>
                        </div>
                        <v-alert v-if="metodo === 'tarjeta'" type="info" variant="tonal" density="compact" rounded="lg" class="mt-3">
                            Modo demostración: el pago con tarjeta se simula. Para cobrar de verdad hay que conectar una pasarela (Stripe, Mercado Pago…).
                        </v-alert>
                    </section>
                </v-form>

                <!-- ===== Resumen ===== -->
                <aside class="resumen">
                    <h2 class="font-display text-h6 mb-4">Tu pedido</h2>

                    <v-alert v-for="p in cuenta?.problemas ?? []" :key="p.libro_id" type="warning" variant="tonal" density="compact" rounded="lg" class="mb-3">
                        {{ p.mensaje }}
                    </v-alert>

                    <ul class="resumen__lineas">
                        <li v-for="l in cuenta?.lineas ?? []" :key="l.libro_id">
                            <div class="resumen__portada"><LibroPortada :libro="l.libro" /></div>
                            <div class="flex-grow-1">
                                <strong class="d-block">{{ l.libro.titulo }}</strong>
                                <span class="text-caption text-medium-emphasis">{{ l.cantidad }} × {{ dinero(l.precio_unitario) }}</span>
                            </div>
                            <strong>{{ dinero(l.subtotal) }}</strong>
                        </li>
                    </ul>

                    <!-- Puntos -->
                    <div v-if="cuenta && cuenta.puntos_max_canje > 0" class="puntos">
                        <div class="d-flex align-center justify-space-between">
                            <span class="d-flex align-center ga-2">
                                <v-icon icon="mdi-star-four-points" color="secondary" />
                                <span><strong>Usar mis puntos</strong><small class="d-block text-medium-emphasis">Tienes {{ cuenta.puntos_disponibles }}</small></span>
                            </span>
                            <v-switch v-model="usarPuntos" color="primary" hide-details inset density="compact" />
                        </div>
                        <template v-if="usarPuntos">
                            <v-slider
                                v-model="puntos"
                                :max="cuenta.puntos_max_canje"
                                :step="10"
                                color="secondary"
                                hide-details
                                thumb-label
                                class="mt-2"
                            />
                            <p class="text-caption text-medium-emphasis">
                                {{ puntos }} puntos = <strong>{{ dinero(puntos * 0.1) }}</strong> de descuento (máx. la mitad del pedido)
                            </p>
                        </template>
                    </div>

                    <dl class="totales">
                        <div><dt>Subtotal</dt><dd>{{ dinero(cuenta?.subtotal) }}</dd></div>
                        <div v-if="cuenta?.ahorro" class="ahorro"><dt>Te ahorras</dt><dd>{{ dinero(cuenta.ahorro) }}</dd></div>
                        <div v-if="cuenta?.descuento" class="ahorro"><dt>Puntos canjeados</dt><dd>−{{ dinero(cuenta.descuento) }}</dd></div>
                        <div>
                            <dt>Envío</dt>
                            <dd>{{ cuenta?.envio ? dinero(cuenta.envio) : '¡Gratis!' }}</dd>
                        </div>
                        <p v-if="cuenta?.falta_para_envio_gratis > 0" class="envio-aviso">
                            Añade {{ dinero(cuenta.falta_para_envio_gratis) }} más y el envío es gratis.
                        </p>
                        <div class="total"><dt>Total</dt><dd class="font-display">{{ dinero(cuenta?.total) }}</dd></div>
                    </dl>

                    <p v-if="cuenta?.puntos_a_ganar" class="ganas">
                        <v-icon icon="mdi-trophy-outline" size="18" />
                        Con esta compra ganas <strong>{{ cuenta.puntos_a_ganar }} puntos</strong>
                    </p>

                    <v-btn
                        color="primary"
                        size="x-large"
                        rounded="pill"
                        block
                        :loading="pagando"
                        :disabled="!cuenta?.lineas.length || calculando"
                        prepend-icon="mdi-lock-outline"
                        @click="pagar"
                    >
                        {{ metodo === 'tarjeta' ? `Pagar ${dinero(cuenta?.total)}` : 'Confirmar pedido' }}
                    </v-btn>
                    <p class="text-caption text-center text-medium-emphasis mt-3">
                        <v-icon icon="mdi-shield-check-outline" size="14" /> Tus datos viajan cifrados
                    </p>
                </aside>
            </div>
        </div>
    </section>
</template>

<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import http, { erroresValidacion, mensajeError } from '@/api/http';
import { useCarritoStore } from '@/stores/carrito';
import { useSocioStore } from '@/stores/socio';
import { useNotifyStore } from '@/stores/notify';
import { dinero } from '@/utils/moneda';
import LibroPortada from '@/components/publico/LibroPortada.vue';

const carrito = useCarritoStore();
const socio = useSocioStore();
const notify = useNotifyStore();
const router = useRouter();

const form = ref(null);
const envio = reactive({
    nombre: socio.socio ? `${socio.socio.nombre} ${socio.socio.apellido}` : '',
    telefono: socio.socio?.telefono ?? '',
    direccion: socio.socio?.direccion ?? '',
    ciudad: '',
    codigo_postal: '',
    notas: '',
});
const metodo = ref('tarjeta');
const metodos = [
    { valor: 'tarjeta', icono: 'mdi-credit-card-outline', titulo: 'Tarjeta', texto: 'Débito o crédito' },
    { valor: 'contra_entrega', icono: 'mdi-cash', titulo: 'Pago al recibir', texto: 'En efectivo al repartidor' },
];

const cuenta = ref(null);
const calculando = ref(false);
const pagando = ref(false);
const errores = ref({});
const usarPuntos = ref(false);
const puntos = ref(0);

const requerido = (v) => !!v?.trim?.() || 'Campo obligatorio';

let espera = null;
async function cotizar() {
    if (!carrito.items.length) return;
    calculando.value = true;
    try {
        const { data } = await http.post('/publico/carrito', {
            items: carrito.paraApi,
            puntos: usarPuntos.value ? puntos.value : 0,
        });
        cuenta.value = data;
        carrito.sincronizar(data.lineas);
        if (usarPuntos.value && puntos.value > data.puntos_max_canje) puntos.value = data.puntos_max_canje;
    } catch (e) {
        notify.error(mensajeError(e, 'No se pudo calcular el pedido.'));
    } finally {
        calculando.value = false;
    }
}

watch(usarPuntos, (si) => {
    if (si && cuenta.value) puntos.value = cuenta.value.puntos_max_canje;
    cotizar();
});
watch(puntos, () => {
    clearTimeout(espera);
    espera = setTimeout(cotizar, 300);
});

async function pagar() {
    const { valid } = await form.value.validate();
    if (!valid) {
        notify.error('Revisa los datos de envío.');
        return;
    }

    pagando.value = true;
    errores.value = {};
    try {
        const { data } = await http.post('/portal/pedidos', {
            ...envio,
            items: carrito.paraApi,
            puntos: usarPuntos.value ? puntos.value : 0,
            metodo_pago: metodo.value,
        });
        carrito.vaciar();
        await socio.cargar(); // saldo de puntos actualizado
        router.replace({ name: 'pedido', params: { codigo: data.pedido.codigo }, query: { nuevo: 1 } });
    } catch (e) {
        errores.value = erroresValidacion(e);
        const items = errores.value.items;
        notify.error(items ? [].concat(items).join(' ') : mensajeError(e, 'No se pudo completar la compra.'));
        cotizar();
    } finally {
        pagando.value = false;
    }
}

onMounted(cotizar);
</script>

<style scoped>
.caja {
    padding: 112px 0 40px;
}

.caja__titulo {
    margin: 8px 0 32px;
    font-size: clamp(2.2rem, 4.5vw, 3rem);
    font-weight: 600;
    letter-spacing: -0.02em;
}

.caja__grid {
    display: grid;
    gap: 32px;
}

@media (min-width: 960px) {
    .caja__grid {
        grid-template-columns: 1fr 400px;
        align-items: start;
    }

    .resumen {
        position: sticky;
        top: 96px;
    }
}

.paso {
    padding: 28px;
    margin-bottom: 20px;
    border-radius: 22px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
}

.paso__titulo {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
    font-size: 1.2rem;
    font-weight: 600;
}

.paso__titulo span {
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: rgb(var(--v-theme-primary));
    color: rgb(var(--v-theme-on-primary));
    font-size: 0.95rem;
}

.metodos {
    display: grid;
    gap: 12px;
}

@media (min-width: 600px) {
    .metodos {
        grid-template-columns: 1fr 1fr;
    }
}

.metodo {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 18px;
    border-radius: 16px;
    border: 2px solid rgba(var(--v-theme-on-surface), 0.12);
    background: none;
    color: inherit;
    font: inherit;
    text-align: left;
    cursor: pointer;
    transition: border-color 0.2s ease, background-color 0.2s ease;
}

.metodo.activo {
    border-color: rgb(var(--v-theme-primary));
    background: rgba(var(--v-theme-primary), 0.06);
}

.metodo strong,
.metodo small {
    display: block;
}

.metodo small {
    color: rgba(var(--v-theme-on-surface), 0.6);
}

.resumen {
    padding: 26px;
    border-radius: 22px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    box-shadow: 0 30px 60px -40px rgba(0, 0, 0, 0.4);
}

.resumen__lineas {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 14px;
}

.resumen__lineas li {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.92rem;
}

.resumen__portada {
    flex: none;
    width: 46px;
}

.puntos {
    margin-top: 20px;
    padding: 14px 16px;
    border-radius: 16px;
    background: rgba(var(--v-theme-secondary), 0.1);
}

.totales {
    margin: 20px 0 0;
    padding-top: 16px;
    border-top: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    display: grid;
    gap: 8px;
}

.totales div {
    display: flex;
    justify-content: space-between;
}

.totales dt {
    color: rgba(var(--v-theme-on-surface), 0.65);
}

.ahorro dd,
.ahorro dt {
    color: rgb(var(--v-theme-success)) !important;
    font-weight: 600;
}

.envio-aviso {
    font-size: 0.8rem;
    color: rgb(var(--v-theme-primary));
}

.total {
    margin-top: 6px;
    padding-top: 12px;
    border-top: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    align-items: baseline;
}

.total dt {
    font-weight: 600;
    color: inherit !important;
}

.total dd {
    font-size: 2rem;
    font-weight: 600;
}

.ganas {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 12px 0 18px;
    padding: 10px 14px;
    border-radius: 12px;
    background: rgba(var(--v-theme-primary), 0.08);
    font-size: 0.88rem;
}

.vacio {
    padding: 60px 24px;
    text-align: center;
    border-radius: 22px;
    border: 1px dashed rgba(var(--v-theme-on-background), 0.15);
}
</style>
