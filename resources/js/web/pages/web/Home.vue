<script setup lang="ts">
import { setLayoutProps } from '@inertiajs/vue3';
import HomePanes from '@/web/pages/web/partials/HomePanes.vue';
import type { HomePage } from '@/generated/types/core';

/**
 * Home: its saved layouts and the windows the switched-on owners offer it, each window fed by its own prop.
 */
defineProps<{ home: NonNullable<HomePage['home']> }>();

setLayoutProps({ title: 'Home' });
</script>

<template>
    <div class="@container h-full">
        <HomePanes :home="home" />
    </div>
</template>
