<script setup lang="ts">
import StepMark from "@components/feedback/StepMark.vue";
import type { StepLineData } from "@generated/types/integrations";

/**
 * The steps of a piece of work, one line each: a tick when done, a spinner on the step in hand, a cross when it failed,
 * and the steps still to come quiet.
 */

// ----------[ Setup ]----------

defineProps<{
    steps: StepLineData[];
}>();

const LINE_TONES: Record<StepLineData["status"], string> = {
    waiting: "text-text-4",
    current: "text-text",
    done: "text-text-3",
    failed: "text-danger",
};
</script>

<template>
    <ol class="m-0 flex list-none flex-col gap-1.5 p-0 text-small" role="status" data-step-lines>
        <template v-for="step in steps" :key="step.label">
            <li class="flex items-center gap-2" :class="LINE_TONES[step.status]" :data-step-status="step.status">
                <StepMark size="compact" :status="step.status === 'current' ? 'running' : step.status" />
                <span class="min-w-0 truncate">{{ step.label }}</span>
            </li>
        </template>
    </ol>
</template>
