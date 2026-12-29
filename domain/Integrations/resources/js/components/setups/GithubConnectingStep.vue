<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { goToStep } from "@shared/nextStep";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import StepLines from "./StepLines.vue";
import type { StepLineData } from "@generated/types/integrations";
import type { CloneProgressData } from "@generated/types/integrations";

/**
 * Waits while the chosen repository is copied, in the setup and in the add project dialog, and moves on once it is a
 * project; a failed copy offers Try again.
 */

// ----------[ Setup ]----------

defineProps<{
    layout: SetupStepLayoutData;
    progress: CloneProgressData;
    importStatus: string;
    importFailure: string;
    importSteps: StepLineData[];
    nextStep: NextStepData;
    retryStep: NextStepData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <SetupStepBody :layout="layout" :next-step="importStatus === 'cloned' ? nextStep : null">
        <div class="flex justify-center" data-github-steps>
            <StepLines :steps="importSteps" />
        </div>
        <template v-if="importStatus === 'failed'">
            <div class="flex flex-col items-center gap-3" data-github-failed>
                <NoteBox tone="danger" role="alert">{{ importFailure }}</NoteBox>
                <SecondaryButton @click="goToStep(retryStep)">
                    {{ progress.tryAgainLabel }}
                </SecondaryButton>
            </div>
        </template>
        <template v-if="importStatus === 'cloned'" #actions>
            <PrimaryButton data-setup-continue @click="goToStep(nextStep)">
                {{ progress.continueLabel }}
            </PrimaryButton>
        </template>
    </SetupStepBody>
</template>
