<template>
    <div class="selector" role="group" :aria-label="etiqueta">
        <span class="selector__etiqueta">
            {{ etiqueta }}
            <small v-if="multiple" class="selector__ayuda">puedes combinar varios</small>
        </span>
        <v-chip-group
            :model-value="modelValue"
            mandatory
            :multiple="multiple"
            selected-class="selector__activo"
            column
            @update:model-value="cambiar"
        >
            <v-chip v-for="(o, k) in opciones" :key="k" :value="k" :prepend-icon="o.icono" variant="outlined" rounded="pill" filter>
                {{ o.nombre }}
            </v-chip>
        </v-chip-group>
    </div>
</template>

<script setup>
// Fichas de selección (tema, nivel…) que se acomodan en varias líneas.
// Con «multiple», el v-model es una lista y siempre queda al menos una opción elegida.
defineProps({
    modelValue: { type: [String, Array], required: true },
    /** { clave: { nombre, icono } } */
    opciones: { type: Object, required: true },
    etiqueta: { type: String, default: 'Tema' },
    multiple: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'cambio']);

function cambiar(valor) {
    emit('update:modelValue', valor);
    emit('cambio', valor);
}
</script>

<style scoped>
.selector {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 4px 12px;
}

.selector__etiqueta {
    display: flex;
    flex-direction: column;
    min-width: 48px;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: rgba(var(--v-theme-on-background), 0.6);
}

.selector__ayuda {
    font-size: 0.68rem;
    font-weight: 500;
    letter-spacing: 0;
    text-transform: none;
}

.selector :deep(.v-chip-group) {
    flex: 1;
    min-width: 0;
}

.selector :deep(.selector__activo) {
    background: rgb(var(--v-theme-primary));
    border-color: rgb(var(--v-theme-primary));
    color: rgb(var(--v-theme-on-primary));
}
</style>
