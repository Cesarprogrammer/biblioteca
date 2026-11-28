<template>
    <CrudPage
        titulo="Autores"
        entidad="autor"
        endpoint="/autores"
        :cabeceras="cabeceras"
        :campos="campos"
    >
        <template #item.fecha_nacimiento="{ value }">{{ fecha(value) }}</template>
        <template #item.libros_count="{ value }">
            <v-chip size="small" variant="tonal">{{ value }}</v-chip>
        </template>
    </CrudPage>
</template>

<script setup>
import CrudPage from '@/components/CrudPage.vue';
import { fecha } from '@/utils/formato';

const cabeceras = [
    { title: 'Nombre', key: 'nombre' },
    { title: 'Nacionalidad', key: 'nacionalidad' },
    { title: 'Nacimiento', key: 'fecha_nacimiento' },
    { title: 'Libros', key: 'libros_count', align: 'center' },
];

const campos = [
    { key: 'nombre', label: 'Nombre', requerido: true, cols: 7 },
    { key: 'nacionalidad', label: 'Nacionalidad', cols: 5 },
    { key: 'fecha_nacimiento', label: 'Fecha de nacimiento', type: 'date', cols: 6 },
    { key: 'biografia', label: 'Biografía', type: 'textarea' },
];
</script>
