<script setup lang="ts">
import type { PlanProgressData } from "@generated/types/plans";

/**
 * The done count with the testing count alongside it when any task is being tested.
 */

// ----------[ Setup ]----------

defineProps<{
    line?: string | null;
    progress: PlanProgressData;
}>();
</script>

<template>
    <span>
        <span data-plan-progress-done-count>{{ line ?? progress.doneLine }}</span>
        <template v-if="progress.testing > 0">
            <span class="ml-2 text-tone-work" data-plan-progress-testing-count>
                {{ progress.testingLine }}
            </span>
        </template>
    </span>
</template>
