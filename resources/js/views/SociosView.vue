<template>
    <CrudPage
        titulo="Clientes"
        entidad="cliente"
        endpoint="/socios"
        :cabeceras="cabeceras"
        :campos="campos"
        :valores-por-defecto="{ activo: true }"
        :nombre-item="(s) => s.nombre_completo"
        ancho-formulario="720"
    >
        <template #item.apellido="{ item }">
            <div class="py-2">
                <div class="font-weight-medium">{{ item.nombre_completo }}</div>
                <div class="text-caption text-medium-emphasis">{{ item.email || 'Sin correo' }}</div>
            </div>
        </template>

        <template #item.pedidos_count="{ value }">
            <v-chip size="small" variant="tonal" :color="value ? 'secondary' : undefined">{{ value }}</v-chip>
        </template>

        <template #item.tiene_acceso="{ value }">
            <v-icon
                :icon="value ? 'mdi-web-check' : 'mdi-web-off'"
                :color="value ? 'primary' : 'grey'"
                :title="value ? 'Puede entrar al portal web' : 'Sin contraseña: no puede entrar a la web'"
            />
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
    { title: 'Documento', key: 'documento' },
    { title: 'Cliente', key: 'apellido' },
    { title: 'Teléfono', key: 'telefono', sortable: false },
    { title: 'Pedidos', key: 'pedidos_count', align: 'center', sortable: false },
    { title: 'Puntos', key: 'puntos', align: 'center' },
    { title: 'Web', key: 'tiene_acceso', align: 'center', sortable: false },
    { title: 'Estado', key: 'activo', align: 'center' },
];

const campos = [
    { key: 'documento', label: 'Documento (opcional)', cols: 4, icon: 'mdi-card-account-details-outline' },
    { key: 'nombre', label: 'Nombre', requerido: true, cols: 4 },
    { key: 'apellido', label: 'Apellido', requerido: true, cols: 4 },
    { key: 'email', label: 'Correo electrónico', type: 'email', cols: 6, icon: 'mdi-email-outline' },
    { key: 'telefono', label: 'Teléfono', cols: 6, icon: 'mdi-phone-outline' },
    { key: 'direccion', label: 'Dirección', icon: 'mdi-home-outline' },
    {
        key: 'password', label: 'Contraseña de la cuenta', type: 'password', cols: 6, icon: 'mdi-key-outline',
        hint: 'Opcional. Los clientes también pueden registrarse solos en la web.',
        hintEditar: 'Déjela vacía para no cambiarla.',
        reglas: [(v) => !v || v.length >= 6 || 'Mínimo 6 caracteres'],
    },
    { key: 'activo', label: 'Cuenta activa', type: 'switch' },
];
</script>
