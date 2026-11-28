<template>
    <CrudPage
        titulo="Usuarios del sistema"
        entidad="usuario"
        endpoint="/usuarios"
        :cabeceras="cabeceras"
        :campos="campos"
        :valores-por-defecto="{ role: 'bibliotecario', activo: true }"
        ancho-formulario="600"
    >
        <template #item.role="{ value }">
            <v-chip size="small" :color="value === 'admin' ? 'primary' : 'secondary'" variant="tonal" label>
                {{ value === 'admin' ? 'Administrador' : 'Bibliotecario' }}
            </v-chip>
        </template>
        <template #item.activo="{ value }">
            <v-chip size="small" :color="value ? 'success' : 'grey'" variant="tonal">
                {{ value ? 'Activo' : 'Inactivo' }}
            </v-chip>
        </template>
    </CrudPage>
</template>

<script setup>
import CrudPage from '@/components/CrudPage.vue';

const cabeceras = [
    { title: 'Nombre', key: 'name' },
    { title: 'Correo', key: 'email' },
    { title: 'Rol', key: 'role' },
    { title: 'Estado', key: 'activo', align: 'center' },
];

const roles = [
    { title: 'Administrador', value: 'admin' },
    { title: 'Bibliotecario', value: 'bibliotecario' },
];

const campos = [
    { key: 'name', label: 'Nombre', requerido: true },
    { key: 'email', label: 'Correo electrónico', type: 'email', requerido: true, icon: 'mdi-email-outline' },
    {
        key: 'password', label: 'Contraseña', type: 'password', requerido: 'crear', icon: 'mdi-lock-outline',
        hint: 'Mínimo 8 caracteres', hintEditar: 'Déjela vacía para no cambiarla',
    },
    { key: 'role', label: 'Rol', type: 'select', items: roles, requerido: true, cols: 6 },
    { key: 'activo', label: 'Usuario activo', type: 'switch', cols: 6 },
];
</script>
