<template>
    <div class="cuenta">
        <!-- ============ Cabecera con carnet del club ============ -->
        <section class="cabecera">
            <div class="contenedor cabecera__grid">
                <div>
                    <span class="eyebrow">Mi cuenta</span>
                    <h1 class="cabecera__titulo font-display">{{ saludo }}, {{ socio.nombre }}.</h1>
                    <p class="cabecera__texto">{{ resumenTexto }}</p>

                    <div v-if="club" class="cifras">
                        <div class="cifra">
                            <strong class="font-display">{{ club.puntos }}</strong>
                            <span>puntos · valen {{ dinero(club.valor_puntos) }}</span>
                        </div>
                        <div class="cifra">
                            <strong class="font-display">{{ pedidos.length }}</strong>
                            <span>{{ pedidos.length === 1 ? 'pedido' : 'pedidos' }}</span>
                        </div>
                        <div class="cifra">
                            <strong class="font-display">{{ insigniasLogradas }}/{{ club.insignias.length }}</strong>
                            <span>insignias</span>
                        </div>
                    </div>
                </div>

                <!-- Carnet -->
                <div class="carnet" :style="{ '--nivel': nivel?.actual.color }" aria-label="Carnet del club">
                    <div class="carnet__brillo" aria-hidden="true" />
                    <div class="carnet__fila">
                        <span class="carnet__marca"><v-icon icon="mdi-bookshelf" size="18" /> {{ sitio.nombre }}</span>
                        <span class="carnet__tipo">Club</span>
                    </div>
                    <div>
                        <div class="carnet__nivel">
                            <v-icon :icon="nivel?.actual.icono ?? 'mdi-sprout'" size="20" />
                            Nivel {{ nivel?.actual.numero ?? 1 }} · {{ nivel?.actual.nombre ?? '…' }}
                        </div>
                        <div class="carnet__nombre font-display">{{ socio.socio?.nombre }} {{ socio.socio?.apellido }}</div>
                    </div>
                    <div>
                        <div class="carnet__progreso"><span :style="{ width: `${nivel?.progreso ?? 0}%` }" /></div>
                        <div class="carnet__fila carnet__fila--pie">
                            <span>{{ club?.puntos_historicos ?? 0 }} pts acumulados</span>
                            <span v-if="nivel?.siguiente">{{ nivel.faltan }} para {{ nivel.siguiente.nombre }}</span>
                            <span v-else>¡Nivel máximo!</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="contenedor">
            <v-tabs v-model="pestana" color="primary" class="pestanas" show-arrows>
                <v-tab value="pedidos" prepend-icon="mdi-package-variant-closed">Pedidos</v-tab>
                <v-tab value="favoritos" prepend-icon="mdi-heart-outline">
                    Favoritos
                    <v-chip v-if="favoritos.length" size="x-small" class="ml-2" color="pink-darken-1" variant="flat">{{ favoritos.length }}</v-chip>
                </v-tab>
                <v-tab value="club" prepend-icon="mdi-trophy-outline">Club</v-tab>
                <v-tab value="ajustes" prepend-icon="mdi-cog-outline">Ajustes</v-tab>
            </v-tabs>

            <div v-if="cargando" class="cargando"><v-progress-circular indeterminate color="primary" /></div>

            <v-window v-else v-model="pestana" class="mt-8">
                <!-- -------- Pedidos -------- -->
                <v-window-item value="pedidos">
                    <div v-if="pedidos.length" class="lista-pedidos">
                        <router-link v-for="p in pedidos" :key="p.id" :to="`/pedido/${p.codigo}`" class="pedido-fila enlace-limpio">
                            <div class="pedido-fila__portadas">
                                <div v-for="(it, i) in p.items.slice(0, 3)" :key="it.id" class="pedido-fila__portada" :style="{ '--i': i }">
                                    <LibroPortada v-if="it.libro" :libro="it.libro" />
                                </div>
                            </div>
                            <div class="pedido-fila__info">
                                <span class="estado" :class="`estado--${p.estado}`">{{ ESTADOS[p.estado] }}</span>
                                <strong class="d-block mt-1">{{ p.items.map((i) => i.titulo).join(', ') }}</strong>
                                <span class="text-caption text-medium-emphasis">{{ p.codigo }} · {{ fecha(p.created_at) }}</span>
                            </div>
                            <div class="pedido-fila__total">
                                <strong class="font-display">{{ dinero(p.total) }}</strong>
                                <span v-if="p.puntos_ganados" class="text-caption">+{{ p.puntos_ganados }} pts</span>
                            </div>
                            <v-icon icon="mdi-chevron-right" class="text-medium-emphasis" />
                        </router-link>
                    </div>
                    <div v-else class="vacio">
                        <v-icon icon="mdi-package-variant" size="44" color="secondary" />
                        <h3 class="font-display text-h5 mt-3">Aún no has hecho pedidos</h3>
                        <p class="text-medium-emphasis">Tu primera historia te está esperando. Tienes {{ club?.puntos ?? 0 }} puntos para estrenar.</p>
                        <v-btn to="/catalogo" color="primary" rounded="pill" class="mt-4" append-icon="mdi-arrow-right">Explorar el catálogo</v-btn>
                    </div>
                </v-window-item>

                <!-- -------- Favoritos -------- -->
                <v-window-item value="favoritos">
                    <div v-if="favoritos.length" class="rejilla">
                        <LibroCard v-for="l in favoritos" :key="l.id" :libro="l" />
                    </div>
                    <div v-else class="vacio">
                        <v-icon icon="mdi-heart-plus-outline" size="44" color="pink-darken-1" />
                        <h3 class="font-display text-h5 mt-3">Tu lista de deseos está vacía</h3>
                        <p class="text-medium-emphasis">Pulsa el corazón de cualquier libro para guardarlo aquí.</p>
                        <v-btn to="/catalogo" color="primary" rounded="pill" class="mt-4">Descubrir libros</v-btn>
                    </div>
                </v-window-item>

                <!-- -------- Club -------- -->
                <v-window-item value="club">
                    <div v-if="club" class="club">
                        <!-- Niveles -->
                        <div class="niveles">
                            <div
                                v-for="(n, i) in nivel.niveles"
                                :key="n.nombre"
                                class="nivel"
                                :class="{ alcanzado: club.puntos_historicos >= n.desde, actual: i + 1 === nivel.actual.numero }"
                                :style="{ '--color': n.color }"
                            >
                                <span class="nivel__icono"><v-icon :icon="n.icono" size="24" /></span>
                                <strong class="font-display">{{ n.nombre }}</strong>
                                <small>{{ n.desde }} pts</small>
                                <span v-if="i + 1 === nivel.actual.numero" class="nivel__tu">Estás aquí</span>
                            </div>
                        </div>

                        <!-- Insignias -->
                        <h3 class="club__titulo font-display">Insignias</h3>
                        <div class="insignias">
                            <div v-for="ins in club.insignias" :key="ins.clave" class="insignia" :class="{ lograda: ins.logrado }">
                                <span class="insignia__medalla"><v-icon :icon="ins.logrado ? ins.icono : 'mdi-lock-outline'" size="28" /></span>
                                <strong>{{ ins.nombre }}</strong>
                                <small>{{ ins.descripcion }}</small>
                                <span v-if="!ins.logrado && ins.progreso" class="insignia__progreso">{{ ins.progreso }}</span>
                            </div>
                        </div>

                        <div class="club__dos">
                            <!-- Cómo ganar -->
                            <div class="bloque-club">
                                <h3 class="font-display text-h6 mb-3">Cómo ganar puntos</h3>
                                <ul class="ganar">
                                    <li><v-icon icon="mdi-shopping-outline" /> Comprando <strong>1 punto por cada {{ dinero(club.reglas.por_cada) }}</strong></li>
                                    <li><v-icon icon="mdi-comment-quote-outline" /> Reseñando un libro <strong>+{{ club.reglas.resena }}</strong></li>
                                    <li>
                                        <v-icon icon="mdi-puzzle-outline" /> Acertando en <router-link to="/juego">Primeras líneas</router-link>
                                        <strong>+{{ club.reglas.juego_acierto }}</strong> (hasta {{ club.reglas.juego_max_diario }} al día)
                                    </li>
                                    <li><v-icon icon="mdi-ticket-percent-outline" /> Canjéalos en la caja: <strong>100 puntos = {{ dinero(100 * club.reglas.valor_canje) }}</strong></li>
                                </ul>
                            </div>

                            <!-- Movimientos -->
                            <div class="bloque-club">
                                <h3 class="font-display text-h6 mb-3">Últimos movimientos</h3>
                                <ul class="movimientos">
                                    <li v-for="m in club.movimientos" :key="m.id">
                                        <span class="movimientos__icono" :class="m.puntos > 0 ? 'mas' : 'menos'">
                                            <v-icon :icon="ICONOS_MOTIVO[m.motivo] ?? 'mdi-star-outline'" size="18" />
                                        </span>
                                        <span class="flex-grow-1">
                                            {{ m.concepto }}
                                            <small class="d-block text-medium-emphasis">{{ fecha(m.created_at) }}</small>
                                        </span>
                                        <strong :class="m.puntos > 0 ? 'text-success' : 'text-error'">{{ m.puntos > 0 ? '+' : '' }}{{ m.puntos }}</strong>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </v-window-item>

                <!-- -------- Ajustes -------- -->
                <v-window-item value="ajustes">
                    <div class="ajustes">
                        <div class="ajustes__bloque">
                            <h3 class="font-display text-h6 mb-1">Mis datos</h3>
                            <dl class="datos-socio">
                                <div><dt>Nombre</dt><dd>{{ socio.socio?.nombre }} {{ socio.socio?.apellido }}</dd></div>
                                <div><dt>Correo</dt><dd>{{ socio.socio?.email || '—' }}</dd></div>
                                <div><dt>Teléfono</dt><dd>{{ socio.socio?.telefono || '—' }}</dd></div>
                            </dl>
                        </div>

                        <div class="ajustes__bloque">
                            <h3 class="font-display text-h6 mb-1">Cambiar contraseña</h3>
                            <p class="text-medium-emphasis text-body-2 mb-4">Mínimo 8 caracteres.</p>
                            <v-form ref="formClave" @submit.prevent="cambiarClave">
                                <v-text-field v-model="clave.actual" label="Contraseña actual" type="password" variant="outlined" rounded="lg"
                                    autocomplete="current-password" :error-messages="erroresClave.actual" :rules="[requerido]" class="mb-1" />
                                <v-text-field v-model="clave.password" label="Nueva contraseña" type="password" variant="outlined" rounded="lg"
                                    autocomplete="new-password" :error-messages="erroresClave.password" :rules="[requerido, (v) => v.length >= 8 || 'Mínimo 8 caracteres']" class="mb-1" />
                                <v-text-field v-model="clave.password_confirmation" label="Repite la nueva contraseña" type="password" variant="outlined" rounded="lg"
                                    autocomplete="new-password" :rules="[(v) => v === clave.password || 'No coincide']" />
                                <v-btn type="submit" color="primary" rounded="pill" :loading="guardandoClave" class="mt-2">Guardar contraseña</v-btn>
                            </v-form>
                        </div>
                    </div>
                </v-window-item>
            </v-window>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import http, { erroresValidacion, mensajeError } from '@/api/http';
import sitio from '@/config/sitio';
import { dinero } from '@/utils/moneda';
import { useSocioStore } from '@/stores/socio';
import { useNotifyStore } from '@/stores/notify';
import LibroCard from '@/components/publico/LibroCard.vue';
import LibroPortada from '@/components/publico/LibroPortada.vue';

const socio = useSocioStore();
const notify = useNotifyStore();
const route = useRoute();
const router = useRouter();

const ESTADOS = { pendiente: 'Pendiente de pago', pagado: 'Preparando', enviado: 'En camino', entregado: 'Entregado', cancelado: 'Cancelado' };
const ICONOS_MOTIVO = { compra: 'mdi-shopping-outline', canje: 'mdi-ticket-percent-outline', resena: 'mdi-comment-quote-outline', juego: 'mdi-puzzle-outline', bienvenida: 'mdi-gift-outline', ajuste: 'mdi-swap-horizontal', mente: 'mdi-brain' };
const PESTANAS = ['pedidos', 'favoritos', 'club', 'ajustes'];

const pestana = ref(PESTANAS.includes(route.query.pestana) ? route.query.pestana : 'pedidos');
const cargando = ref(true);
const pedidos = ref([]);
const favoritos = ref([]);
const club = ref(null);

watch(pestana, (p) => router.replace({ query: p === 'pedidos' ? {} : { pestana: p } }));
watch(() => route.query.pestana, (p) => {
    if (PESTANAS.includes(p) && p !== pestana.value) pestana.value = p;
});
// Al quitar un favorito desde la tarjeta, sacarlo de la lista
watch(() => socio.favoritos, (ids) => {
    favoritos.value = favoritos.value.filter((l) => ids.has(l.id));
});

const nivel = computed(() => club.value?.nivel);
const insigniasLogradas = computed(() => club.value?.insignias.filter((i) => i.logrado).length ?? 0);

const saludo = computed(() => {
    const h = new Date().getHours();
    return h < 6 ? 'Buenas noches' : h < 13 ? 'Buenos días' : h < 21 ? 'Buenas tardes' : 'Buenas noches';
});

const resumenTexto = computed(() => {
    if (!club.value) return 'Cargando tu cuenta…';
    const enCamino = pedidos.value.filter((p) => ['pagado', 'enviado'].includes(p.estado)).length;
    if (enCamino) return `Tienes ${enCamino === 1 ? 'un pedido en camino' : `${enCamino} pedidos en camino`}. ¡Ya casi puedes empezar a leer!`;
    if (nivel.value?.siguiente) return `Te faltan ${nivel.value.faltan} puntos para ser «${nivel.value.siguiente.nombre}». ¡Sigue leyendo!`;
    return 'Eres una leyenda de las letras. Gracias por leer con nosotros.';
});

const fecha = (s) => new Date(s).toLocaleDateString(sitio.locale, { day: 'numeric', month: 'short', year: 'numeric' });

async function cargar() {
    try {
        const [p, f, c] = await Promise.all([http.get('/portal/pedidos'), http.get('/portal/favoritos'), http.get('/portal/club')]);
        pedidos.value = p.data;
        favoritos.value = f.data;
        club.value = c.data;
        socio.fijarPuntos(c.data.puntos);
    } catch (e) {
        if (e.response?.status === 401) {
            socio.socio = null;
            router.replace({ name: 'acceso', query: { redirect: route.fullPath } });
        } else {
            notify.error(mensajeError(e, 'No se pudo cargar tu cuenta.'));
        }
    } finally {
        cargando.value = false;
    }
}

// ---- Contraseña ----
const formClave = ref(null);
const clave = reactive({ actual: '', password: '', password_confirmation: '' });
const erroresClave = ref({});
const guardandoClave = ref(false);
const requerido = (v) => !!v || 'Campo obligatorio';

async function cambiarClave() {
    const { valid } = await formClave.value.validate();
    if (!valid) return;
    guardandoClave.value = true;
    erroresClave.value = {};
    try {
        await http.put('/portal/password', clave);
        notify.exito('Contraseña actualizada.');
        Object.assign(clave, { actual: '', password: '', password_confirmation: '' });
        formClave.value.resetValidation();
    } catch (e) {
        erroresClave.value = erroresValidacion(e);
        if (!Object.keys(erroresClave.value).length) notify.error(mensajeError(e));
    } finally {
        guardandoClave.value = false;
    }
}

onMounted(cargar);
</script>

<style scoped>
.cabecera {
    padding: 120px 0 48px;
    background:
        radial-gradient(700px 380px at 0% 0%, rgba(var(--v-theme-primary), 0.13), transparent 70%),
        radial-gradient(500px 300px at 100% 100%, rgba(var(--v-theme-secondary), 0.12), transparent 70%);
}

.cabecera__grid {
    display: grid;
    gap: 40px;
    align-items: center;
}

@media (min-width: 960px) {
    .cabecera__grid {
        grid-template-columns: 1.4fr 1fr;
    }
}

.cabecera__titulo {
    margin: 10px 0 12px;
    font-size: clamp(2.1rem, 4.4vw, 3.2rem);
    font-weight: 600;
    line-height: 1.08;
    letter-spacing: -0.02em;
}

.cabecera__texto {
    max-width: 560px;
    font-size: 1.08rem;
    line-height: 1.65;
    color: rgba(var(--v-theme-on-background), 0.72);
}

.cifras {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 36px;
    margin-top: 28px;
}

.cifra strong {
    display: block;
    font-size: 2.2rem;
    font-weight: 600;
    line-height: 1.1;
    color: rgb(var(--v-theme-primary));
}

.cifra span {
    font-size: 0.88rem;
    color: rgba(var(--v-theme-on-background), 0.62);
}

/* Carnet */
.carnet {
    --nivel: #5FB3A1;
    position: relative;
    overflow: hidden;
    max-width: 420px;
    width: 100%;
    aspect-ratio: 1.586;
    justify-self: center;
    padding: 24px 26px;
    border-radius: 20px;
    color: #fff;
    background:
        radial-gradient(120% 140% at 100% 0%, color-mix(in srgb, var(--nivel) 55%, transparent), transparent 55%),
        linear-gradient(135deg, #1E5B4F 0%, #123A31 60%, #0C2620 100%);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.12), 0 30px 60px -24px rgba(18, 58, 49, 0.65);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transform: rotate(-2deg);
    transition: transform 0.4s ease;
}

.carnet:hover {
    transform: rotate(0) translateY(-4px);
}

.carnet__brillo {
    position: absolute;
    inset: 0;
    background: linear-gradient(115deg, transparent 30%, rgba(255, 255, 255, 0.12) 45%, transparent 60%);
    pointer-events: none;
}

.carnet__fila {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.carnet__fila--pie {
    margin-top: 8px;
    font-size: 0.74rem;
    opacity: 0.8;
}

.carnet__marca {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    font-size: 0.92rem;
}

.carnet__tipo {
    padding: 3px 10px;
    border-radius: 999px;
    border: 1px solid rgba(232, 194, 122, 0.6);
    color: #E8C27A;
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 0.16em;
    text-transform: uppercase;
}

.carnet__nivel {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px 4px 8px;
    border-radius: 999px;
    background: color-mix(in srgb, var(--nivel) 40%, transparent);
    font-size: 0.8rem;
    font-weight: 600;
}

.carnet__nombre {
    margin-top: 8px;
    font-size: clamp(1.35rem, 3.2vw, 1.7rem);
    font-weight: 500;
}

.carnet__progreso {
    height: 6px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.18);
    overflow: hidden;
}

.carnet__progreso span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, #E8C27A, var(--nivel));
    transition: width 1s ease;
}

/* Pestañas */
.pestanas {
    border-bottom: 1px solid rgba(var(--v-theme-on-background), 0.1);
}

.cargando {
    display: grid;
    place-items: center;
    padding: 80px 0;
}

/* Pedidos */
.lista-pedidos {
    display: grid;
    gap: 14px;
}

.pedido-fila {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 18px 20px;
    border-radius: 20px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    transition: box-shadow 0.25s ease, transform 0.25s ease;
}

.pedido-fila:hover {
    transform: translateY(-2px);
    box-shadow: 0 18px 40px -26px rgba(0, 0, 0, 0.4);
}

.pedido-fila__portadas {
    position: relative;
    flex: none;
    width: 92px;
    height: 78px;
}

.pedido-fila__portada {
    position: absolute;
    bottom: 0;
    left: calc(var(--i) * 20px);
    width: 50px;
    transform: rotate(calc((var(--i) - 1) * 6deg));
    z-index: calc(3 - var(--i));
}

.pedido-fila__info {
    flex: 1;
    min-width: 0;
}

.pedido-fila__info strong {
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.pedido-fila__total {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    white-space: nowrap;
}

.pedido-fila__total strong {
    font-size: 1.3rem;
}

.pedido-fila__total span {
    color: rgb(var(--v-theme-secondary));
    font-weight: 600;
}

@media (max-width: 599px) {
    .pedido-fila__portadas {
        display: none;
    }
}

.estado {
    display: inline-block;
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 700;
    background: rgba(var(--v-theme-on-surface), 0.08);
}

.estado--pagado,
.estado--pendiente { background: rgba(var(--v-theme-warning), 0.15); color: rgb(var(--v-theme-warning)); }
.estado--enviado { background: rgba(var(--v-theme-info), 0.14); color: rgb(var(--v-theme-info)); }
.estado--entregado { background: rgba(var(--v-theme-success), 0.14); color: rgb(var(--v-theme-success)); }
.estado--cancelado { background: rgba(var(--v-theme-error), 0.12); color: rgb(var(--v-theme-error)); }

/* Favoritos */
.rejilla {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 32px 22px;
}

/* Club */
.niveles {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 14px;
}

.nivel {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    padding: 22px 12px 18px;
    border-radius: 20px;
    text-align: center;
    background: rgb(var(--v-theme-surface));
    border: 2px solid transparent;
    opacity: 0.55;
    filter: grayscale(0.7);
}

.nivel.alcanzado {
    opacity: 1;
    filter: none;
}

.nivel.actual {
    border-color: var(--color);
    box-shadow: 0 20px 40px -26px var(--color);
}

.nivel__icono {
    display: grid;
    place-items: center;
    width: 50px;
    height: 50px;
    margin-bottom: 8px;
    border-radius: 50%;
    background: color-mix(in srgb, var(--color) 18%, transparent);
    color: var(--color);
}

.nivel small {
    color: rgba(var(--v-theme-on-surface), 0.6);
}

.nivel__tu {
    position: absolute;
    top: -10px;
    padding: 2px 10px;
    border-radius: 999px;
    background: var(--color);
    color: #fff;
    font-size: 0.7rem;
    font-weight: 700;
}

.club__titulo {
    margin: 40px 0 16px;
    font-size: 1.5rem;
    font-weight: 600;
}

.insignias {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 14px;
}

.insignia {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    padding: 20px 12px;
    border-radius: 20px;
    text-align: center;
    background: rgb(var(--v-theme-surface));
    border: 1px dashed rgba(var(--v-theme-on-surface), 0.16);
}

.insignia small {
    font-size: 0.78rem;
    color: rgba(var(--v-theme-on-surface), 0.6);
}

.insignia__medalla {
    display: grid;
    place-items: center;
    width: 64px;
    height: 64px;
    margin-bottom: 8px;
    border-radius: 50%;
    background: rgba(var(--v-theme-on-surface), 0.06);
    color: rgba(var(--v-theme-on-surface), 0.35);
}

.insignia.lograda {
    border-style: solid;
    border-color: rgba(232, 169, 58, 0.45);
}

.insignia.lograda .insignia__medalla {
    background: radial-gradient(circle at 30% 30%, #FDE68A, #E8A93A 60%, #B7791F);
    color: #fff;
    box-shadow: 0 10px 20px -8px rgba(183, 121, 31, 0.7), inset 0 -3px 0 rgba(0, 0, 0, 0.15);
}

.insignia__progreso {
    margin-top: 6px;
    padding: 2px 10px;
    border-radius: 999px;
    background: rgba(var(--v-theme-primary), 0.1);
    color: rgb(var(--v-theme-primary));
    font-size: 0.74rem;
    font-weight: 700;
}

.club__dos {
    display: grid;
    gap: 20px;
    margin-top: 32px;
}

@media (min-width: 960px) {
    .club__dos {
        grid-template-columns: 1fr 1fr;
    }
}

.bloque-club {
    padding: 24px;
    border-radius: 20px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
}

.ganar,
.movimientos {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 12px;
}

.ganar li {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px 10px;
    line-height: 1.5;
}

.ganar a {
    color: rgb(var(--v-theme-primary));
}

.movimientos li {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.92rem;
}

.movimientos__icono {
    flex: none;
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 50%;
}

.movimientos__icono.mas {
    background: rgba(var(--v-theme-success), 0.12);
    color: rgb(var(--v-theme-success));
}

.movimientos__icono.menos {
    background: rgba(var(--v-theme-error), 0.1);
    color: rgb(var(--v-theme-error));
}

/* Ajustes */
.ajustes {
    display: grid;
    gap: 24px;
}

@media (min-width: 960px) {
    .ajustes {
        grid-template-columns: 1fr 1fr;
    }
}

.ajustes__bloque {
    padding: 28px;
    border-radius: 20px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
}

.datos-socio {
    display: grid;
    gap: 12px;
    margin-top: 16px;
}

.datos-socio div {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding-bottom: 10px;
    border-bottom: 1px solid rgba(var(--v-theme-on-surface), 0.06);
}

.datos-socio dt {
    color: rgba(var(--v-theme-on-surface), 0.6);
}

.datos-socio dd {
    font-weight: 500;
    text-align: right;
    word-break: break-word;
}

.vacio {
    padding: 56px 24px;
    text-align: center;
    border-radius: 20px;
    border: 1px dashed rgba(var(--v-theme-on-background), 0.15);
}

.vacio p {
    max-width: 440px;
    margin: 6px auto 0;
}

@media (prefers-reduced-motion: reduce) {
    .carnet {
        transform: none;
    }
}
</style>
