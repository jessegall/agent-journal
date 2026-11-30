<script setup lang="ts">
import SlotView from './SlotView.vue';
import type { LayoutSlot } from '@/generated/types/core';

defineProps<{ part: LayoutSlot }>();
</script>

<template>
    <SlotView :node="part.reference" />
</template>
