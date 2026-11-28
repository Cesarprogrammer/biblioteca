<template>
    <div
        class="portada"
        :class="[`motivo-${motivo}`, { 'portada--imagen': mostrarImagen }]"
        :style="estilo"
        role="img"
        :aria-label="`Portada de ${libro.titulo}`"
    >
        <img v-if="mostrarImagen" :src="libro.portada_url" alt="" loading="lazy" @error="fallo = true" />
        <template v-else>
            <div class="portada__motivo" aria-hidden="true" />
            <div class="portada__contenido">
                <span class="portada__cat">{{ libro.categoria?.nombre }}</span>
                <div>
                    <span class="portada__titulo font-display">{{ libro.titulo }}</span>
                    <span class="portada__regla" />
                </div>
                <span class="portada__autor">{{ libro.autor?.nombre }}</span>
            </div>
        </template>
        <div class="portada__lomo" aria-hidden="true" />
        <div class="portada__brillo" aria-hidden="true" />
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    libro: { type: Object, required: true },
});

// [fondo oscuro, fondo claro, acento]
const PALETAS = [
    ['#163A30', '#2C5E4F', '#E8C27A'],
    ['#4E1A25', '#7D2F3D', '#F2D4A4'],
    ['#18264A', '#2F4775', '#F3B562'],
    ['#33244A', '#5A4078', '#EBCBF2'],
    ['#6B3E14', '#A0652B', '#FFF0D2'],
    ['#123B4A', '#226A80', '#FFD68C'],
    ['#232323', '#414141', '#E4B363'],
    ['#7E3324', '#B5533B', '#FBE3C8'],
];

const fallo = ref(false);
watch(() => props.libro.portada_url, () => (fallo.value = false));

const mostrarImagen = computed(() => !!props.libro.portada_url && !fallo.value);

const hash = computed(() => {
    let h = 0;
    for (const c of props.libro.titulo ?? '') h = (h * 31 + c.charCodeAt(0)) >>> 0;
    return h;
});

const motivo = computed(() => hash.value % 4);

const estilo = computed(() => {
    const [c1, c2, ac] = PALETAS[hash.value % PALETAS.length];
    return { '--c1': c1, '--c2': c2, '--ac': ac };
});
</script>

<style scoped>
.portada {
    position: relative;
    width: 100%;
    aspect-ratio: 2 / 3;
    border-radius: 3px 8px 8px 3px;
    overflow: hidden;
    background: linear-gradient(155deg, var(--c2), var(--c1) 70%);
    color: var(--ac);
    box-shadow:
        0 1px 1px rgba(0, 0, 0, 0.12),
        0 10px 24px -8px rgba(0, 0, 0, 0.35),
        0 24px 48px -24px rgba(0, 0, 0, 0.35);
    container-type: inline-size;
    isolation: isolate;
}

.portada img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.portada__contenido {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 12cqi 10cqi 11cqi 14cqi;
    z-index: 2;
}

.portada__cat {
    font-size: max(7px, 5.2cqi);
    font-weight: 600;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    opacity: 0.8;
}

.portada__titulo {
    display: -webkit-box;
    -webkit-line-clamp: 5;
    -webkit-box-orient: vertical;
    overflow: hidden;
    font-size: max(11px, 11.5cqi);
    font-weight: 600;
    line-height: 1.08;
    color: #fff;
    text-wrap: balance;
}

.portada__regla {
    display: block;
    width: 22cqi;
    height: 2px;
    margin-top: 6cqi;
    background: var(--ac);
}

.portada__autor {
    font-size: max(8px, 6.2cqi);
    font-weight: 500;
    letter-spacing: 0.04em;
    opacity: 0.9;
}

/* Lomo: sombra y pliegue del lado izquierdo */
.portada__lomo {
    position: absolute;
    inset: 0 auto 0 0;
    width: 7%;
    background: linear-gradient(
        90deg,
        rgba(0, 0, 0, 0.35),
        rgba(255, 255, 255, 0.12) 45%,
        rgba(0, 0, 0, 0.18) 60%,
        transparent
    );
    z-index: 3;
    pointer-events: none;
}

.portada__brillo {
    position: absolute;
    inset: 0;
    background: linear-gradient(115deg, rgba(255, 255, 255, 0.14), transparent 40%);
    z-index: 3;
    pointer-events: none;
}

.portada--imagen .portada__brillo {
    background: linear-gradient(115deg, rgba(255, 255, 255, 0.1), transparent 35%);
}

/* Motivos decorativos */
.portada__motivo {
    position: absolute;
    inset: 0;
    z-index: 1;
    pointer-events: none;
}

.motivo-0 .portada__motivo {
    /* doble marco */
    inset: 6cqi 6cqi 6cqi 10cqi;
    border: 1px solid color-mix(in srgb, var(--ac) 55%, transparent);
    outline: 1px solid color-mix(in srgb, var(--ac) 25%, transparent);
    outline-offset: 3cqi;
}

.motivo-1 .portada__motivo {
    /* sol */
    background:
        radial-gradient(circle at 84% 84%, color-mix(in srgb, var(--ac) 30%, transparent) 0 15cqi, transparent 15.5cqi),
        radial-gradient(circle at 84% 84%, transparent 0 19cqi, color-mix(in srgb, var(--ac) 22%, transparent) 19cqi 19.6cqi, transparent 20cqi);
}

.motivo-2 .portada__motivo {
    /* franjas */
    background: repeating-linear-gradient(
        -45deg,
        transparent 0 6cqi,
        color-mix(in srgb, var(--ac) 10%, transparent) 6cqi 7cqi
    );
}

.motivo-3 .portada__motivo {
    /* banda */
    background: linear-gradient(
        180deg,
        transparent 58%,
        color-mix(in srgb, var(--ac) 22%, transparent) 58% 61%,
        transparent 61% 64%,
        color-mix(in srgb, var(--ac) 22%, transparent) 64% 65%,
        transparent 65%
    );
}
</style>
