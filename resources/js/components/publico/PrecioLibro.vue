<template>
    <span class="precio" :class="`precio--${tam}`">
        <span class="precio__final" :class="{ 'precio__final--oferta': rebajado }">{{ dinero(final) }}</span>
        <s v-if="rebajado" class="precio__antes">{{ dinero(libro.precio) }}</s>
        <span v-if="rebajado && conPorcentaje" class="precio__etiqueta">−{{ porcentaje(libro.precio, final) }}%</span>
    </span>
</template>

<script setup>
import { computed } from 'vue';
import { dinero, porcentaje } from '@/utils/moneda';

const props = defineProps({
    libro: { type: Object, required: true },
    tam: { type: String, default: 'normal' }, // normal | grande
    conPorcentaje: { type: Boolean, default: true },
});

const final = computed(() => props.libro.precio_final ?? props.libro.precio);
const rebajado = computed(() => final.value < props.libro.precio);
</script>

<style scoped>
.precio {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 4px 8px;
}

.precio__final {
    font-weight: 700;
    font-size: 1.02rem;
    color: rgb(var(--v-theme-on-surface));
}

.precio__final--oferta {
    color: #C2410C;
}

.precio__antes {
    font-size: 0.82rem;
    color: rgba(var(--v-theme-on-surface), 0.5);
}

.precio__etiqueta {
    padding: 1px 7px;
    border-radius: 999px;
    background: #C2410C;
    color: #fff;
    font-size: 0.72rem;
    font-weight: 700;
}

.precio--grande .precio__final {
    font-family: 'Fraunces', Georgia, serif;
    font-size: 2.3rem;
    font-weight: 600;
    letter-spacing: -0.01em;
}

.precio--grande .precio__antes {
    font-size: 1.05rem;
}

.precio--grande .precio__etiqueta {
    font-size: 0.85rem;
    padding: 3px 10px;
}
</style>
