<template>
    <v-dialog v-model="visible" max-width="440" persistent>
        <v-card rounded="lg">
            <v-card-title class="d-flex align-center ga-2 pt-4">
                <v-icon :icon="icono" :color="color" />
                {{ titulo }}
            </v-card-title>
            <v-card-text>{{ mensaje }}</v-card-text>
            <v-card-actions>
                <v-spacer />
                <v-btn variant="text" @click="responder(false)">Cancelar</v-btn>
                <v-btn :color="color" variant="flat" @click="responder(true)">{{ textoConfirmar }}</v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>

<script setup>
import { ref } from 'vue';

const visible = ref(false);
const titulo = ref('');
const mensaje = ref('');
const textoConfirmar = ref('Aceptar');
const color = ref('primary');
const icono = ref('mdi-help-circle-outline');
let resolver = null;

/** Abre el diálogo y devuelve una promesa con true/false. */
function abrir(opciones) {
    titulo.value = opciones.titulo ?? '¿Está seguro?';
    mensaje.value = opciones.mensaje ?? '';
    textoConfirmar.value = opciones.textoConfirmar ?? 'Aceptar';
    color.value = opciones.color ?? 'primary';
    icono.value = opciones.icono ?? 'mdi-help-circle-outline';
    visible.value = true;
    return new Promise((resolve) => {
        resolver = resolve;
    });
}

function responder(valor) {
    visible.value = false;
    resolver?.(valor);
}

defineExpose({ abrir });
</script>
