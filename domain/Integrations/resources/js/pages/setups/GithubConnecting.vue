<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { watch } from "vue";
import Button from "@components/button/Button.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import Spinner from "@components/feedback/Spinner.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import type { GithubConnectingSetupPage } from "@generated/types/integrations";

/**
 * Waits while the chosen repository is copied, and moves on once it is a project; a failed copy offers Try again.
 */
const props = defineProps<Required<GithubConnectingSetupPage>>();

watch(
    () => props.importStatus,
    (status) => {
        if (status === "cloned") router.visit(props.nextHref);
    },
    { immediate: true },
);
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <template v-if="importStatus !== 'failed'" #mark><Spinner size="lg" class="text-brand" /></template>
        <template v-if="importStatus === 'failed'">
            <div class="flex flex-col items-center gap-3" data-github-failed>
                <NoteBox tone="danger" role="alert">{{ failedText }}</NoteBox>
                <Button variant="bordered" @click="router.visit(props.retryHref)">{{ tryAgainLabel }}</Button>
            </div>
        </template>
    </SetupStepPageLayout>
</template>
