<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { goToStep } from "@shared/nextStep";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import TickedList from "@components/list/TickedList.vue";

/**
 * The step that shows the projects connected, in the setup and in the add project dialog, with the way to another one
 * and the way on: in the dialog, back to the page it was opened from.
 */

// ----------[ Setup ]----------

defineProps<{
    layout: SetupStepLayoutData;
    projectNames?: string[];
    anotherLabel: string;
    anotherStep: NextStepData;
    nextStep: NextStepData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="h-full p-4">
        <SetupStepBody :layout="layout" @primary="goToStep(nextStep)">
            <template v-if="projectNames">
                <TickedList :items="projectNames.map((name) => ({ name }))" />
            </template>
            <template #actions>
                <SecondaryButton data-setup-another @click="goToStep(anotherStep)">
                    {{ anotherLabel }}
                </SecondaryButton>
            </template>
        </SetupStepBody>
    </div>
</template>
