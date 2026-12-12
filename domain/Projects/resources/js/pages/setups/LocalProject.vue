<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onMounted, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import OneTimeCommand from "@components/display/OneTimeCommand.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import Spinner from "@components/feedback/Spinner.vue";
import NumberedSteps from "@components/list/NumberedSteps.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import type { LocalProjectSetupPage } from "@generated/types/projects";

/**
 * The command that links the project's folder, waiting until it runs and then moving on by itself.
 */
const props = defineProps<Required<LocalProjectSetupPage>>();
// The viewer's own clock is only known in the browser, so the time is written once the page is there.
const expiry = ref("");
onMounted(() => {
    expiry.value = new Date(props.expiresAt).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
});

watch(
    () => props.isLinked,
    (isLinked) => {
        if (isLinked) router.visit(props.nextHref);
    },
    { immediate: true },
);
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @back="router.visit(props.backHref)">
        <template #header>
            <Button variant="ghost" size="sm" data-setup-skip @click="router.post(props.skipHref, { change: 'skip' })">{{ skipLabel }}</Button>
        </template>
        <NumberedSteps :steps="steps" />
        <div class="flex flex-col gap-2" data-setup-command>
            <span class="text-small text-text-2">{{ commandLine }}</span>
            <OneTimeCommand :command="command" :show-label="showLabel" :copy-label="copyLabel" :copied-label="copiedLabel" />
            <div class="flex items-center justify-between text-small text-text-3">
                <span class="flex items-center gap-1.5" data-setup-waiting><Spinner />{{ waitingLabel }}</span>
                <span data-setup-expires>{{ expiresLabel }} {{ expiry }}</span>
            </div>
        </div>
        <NoteBox>{{ bridgeNote }}</NoteBox>
    </SetupStepPageLayout>
</template>
