<template>
    <div class="marcador-juego" :class="{ 'marcador-juego--doble': oportunidades && contador }">
        <!-- Oportunidades: fallos que aún se pueden cometer -->
        <div
            v-if="oportunidades"
            class="medidor"
            :class="{ 'medidor--justo': oportunidades.restantes <= 1, 'medidor--agotado': !oportunidades.restantes, 'medidor--golpe': golpe }"
            :aria-label="`${oportunidades.restantes} de ${oportunidades.total} oportunidades`"
        >
            <span class="medidor__titulo"><v-icon icon="mdi-heart" size="16" color="#E11D48" /> Oportunidades</span>
            <span class="medidor__valor"><strong>{{ oportunidades.restantes }}</strong> de {{ oportunidades.total }}</span>
            <span v-if="oportunidades.total <= 12" class="medidor__vidas">
                <v-icon
                    v-for="n in oportunidades.total"
                    :key="n"
                    :icon="n <= oportunidades.restantes ? 'mdi-heart' : 'mdi-heart-outline'"
                    size="16"
                    color="#E11D48"
                />
            </span>
            <span v-else class="medidor__barra medidor__barra--vidas">
                <span :style="{ width: `${(oportunidades.restantes / oportunidades.total) * 100}%` }" />
            </span>
        </div>

        <!-- Contador genérico (movimientos, intentos…) -->
        <div
            v-if="contador"
            class="medidor"
            :class="{ 'medidor--justo': justo, 'medidor--agotado': !contador.restantes }"
            :aria-label="`${contador.restantes} de ${contador.total} ${contador.titulo.toLowerCase()} restantes`"
        >
            <span class="medidor__titulo"><v-icon :icon="contador.icono" size="16" /> {{ contador.titulo }}</span>
            <span class="medidor__valor"><strong>{{ contador.restantes }}</strong> de {{ contador.total }}</span>
            <span class="medidor__barra">
                <span :style="{ width: `${(contador.restantes / (contador.total || 1)) * 100}%` }" />
            </span>
        </div>
    </div>
</template>

<script setup>
// Marcador común de «Mente activa»: oportunidades restantes y, opcionalmente, otro contador con límite
import { computed } from 'vue';

const props = defineProps({
    /** { restantes, total } */
    oportunidades: { type: Object, default: null },
    /** { titulo, icono, restantes, total } */
    contador: { type: Object, default: null },
    /** Sacudida breve al perder una oportunidad */
    golpe: { type: Boolean, default: false },
});

// Se avisa cuando queda el 15 % o menos (como mínimo, con 2 restantes)
const justo = computed(() => props.contador && props.contador.restantes <= Math.max(2, props.contador.total * 0.15));
</script>

<style scoped>
.marcador-juego {
    display: grid;
    gap: 10px;
    max-width: 380px;
}

.marcador-juego--doble {
    grid-template-columns: 1fr 1fr;
    max-width: 640px;
}

.medidor {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 10px 14px;
    border-radius: 16px;
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-theme-on-surface), 0.1);
    transition: background-color 0.3s ease, border-color 0.3s ease;
}

.medidor__titulo {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    opacity: 0.75;
}

.medidor__valor {
    font-variant-numeric: tabular-nums;
}

.medidor__valor strong {
    display: inline-block;
    font-size: 1.7rem;
    line-height: 1;
}

.medidor__vidas {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 1px;
}

.medidor__barra {
    height: 6px;
    border-radius: 999px;
    background: rgba(var(--v-theme-on-surface), 0.08);
    overflow: hidden;
}

.medidor__barra span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: rgb(var(--v-theme-primary));
    transition: width 0.25s ease;
}

.medidor__barra--vidas span {
    background: #E11D48;
}

.medidor--justo {
    background: #FFF4E5;
    border-color: #F5B66B;
    color: #7A3E00;
}

.medidor--justo .medidor__barra span {
    background: #E65100;
}

.medidor--justo .medidor__valor strong {
    animation: latido 1s ease-in-out infinite;
}

.medidor--agotado {
    background: rgba(var(--v-theme-error), 0.1);
    border-color: rgb(var(--v-theme-error));
    color: inherit;
}

.medidor--golpe {
    animation: sacudir 0.45s ease;
}

@keyframes latido {
    50% { transform: scale(1.15); }
}

@keyframes sacudir {
    20%, 60% { transform: translateX(-4px); }
    40%, 80% { transform: translateX(4px); }
}

@media (prefers-reduced-motion: reduce) {
    .medidor--golpe,
    .medidor--justo .medidor__valor strong {
        animation: none;
    }
}
</style>
