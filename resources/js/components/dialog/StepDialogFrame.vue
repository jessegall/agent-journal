<script setup lang="ts">
import { toRef, useTemplateRef } from "vue";
import DialogTitle from "@components/dialog/DialogTitle.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import StepBars from "@components/feedback/StepBars.vue";
import { provideStepFooter } from "@shared/stepFooter";
import type { StepProgressData } from "@generated/types/core";

/**
 * The frame of a dialog of steps: its title with how far you are, one height, and one footer for the buttons of the step.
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
        <template v-if="title" #header>
            <div class="flex items-center gap-3">
                <DialogTitle>{{ title }}</DialogTitle>
                <template v-if="progress"><StepBars v-bind="progress" /></template>
            </div>
        </template>
        <slot />
        <template #actions>
            <div ref="footer" class="flex w-full items-center gap-2" data-step-footer></div>
        </template>
    </OpenedDialog>
</template>
