<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import Button from "@components/button/Button.vue";
import { chooseSetupStep, goBackInSetup } from "@components/setups/setupChoice";
import SetupPageLayout from "@/layouts/SetupPageLayout.vue";
import { dismiss, show } from "@/routes/setups";
import type { SetupActionData, SetupHeaderData, SetupStepLayoutData } from "@generated/types/core";
import type { SetupCursorData } from "@generated/types/setups";

/**
 * One step of a setup run in the setup frame: the setup's name, its stage dots and Skip above the step. A button or
 * card with a choice makes it; the primary button without one is handed to the page. A run that moves on opens its
 * step.
 */
const props = defineProps<{ cursor: SetupCursorData; layout: SetupStepLayoutData }>();
const emit = defineEmits<{ act: [] }>();

const isDismissable = computed(() => !props.cursor.isLast);
const header = computed<SetupHeaderData>(() => ({
    title: props.cursor.setupTitle,
    stage: props.cursor.stage,
    stageCount: props.cursor.stageCount,
}));

watch(
    () => props.cursor.stepKey,
    (stepKey, shownStepKey) => {
        if (stepKey !== shownStepKey) router.visit(show(props.cursor.runId).url, { replace: true, preserveErrors: true });
    },
);

function setAside(): void {
    router.post(dismiss(props.cursor.runId).url, { revision: props.cursor.revision });
}

function press(action: SetupActionData | undefined): void {
    if (action === undefined) return;

    if (action.choice === null) {
        emit("act");

        return;
    }

    chooseSetupStep(props.cursor, action.choice);
}

function goBack(): void {
    const choice = props.layout.back?.choice;

    if (choice === undefined || choice === null) {
        press(props.layout.back);

        return;
    }

    goBackInSetup(props.cursor, choice);
}
</script>

<template>
    <SetupPageLayout
        :header="header"
        :layout="layout"
        @back="goBack"
        @primary="press(layout.primary)"
        @option="(option) => chooseSetupStep(cursor, option.choice)"
    >
        <template v-if="isDismissable" #header>
            <Button variant="ghost" size="sm" data-setup-dismiss @click="setAside">{{ cursor.dismissLabel }}</Button>
        </template>
        <template v-if="$slots.mark" #mark>
            <slot name="mark" />
        </template>
        <slot />
        <template v-if="$slots.actions" #actions>
            <slot name="actions" />
        </template>
    </SetupPageLayout>
</template>
