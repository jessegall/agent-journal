<script setup lang="ts">
import type { PlanProgressData } from "@generated/types/plans";

/**
 * The counts of a plan or phase, with the testing count when it is present.
 */

// ----------[ Setup ]----------

defineProps<{
    line?: string | null;
    progress: PlanProgressData;
}>();
</script>

<template>
    <span data-plan-progress-line>{{ line ?? progress.line }}</span>
</template>
