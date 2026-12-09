<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import FinishedMark from "@components/feedback/FinishedMark.vue";
import { finishSetup as finish } from "@shared/setupRoutes";
import type { ReadyPage } from "@generated/types/setups";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";

/**
 * A setup's last step, under the finished mark: the owner finishes the setup here.
 */
const props = defineProps<ReadyPage>();

function finishSetup(): void {
    router.post(finish(props.cursor.runId).url, { revision: props.cursor.revision });
}
</script>

<template>
    <SetupStepPageLayout :cursor="cursor" :layout="layout" @act="finishSetup">
        <template #mark><FinishedMark /></template>
    </SetupStepPageLayout>
</template>
