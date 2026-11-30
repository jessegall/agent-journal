<script setup lang="ts">
import ComponentView from '@/components/ComponentView/ComponentView.vue';
import type { NodeFor } from '@/generated/types/component-nodes';

defineProps<{ node: NodeFor<'sharing:pages/publication/PublicationBody'> }>();
</script>

<template>
    <ComponentView :node="node.shown" />
</template>
