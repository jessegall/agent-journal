<script setup lang="ts">
import ComponentView from '@/components/ComponentView/ComponentView.vue';
import type { RequestsIndex } from '@/generated/types/processes';

defineProps<{ node: RequestsIndex }>();
</script>

<template>
    <main class="flex h-full min-h-0 flex-col gap-4 overflow-y-auto p-4">
        <h1 class="text-heading">{{ node.title }}</h1>
        <p class="text-text-3">Classifying a command does not allow it to run.</p>
        <ComponentView :node="node.body" />
    </main>
</template>
