<template>
    <v-dialog :model-value="modelValue" max-width="540" @update:model-value="emit('update:modelValue', $event)">
        <v-card rounded="xl" class="final" :style="{ '--tono': tono }">
            <div v-if="estrellas !== null" class="final__estrellas" :aria-label="`${estrellas} de 3 estrellas`">
                <v-icon v-for="n in 3" :key="n" :icon="n <= estrellas ? 'mdi-star' : 'mdi-star-outline'" size="44" :color="n <= estrellas ? 'amber-darken-1' : 'grey-lighten-1'" />
            </div>
            <span v-else class="final__icono"><v-icon :icon="icono" size="44" /></span>

            <h2 class="font-display text-h4">{{ titulo }}</h2>
            <p class="text-medium-emphasis mt-2">{{ resumen }}</p>

            <v-alert v-if="resultado?.puntos_ganados" type="success" variant="tonal" rounded="lg" class="mt-4 text-left" icon="mdi-star-four-points">
                ¡Has ganado <strong>{{ resultado.puntos_ganados }} puntos</strong> del club!
            </v-alert>
            <v-alert v-else-if="resultado?.sinSesion" type="info" variant="tonal" rounded="lg" class="mt-4 text-left">
                <router-link :to="{ name: 'acceso', query: { modo: 'registro', redirect: ruta } }">Crea tu cuenta</router-link>
                y cada partida sumará puntos para tus libros.
            </v-alert>
            <v-alert v-else-if="resultado?.motivo" type="info" variant="tonal" rounded="lg" class="mt-4 text-left">{{ resultado.motivo }}</v-alert>

            <slot />

            <div class="d-flex flex-wrap justify-center ga-2 mt-6">
                <v-btn color="primary" rounded="pill" prepend-icon="mdi-refresh" @click="emit('otra')">Otra partida</v-btn>
                <v-btn to="/mente" variant="tonal" rounded="pill" prepend-icon="mdi-brain">Más juegos</v-btn>
            </div>
        </v-card>
    </v-dialog>
</template>

<script setup>
// Diálogo final común: valoración, resumen y puntos del club
defineProps({
    modelValue: { type: Boolean, default: false },
    titulo: { type: String, required: true },
    resumen: { type: String, default: '' },
    /** 0–3, o null para mostrar el icono */
    estrellas: { type: Number, default: null },
    icono: { type: String, default: 'mdi-trophy-variant' },
    tono: { type: String, default: '#2F7FC1' },
    /** Respuesta de completarActividad(), o { motivo } si no hubo premio */
    resultado: { type: Object, default: null },
    /** Ruta del juego, para volver tras crear la cuenta */
    ruta: { type: String, required: true },
});

const emit = defineEmits(['update:modelValue', 'otra']);
</script>

<style scoped>
.final {
    padding: 28px;
    text-align: center;
}

.final__estrellas {
    display: flex;
    justify-content: center;
    gap: 4px;
    margin-bottom: 8px;
}

.final__icono {
    display: inline-grid;
    place-items: center;
    width: 84px;
    height: 84px;
    margin-bottom: 12px;
    border-radius: 50%;
    background: var(--tono);
    color: #fff;
}

.final a {
    color: rgb(var(--v-theme-primary));
    font-weight: 600;
}
</style>
