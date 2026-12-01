<script setup lang="ts">
import type { IndeterminateProgressNode } from "@library/dockCards";
import ProgressMeter from "@library/ProgressMeter";

/**
 * Progress whose total is unknown, its label and no invented percentage: the dock's adapter onto the kit's shared
 * progress meter.
 */
defineProps<{ node: IndeterminateProgressNode }>();
</script>

<template>
    <ProgressMeter :label="node.label" />
</template>
