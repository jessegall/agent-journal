<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import type { ReadySetupPage } from "@generated/types/projects";

/**
 * The setup's last step: the success mark above the greeting, and Finish setup to the journal.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<ReadySetupPage>>();

// ----------[ Methods ]----------

function finish(): void {
    useForm({ change: "complete" }).post(props.nextHref);
}
</script>

<template>
    <SetupStepPageLayout
        :header="header"
        :layout="layout"
        @primary="finish"
    ></SetupStepPageLayout>
</template>
