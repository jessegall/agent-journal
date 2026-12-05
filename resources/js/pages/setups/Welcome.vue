<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { choose } from "@/routes/setups";
import type { WelcomePage } from "@generated/types/setups";
import SetupStep from "@components/setups/SetupStep.vue";

/**
 * The welcome setup's first step: a greeting and the one way on.
 */
const props = defineProps<WelcomePage>();

function goOn(): void {
    router.post(choose({ run: props.cursor.runId, choice: props.choice }).url, { revision: props.cursor.revision });
}
</script>

<template>
    <SetupStep :cursor="cursor" :title="title" :line="line" :action-label="choiceLabel" @act="goOn" />
</template>
