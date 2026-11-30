<script setup lang="ts">
import { computed } from 'vue';
import LayoutPart from '@/components/layout/LayoutPart.vue';
import { provideLayoutAppend } from '@/components/layout/layoutAppend';
import type { NodeFor } from '@/generated/types/component-nodes';

const props = defineProps<{ node: NodeFor<'core:components/Page/RecipePage'> }>();
const fillsPage = computed(() => ['page', 'full'].includes(props.node.root.style));
provideLayoutAppend();
</script>

<template>
    <div :class="fillsPage ? 'flex h-full min-h-0 flex-col' : 'flex flex-col gap-4 overflow-y-auto p-4'">
        <LayoutPart :part="node.root" />
    </div>
</template>
