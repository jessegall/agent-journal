<script setup lang="ts">
import ComponentView from '@/components/ComponentView/ComponentView.vue';
import type { SharingShow } from '@/generated/types/sharing';

defineProps<{ node: SharingShow }>();
</script>

<template>
    <main class="flex min-h-0 flex-1 flex-col gap-4 overflow-auto p-4">
        <header class="flex flex-col gap-1">
            <h1 class="text-heading">{{ node.title }}</h1>
            <p class="text-text-3">{{ node.state }}</p>
            <p class="text-text-3">{{ node.summary }}</p>
        </header>
        <ComponentView :node="node.controls" />
        <ComponentView :node="node.runtime" />
        <ComponentView :node="node.body" />
    </main>
</template>
