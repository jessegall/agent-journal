<script setup lang="ts">
import ComponentView from '@/components/ComponentView/ComponentView.vue';
import type { NodeFor } from '@/generated/types/component-nodes';

defineProps<{ node: NodeFor<'core:components/Stack/Stack'> }>();
</script>

<template>
    <div class="flex min-w-0 flex-col gap-4">
        <ComponentView v-for="child in node.children" :key="child.key" :node="child" />
    </div>
</template>
