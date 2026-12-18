<script setup lang="ts">
import type { ImageStepsData } from "@/generated/types/profiles";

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
        <template v-for="step in steps.count" :key="step">
            <span
                class="h-[3px] flex-1 rounded-[2px]"
                :class="{
                    'bg-tone-good': step <= steps.done,
                    'animate-pulse bg-tone-work motion-reduce:animate-none': step === steps.done + 1,
                    'bg-border-3': step > steps.done + 1,
                }"
            />
        </template>
        <span class="ml-2 text-small text-text-3">{{ steps.line }}</span>
    </div>
</template>
