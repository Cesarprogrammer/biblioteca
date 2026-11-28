<template>
    <v-app>
        <router-view />

        <v-snackbar v-model="notify.visible" :color="notify.color" location="bottom right" timeout="3500">
            {{ notify.texto }}
            <template #actions>
                <v-btn variant="text" icon="mdi-close" @click="notify.visible = false" />
            </template>
        </v-snackbar>
    </v-app>
</template>

<script setup>
import { useNotifyStore } from '@/stores/notify';

const notify = useNotifyStore();
</script>
