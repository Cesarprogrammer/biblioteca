<template>
    <!-- Solo lectura -->
    <span v-if="!editable" class="estrellas" :style="{ '--tam': `${tam}px` }" role="img" :aria-label="`${redondeo} de 5 estrellas`">
        <span class="estrellas__fondo">★★★★★</span>
        <span class="estrellas__relleno" :style="{ width: `${(valor / 5) * 100}%` }">★★★★★</span>
    </span>

    <!-- Para puntuar -->
    <span v-else class="estrellas estrellas--editable" :style="{ '--tam': `${tam}px` }" role="radiogroup" aria-label="Puntuación">
        <button
            v-for="n in 5"
            :key="n"
            type="button"
            role="radio"
            :aria-checked="modelValue === n"
            :aria-label="`${n} ${n === 1 ? 'estrella' : 'estrellas'}`"
            :class="{ activa: n <= (hover || modelValue) }"
            @mouseenter="hover = n"
            @mouseleave="hover = 0"
            @click="$emit('update:modelValue', n)"
        >
            ★
        </button>
    </span>
</template>

<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    valor: { type: Number, default: 0 },
    modelValue: { type: Number, default: 0 },
    editable: { type: Boolean, default: false },
    tam: { type: Number, default: 16 },
});
defineEmits(['update:modelValue']);

const hover = ref(0);
const redondeo = computed(() => Math.round(props.valor * 10) / 10);
</script>

<style scoped>
.estrellas {
    position: relative;
    display: inline-block;
    font-size: var(--tam);
    line-height: 1;
    letter-spacing: 1px;
    white-space: nowrap;
}

.estrellas__fondo {
    color: rgba(var(--v-theme-on-surface), 0.16);
}

.estrellas__relleno {
    position: absolute;
    inset: 0 auto 0 0;
    overflow: hidden;
    color: #E8A93A;
}

.estrellas--editable button {
    padding: 0 2px;
    font-size: var(--tam);
    line-height: 1;
    background: none;
    border: 0;
    cursor: pointer;
    color: rgba(var(--v-theme-on-surface), 0.2);
    transition: transform 0.15s ease, color 0.15s ease;
}

.estrellas--editable button.activa {
    color: #E8A93A;
}

.estrellas--editable button:hover {
    transform: scale(1.2);
}
</style>
