<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DeclaredLayout from '@/pages/layout/DeclaredLayout.vue';
import type { DeclaredLayoutData } from '@/generated/types/core';

// The renderer of a page outside the app shell, such as signing in: its tab title, then its declared layout at full
// height.
defineProps<{ title: string; page: DeclaredLayoutData }>();
</script>

<template>
    <Head :title="title" />
    <div class="h-dvh">
        <DeclaredLayout :data="page" />
    </div>
</template>
