<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import Spinner from "@components/feedback/Spinner.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { StepLineData } from "@generated/types/core";

/**
 * The steps of a piece of work, one line each: a tick when done, a spinner on the step in hand, a cross when it failed,
 * and the steps still to come quiet.
 */

// ----------[ Setup ]----------

defineProps<{
    steps: StepLineData[];
}>();

const LINE_TONES: Record<StepLineData["state"], string> = {
    waiting: "text-text-4",
    current: "text-text",
    done: "text-text-3",
    failed: "text-danger",
};
</script>

<template>
    <ol class="m-0 flex list-none flex-col gap-1.5 p-0 text-small" role="status" data-step-lines>
        <template v-for="step in steps" :key="step.label">
            <li class="flex items-center gap-2" :class="LINE_TONES[step.state]" :data-step-state="step.state">
                <span class="grid size-4 flex-none place-items-center">
                    <SwitchCase :value="step.state">
                        <template #current>
                            <Spinner />
                        </template>
                        <template #done>
                            <Icon name="tick" :size="14" class="text-tone-good" />
                        </template>
                        <template #failed>
                            <Icon name="close" :size="14" />
                        </template>
                        <template #default>
                            <span class="size-1.5 rounded-full bg-current" />
                        </template>
                    </SwitchCase>
                </span>
                <span class="min-w-0 truncate">{{ step.label }}</span>
            </li>
        </template>
    </ol>
</template>
