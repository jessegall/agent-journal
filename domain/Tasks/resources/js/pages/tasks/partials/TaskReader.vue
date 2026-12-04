<script setup lang="ts">
import RichText from "@components/Text/RichText.vue";
import { Link, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import Reader from "@components/reader/Reader.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Tabs from "@components/tabs/Tabs.vue";
import RecordComments from "@domain/comments/exports/RecordComments";
import { task as taskRoute, taskTab } from "@generated/routes/tasks";
import { provideRecordQuery } from "@shared/useRecordQuery";
import type { TaskReaderView, TaskWaitItemData } from "@generated/types/tasks";
import TaskLogsTab from "../TaskLogsTab.vue";
import TaskProofsTab from "../TaskProofsTab.vue";
import TaskWaitsTab from "../TaskWaitsTab.vue";
import TaskActions from "./TaskActions.vue";
import { TASK_STATUS } from "./taskStatus";

/**
 * One task in the reader: its number and title, Start, Block and Cancel, its facts, and its waits, logs, proofs,
 * comments and brief as tabs, each tab read only once it is open.
 */
const props = defineProps<{ view: TaskReaderView }>();
const task = computed(() => props.view.task);
// The task's waits on both sides, each with its term; none when the task names no waits.
const waitSides = computed(() => {
    const waits = task.value.waits;

    return waits
        ? [
              { term: "Waits for", items: waits.waitsFor },
              { term: "Holds up", items: waits.holdsUp },
          ]
        : [];
});
const excerpt = computed(() => props.view.excerpt);
const tab = ref(props.view.tab);

/** Each tab has its own address: switching shows it in the address bar, and a tab reads its part from there. */
function tabAddress(): string {
    return taskTab.url({ task: task.value.number, tab: tab.value });
}

provideRecordQuery(["reader"], tabAddress);
watch(tab, () => router.replace({ url: tabAddress(), preserveState: true, preserveScroll: true }));

const TABS = [
    { key: "waits", label: "Waits" },
    { key: "logs", label: "Logs" },
    { key: "proofs", label: "Proofs" },
    { key: "comments", label: "Comments" },
    { key: "brief", label: "Brief" },
];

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
    <Reader :page="view.reader" data-task-reader>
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
        <Tabs v-model="tab" :tabs="TABS" label="Task">
            <template #waits>
                <template v-if="tab === 'waits'"
                    ><TaskWaitsTab :waits="task.waits" :actions="task.waitActions" :number="task.number"
                /></template>
            </template>
            <template #logs>
                <template v-if="tab === 'logs'"><TaskLogsTab :logs="task.logs" /></template>
            </template>
            <template #proofs>
                <template v-if="tab === 'proofs'"><TaskProofsTab :proofs="task.proofs" /></template>
            </template>
            <template #comments>
                <template v-if="tab === 'comments'"
                    ><RecordComments :comments="task.comments" :target="task.label"
                /></template>
            </template>
            <template #brief>
                <template v-if="excerpt?.isGone">
                    <p class="text-body text-text-3" data-task-excerpt-gone>
                        That part of the brief is no longer there; search again.
                    </p>
                </template>
                <template v-else-if="excerpt">
                    <p class="text-body whitespace-pre-wrap text-text-2 [overflow-wrap:anywhere]" data-task-brief>
                        {{ excerpt.text }}
                    </p>
                </template>
                <template v-else>
                    <RichText class="text-body [overflow-wrap:anywhere]" :html="task.briefHtml" data-task-brief />
                </template>
            </template>
        </Tabs>
    </Reader>
</template>
