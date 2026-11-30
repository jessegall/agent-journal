<script setup lang="ts">
import { computed } from 'vue';
import ComponentView from '@/components/ComponentView/ComponentView.vue';
import { styleOf } from '@/components/ComponentView/componentNode';
import { provideListPaging } from '@/components/List/listPaging';
import type { NodeFor } from '@/generated/types/component-nodes';

const props = defineProps<{ node: NodeFor<'core:components/Page/RecipePage'> }>();
const fillsPage = computed(() => ['page', 'full'].includes(styleOf(props.node.root) ?? ''));
provideListPaging();
</script>

<template>
    <div :class="fillsPage ? 'flex h-full min-h-0 flex-col' : 'flex flex-col gap-4 overflow-y-auto p-4'">
        <ComponentView :node="node.root" />
    </div>
</template>
