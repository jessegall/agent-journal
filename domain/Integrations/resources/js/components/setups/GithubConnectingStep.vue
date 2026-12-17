<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import Spinner from "@components/feedback/Spinner.vue";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import StepLines from "@components/feedback/StepLines.vue";
import type { StepLineData } from "@generated/types/core";
import type { CloneProgressData, GithubSetupPage } from "@generated/types/integrations";

/**
 * Waits while the chosen repository is copied, in the setup and in the add project dialog, and moves on once it is a
 * project; a failed copy offers Try again.
 */

// ----------[ Types ]----------

type StepLayout = NonNullable<GithubSetupPage["layout"]>;

// ----------[ Setup ]----------

const props = defineProps<{
    layout: StepLayout;
    progress: CloneProgressData;
    importStatus: string;
    importSteps: StepLineData[];
    nextHref: string;
    retryHref: string;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="p-5">
        <SetupStepBody :layout="layout" :next-href="importStatus === 'cloned' ? nextHref : null">
            <template v-if="importStatus !== 'failed'" #mark><Spinner size="lg" class="text-brand" /></template>
            <div class="flex justify-center" data-github-steps>
                <StepLines :steps="importSteps" />
            </div>
            <template v-if="importStatus === 'failed'">
                <div class="flex flex-col items-center gap-3" data-github-failed>
                    <NoteBox tone="danger" role="alert">{{ progress.failedText }}</NoteBox>
                    <SecondaryButton @click="router.visit(props.retryHref)">
                        {{ progress.tryAgainLabel }}
                    </SecondaryButton>
                </div>
            </template>
            <template v-if="importStatus === 'cloned'" #actions>
                <PrimaryButton :href="nextHref" data-setup-continue>{{ progress.continueLabel }}</PrimaryButton>
            </template>
        </SetupStepBody>
    </div>
</template>
