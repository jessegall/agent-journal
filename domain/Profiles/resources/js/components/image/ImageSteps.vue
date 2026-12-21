<script setup lang="ts">
import StepBars from "@components/feedback/StepBars.vue";
import type { ImageStepsData } from "@generated/types/profiles";

/**
 * How far the build of an image is: a bar per step, the one at hand pulsing, and which step it is.
 */

// ----------[ Setup ]----------

defineProps<{
    steps: ImageStepsData;
}>();
</script>

<template>
    <div class="flex items-center gap-1" data-image-steps>
        <StepBars class="flex-1" :count="steps.count" :step="steps.done" shape="progress" />
        <span class="ml-2 text-small text-text-3">{{ steps.line }}</span>
    </div>
</template>
