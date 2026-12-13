<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import NoteBox from "@components/feedback/NoteBox.vue";
import Spinner from "@components/feedback/Spinner.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import { visitWhen } from "@shared/visitWhen";
import type { GithubConnectingSetupPage } from "@generated/types/integrations";

/**
 * Waits while the chosen repository is copied, and moves on once it is a project; a failed copy offers Try again.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<GithubConnectingSetupPage>>();

// ----------[ Lifecycle ]----------

visitWhen(
    () => props.importStatus === "cloned",
    () => props.nextHref,
);
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <template v-if="importStatus !== 'failed'" #mark><Spinner size="lg" class="text-brand" /></template>
        <template v-if="importStatus === 'failed'">
            <div class="flex flex-col items-center gap-3" data-github-failed>
                <NoteBox tone="danger" role="alert">{{ failedText }}</NoteBox>
                <SecondaryButton @click="router.visit(props.retryHref)">{{ tryAgainLabel }}</SecondaryButton>
            </div>
        </template>
        <template v-if="importStatus === 'cloned'" #actions>
            <PrimaryButton :href="nextHref" data-setup-continue>{{ continueLabel }}</PrimaryButton>
        </template>
    </SetupStepPageLayout>
</template>
