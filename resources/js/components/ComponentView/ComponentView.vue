<script setup lang="ts">
import { computed } from 'vue';
import type { Component } from 'vue';
import { renderers } from '@/generated/types/component-nodes';
import type { ComponentNode } from '@/generated/types/component-nodes';

const props = defineProps<{ node: ComponentNode }>();
const view = computed<Component>(() => renderers[props.node.renderer]);
</script>

<template>
    <component :is="view" :key="node.key" :node="node" />
</template>
