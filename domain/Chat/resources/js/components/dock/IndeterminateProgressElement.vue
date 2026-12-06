<script setup lang="ts">
import type { IndeterminateProgressNode } from "@generated/types/chat";
import ProgressMeter from "@components/feedback/ProgressMeter.vue";

/**
 * Progress whose total is unknown, its label and no invented percentage: the dock's adapter onto the kit's shared
 * progress meter.
 */
defineProps<{ node: IndeterminateProgressNode }>();
</script>

<template>
    <ProgressMeter :label="node.label" />
</template>
