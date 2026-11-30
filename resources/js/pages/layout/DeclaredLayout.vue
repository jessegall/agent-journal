<script setup lang="ts">
import ComponentView from '@/components/ComponentView/ComponentView.vue';
import type { ComponentNode } from '@/generated/types/component-nodes';
defineProps<{ data: ComponentNode }>();
</script>

<template>
    <ComponentView :node="data" />
</template>
