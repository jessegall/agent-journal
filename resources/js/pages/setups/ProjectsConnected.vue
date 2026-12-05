<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import ResourceItem from "@components/list/ResourceItem.vue";
import { choose } from "@/routes/setups";
import type { ProjectsConnectedPage } from "@generated/types/setups";
import SetupItemList from "./partials/SetupItemList.vue";
import SetupStep from "@components/setups/SetupStep.vue";

/**
 * The step after a project is connected: the projects the journal has now, a way to connect another, and the way on.
 */
const props = defineProps<ProjectsConnectedPage>();

function chooseStep(choice: string): void {
    router.post(choose({ run: props.cursor.runId, choice }).url, { revision: props.cursor.revision });
}
</script>

<template>
    <SetupStep
        :cursor="cursor"
        :title="title"
        :line="line"
        :action-label="continueLabel"
        @act="chooseStep(continueChoice)"
    >
        <SetupItemList :items="projectChoices" :key-of="(choice) => choice.id" data-setup-projects>
            <template #default="{ item: choice }">
                <div class="px-3 py-2"><ResourceItem :item="choice.item" /></div>
            </template>
        </SetupItemList>
        <Button variant="bare" data-setup-another @click="chooseStep(anotherChoice)">{{ anotherLabel }}</Button>
    </SetupStep>
</template>
