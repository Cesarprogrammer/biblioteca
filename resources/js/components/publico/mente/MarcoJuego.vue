<template>
    <section class="marco" :style="{ '--tono': tono }">
        <div class="contenedor">
            <nav class="migas">
                <router-link to="/mente" class="enlace-limpio"><v-icon icon="mdi-arrow-left" size="16" /> Mente activa</router-link>
            </nav>

            <header class="marco__cabecera">
                <span class="eyebrow">{{ eyebrow }}</span>
                <h1 class="marco__titulo font-display">{{ titulo }}</h1>
                <p class="marco__bajada"><slot name="descripcion" /></p>
            </header>

            <SelectorOpciones :model-value="nivel" :opciones="niveles" etiqueta="Nivel" @update:model-value="cambiar" />
            <p v-if="aviso" class="marco__aviso">
                <v-icon :icon="niveles[nivel].icono" size="18" />
                {{ aviso }}
            </p>

            <div class="marco__juego">
                <slot />
            </div>
        </div>
    </section>
</template>

<script setup>
// Estructura común de los juegos de «Mente activa»: migas, cabecera y selector de nivel
import SelectorOpciones from '@/components/publico/SelectorOpciones.vue';

defineProps({
    eyebrow: { type: String, required: true },
    titulo: { type: String, required: true },
    tono: { type: String, default: '#2F7FC1' },
    nivel: { type: String, required: true },
    niveles: { type: Object, required: true },
    /** Texto que explica la regla especial del nivel elegido */
    aviso: { type: String, default: '' },
});

const emit = defineEmits(['update:nivel', 'cambio-nivel']);

function cambiar(valor) {
    emit('update:nivel', valor);
    emit('cambio-nivel', valor);
}
</script>

<style scoped>
.marco {
    padding: 104px 0 48px;
    background: radial-gradient(800px 400px at 50% 0%, color-mix(in srgb, var(--tono) 12%, transparent), transparent 70%);
}

.migas a {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.9rem;
    color: rgba(var(--v-theme-on-background), 0.65);
}

.marco__cabecera {
    margin: 16px 0 20px;
}

.marco__cabecera .eyebrow {
    color: var(--tono);
}

.marco__titulo {
    margin-top: 6px;
    font-size: clamp(2rem, 4.5vw, 3rem);
    font-weight: 600;
    line-height: 1.1;
}

.marco__bajada {
    margin-top: 8px;
    max-width: 640px;
    line-height: 1.6;
    color: rgba(var(--v-theme-on-background), 0.7);
}

.marco__aviso {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 12px;
    padding: 10px 14px;
    border-radius: 14px;
    background: color-mix(in srgb, var(--tono) 12%, transparent);
    font-size: 0.9rem;
    font-weight: 600;
}

.marco__juego {
    margin-top: 28px;
}
</style>
