<template>
    <CrudPage
        titulo="Categorías"
        entidad="categoría"
        texto-nuevo="Nueva categoría"
        endpoint="/categorias"
        :cabeceras="cabeceras"
        :campos="campos"
        ancho-formulario="520"
    >
        <template #item.libros_count="{ value }">
            <v-chip size="small" variant="tonal">{{ value }}</v-chip>
        </template>
    </CrudPage>
</template>

<script setup>
import CrudPage from '@/components/CrudPage.vue';

const cabeceras = [
    { title: 'Nombre', key: 'nombre' },
    { title: 'Descripción', key: 'descripcion', sortable: false },
    { title: 'Libros', key: 'libros_count', align: 'center' },
];

const campos = [
    { key: 'nombre', label: 'Nombre', requerido: true },
    { key: 'descripcion', label: 'Descripción', type: 'textarea' },
];
</script>
