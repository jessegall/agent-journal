<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import { goToStep } from "@shared/nextStep";
import CodeCards from "../CodeCards.vue";

/**
 * The add project dialog's Where is your code step, with a quiet way to clone from any Git address.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: SetupStepLayoutData;
    createHref: string;
    createdStep: NextStepData;
    emptyProjectName: string;
    cloneLabel: string;
    cloneStep: NextStepData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const shownLayout = computed(() => ({ ...props.layout, options: [] }));
</script>

<template>
    <SetupStepBody :layout="shownLayout">
        <CodeCards
            :options="layout.options"
            :label="layout.title"
            :create-href="createHref"
            :created-step="createdStep"
            :empty-project-name="emptyProjectName"
        />
        <GhostButton class="self-start" size="small" data-clone-address @click="goToStep(cloneStep)">
            {{ cloneLabel }}
        </GhostButton>
    </SetupStepBody>
</template>
