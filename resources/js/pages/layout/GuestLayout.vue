<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ComponentView from '@/components/ComponentView/ComponentView.vue';
import type { LoginShow } from '@/generated/types/login';

defineProps<{ title: string; page: LoginShow }>();
</script>

<template>
    <Head :title="title" />
    <div class="h-dvh">
        <ComponentView :node="page" />
    </div>
</template>
