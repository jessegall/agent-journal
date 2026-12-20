<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { goToStep, postToStep } from "@shared/nextStep";
import { useForm } from "@inertiajs/vue3";
import SetupStepBody from "@components/form/SetupStepBody.vue";

/**
 * The step that chooses how to connect to GitHub, in the setup and in the add project dialog: the command for the
 * GitHub CLI, or a personal access token.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: SetupStepLayoutData;
    commandHref: string;
    commandStep: NextStepData;
    tokenStep: NextStepData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Methods ]----------

function choose(option: { choice: string }): void {
    if (option.choice === "command") {
        postToStep(useForm<Record<string, never>>({}), props.commandHref, props.commandStep);

        return;
    }

    goToStep(props.tokenStep);
}
</script>

<template>
    <SetupStepBody :layout="layout" @option="choose" />
</template>
