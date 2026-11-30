<script setup lang="ts">
import { computed } from 'vue';
import ComponentView from '@/components/ComponentView/ComponentView.vue';
import type { ComponentNode } from '@/generated/types/component-nodes';
import LayoutPart from '@/components/layout/LayoutPart.vue';
import type { DeclaredLayoutData } from '@/generated/types/core';
import { provideLayoutAppend } from '../../components/layout/layoutAppend';

// The one renderer of every page a domain declares as a layout: it draws the checked tree its reader built.
// A page, and a page that is one full-height part, run edge to edge and fill the height, a page's head fixed and its body
// scrolling, as the design draws every page; any other layout keeps its padded column.
const props = defineProps<{ data: DeclaredLayoutData | ComponentNode }>();
const isPage = computed(() => 'root' in props.data && ['page', 'full'].includes(props.data.root.style));
provideLayoutAppend();
</script>

<template>
    <ComponentView v-if="'renderer' in data" :node="data" />
    <div v-else :class="isPage ? 'flex h-full min-h-0 flex-col' : 'flex flex-col gap-4 overflow-y-auto p-4'">
        <LayoutPart :part="data.root" />
    </div>
</template>
