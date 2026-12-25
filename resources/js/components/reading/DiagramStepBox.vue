<script setup lang="ts">
import type { DiagramStep } from "@components/reading/flowDiagram";

/**
 * One step of a diagram: a question stands out, and a step where a side way ends has a dashed line around it.
 */

// ----------[ Setup ]----------

defineProps<{
    step: DiagramStep;
}>();
</script>

<template>
    <div
        class="absolute grid place-items-center rounded-field border px-3 text-center text-body leading-4.5 text-balance"
        :class="[
            step.isQuestion ? 'border-text-3 font-medium text-text' : 'border-border-3 text-text-2',
            step.isEnd ? 'border-dashed bg-bg' : 'bg-raised',
        ]"
        data-diagram-step
    >
        {{ step.name }}
    </div>
</template>
