<script setup lang="ts">
import { toRef, useTemplateRef } from "vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import StepBars from "@components/feedback/StepBars.vue";
import { provideStepFooter } from "@shared/stepFooter";
import type { StepProgressData } from "@generated/types/core";

/**
 * The frame of a dialog of steps: its title, one height, and one footer with how far you are and the buttons of the step.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    title?: string;
    progress?: StepProgressData | null;
    stepKey: string;
}>();

// ----------[ State ]----------

const footer = useTemplateRef<HTMLElement>("footer");

// ----------[ Lifecycle ]----------

provideStepFooter(footer, toRef(props, "stepKey"));
</script>

<template>
    <OpenedDialog :title="title" body-height="tall">
        <slot />
        <template #actions>
            <template v-if="progress"><StepBars v-bind="progress" shape="dot" /></template>
            <div ref="footer" class="flex flex-1 items-center justify-end gap-2" data-step-footer></div>
        </template>
    </OpenedDialog>
</template>
