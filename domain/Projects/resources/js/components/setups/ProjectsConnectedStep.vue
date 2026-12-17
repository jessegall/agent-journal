<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import TickedList from "@components/list/TickedList.vue";
import type { AddProjectStepPageLayout } from "@generated/types/projects";
import { dialogPageClose } from "@shared/dialogPage";

/**
 * The step that shows the projects connected, in the setup and in the add project dialog, with the way to another one
 * and the way on: in the dialog, back to the page it was opened from.
 */

// ----------[ Types ]----------

type StepLayout = NonNullable<AddProjectStepPageLayout["layout"]>;

// ----------[ Setup ]----------

const props = defineProps<{
    layout: StepLayout;
    projectNames: string[];
    anotherLabel: string;
    anotherHref: string;
    nextHref: string;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const closeDialog = dialogPageClose();

// ----------[ Methods ]----------

function goOn(): void {
    if (closeDialog) {
        closeDialog();
    } else {
        router.visit(props.nextHref);
    }
}
</script>

<template>
    <div class="p-5">
        <SetupStepBody :layout="layout" @primary="goOn">
            <TickedList :items="projectNames.map((name) => ({ name }))" />
            <template #actions>
                <GhostButton data-setup-another @click="router.visit(props.anotherHref)">
                    {{ anotherLabel }}
                </GhostButton>
            </template>
        </SetupStepBody>
    </div>
</template>
