<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { finish } from "@/routes/setups";
import type { ReadyPage } from "@generated/types/setups";
import SetupStep from "@components/setups/SetupStep.vue";

/**
 * A setup's last step: the owner finishes the setup here.
 */
const props = defineProps<ReadyPage>();

function finishSetup(): void {
    router.post(finish(props.cursor.runId).url, { revision: props.cursor.revision });
}
</script>

<template>
    <SetupStep :cursor="cursor" :title="title" :line="line" :action-label="finishLabel" @act="finishSetup" />
</template>
