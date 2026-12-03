<script setup lang="ts">
import Stack from "@components/layout/Stack.vue";
import { ref } from "vue";
import ShareButton from "@components/sharing/ShareButton.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { useRecordQuery } from "@shared/useRecordQuery";
import TaskGraph from "@domain/tasks/exports/TaskGraph";
import type { PlanReaderView } from "@generated/types/plans";
import PlanReader from "./PlanReader.vue";

/**
 * The plan open beside the list: Share, then its Tasks tab with the plan's reader and outline, and its Graph tab with
 * its tasks as a graph; a tab is read when it is chosen.
 */
const props = defineProps<{ view: PlanReaderView }>();
const tab = ref(props.view.tab);
const ask = useRecordQuery();

const TABS = [
    { key: "tasks", label: "Tasks" },
    { key: "graph", label: "Graph" },
];

function choose(chosen: string): void {
    tab.value = chosen;
    ask({ tab: chosen });
}
</script>

<template>
    <Stack data-plan-detail gap="none">
        <div class="flex justify-end px-5.5 pt-3"><ShareButton :reference="`plan ${view.card.number}`" /></div>
        <Tabs :model-value="tab" :tabs="TABS" label="Plan" class="px-5.5" @update:model-value="choose">
            <template #tasks>
                <template v-if="view.outline"><PlanReader :reader="view.outline" /></template>
            </template>
            <template #graph>
                <template v-if="view.graph"><TaskGraph v-bind="view.graph" /></template>
            </template>
        </Tabs>
    </Stack>
</template>
