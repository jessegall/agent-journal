<script setup lang="ts">
import { Link, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import Reader from "@components/reader/Reader.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { pageComponent } from "@layouts/pageComponents";
import { task as taskRoute } from "@generated/routes/tasks";
import { provideHostProp } from "@shared/hostProp";
import { provideRecordQuery } from "@shared/useRecordQuery";
import type { PageComponentData } from "@shared/CoreTypes";
import type { TaskPageTargetData, TaskWaitItemData } from "@generated/types/tasks";
import TaskActions from "./TaskActions.vue";
import { TASK_STATUS } from "./taskStatus";

/**
 * One task beside the Tasks list: its number and title, Start, Block and Cancel, its facts, and its tabs. Each tab is a
 * page of its own at its own address, and the page names the component that fills the space below the tabs.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: TaskPageTargetData; tab: string; tabComponent: PageComponentData }>();
const task = computed(() => props.target);
const chosen = ref(props.tab);
const tabView = computed(() => pageComponent(props.tabComponent));

// A form drawn on a tab reloads the task and the part of the tab it changed.
provideRecordQuery(["target", "waitActions", "logs", "proofs", "comments"]);
provideHostProp("target");

watch(
    () => props.tab,
    (tab) => (chosen.value = tab),
);

watch(chosen, (key) => {
    const tab = props.target.tabs.find((candidate) => candidate.key === key);

    if (key !== props.tab && tab !== undefined) router.visit(tab.href, { preserveScroll: true });
});

// The task's waits on both sides, each with its term.
const waitSides = computed(() => [
    { term: "Waits for", items: task.value.waits.waitsFor },
    { term: "Holds up", items: task.value.waits.holdsUp },
]);

const ENDINGS = computed(() =>
    [
        { key: "block", term: "Blocked because", text: task.value.blockReason },
        { key: "result", term: "Result", text: task.value.resultNote },
        { key: "cancel", term: "Cancelled because", text: task.value.cancelReason },
    ].filter((ending) => ending.text !== undefined && ending.text !== ""),
);

function numbersOf(items: TaskWaitItemData[]): string[] {
    return items.flatMap((item) => (item.number === undefined ? [] : [item.number]));
}
</script>

<template>
    <Reader :page="task.page" data-task-reader>
        <template #meta
            ><span class="font-mono tabular-nums">Task {{ task.number }}</span
            ><template v-if="task.planLabel"> · {{ task.planLabel }}</template></template
        >
        <template #actions><TaskActions :task="task" /></template>
        <FactList class="mt-3">
            <FactItem term="State"><StateBadge v-bind="TASK_STATUS[task.status]" /></FactItem>
            <FactItem term="Holder">{{ task.holder?.name ?? "Nobody yet" }}</FactItem>
            <template v-for="side in waitSides" :key="side.term">
                <FactItem :term="side.term">
                    <template v-if="numbersOf(side.items).length === 0">None</template>
                    <template v-for="(number, index) in numbersOf(side.items)" :key="number">
                        <template v-if="index > 0">, </template>
                        <Link :href="taskRoute.url(number)" class="underline">{{ number }}</Link>
                    </template>
                </FactItem>
            </template>

            <template v-if="task.latestRun !== undefined"
                ><FactItem term="Latest run">{{ task.latestRun }}</FactItem></template
            >
            <template v-if="task.focusedBy"
                ><FactItem term="In focus of">{{ task.focusedBy }}</FactItem></template
            >
            <template v-for="ending in ENDINGS" :key="ending.key"
                ><FactItem :term="ending.term">{{ ending.text }}</FactItem></template
            >
        </FactList>
        <Tabs v-model="chosen" :tabs="task.tabs" label="Task">
            <template #[tab]>
                <component :is="tabView" v-bind="{ ...$attrs, target }" />
            </template>
        </Tabs>
    </Reader>
</template>
