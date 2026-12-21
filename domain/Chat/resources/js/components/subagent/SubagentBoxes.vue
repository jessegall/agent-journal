<script setup lang="ts">
import { computed } from "vue";
import type { ChatEntryData, SubagentStateData } from "@generated/types/chat";
import SubagentBox from "./SubagentBox.vue";
import SubagentList from "./SubagentList.vue";

/**
 * What an agent and its subagents wrote each other between two texts: one box for the messages with one of them, a list
 * for several jobs or many reports, and a box for each other one. Only the newest box of a subagent says how it is doing.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: ChatEntryData[];
    states: SubagentStateData[];
    newestIds: ReadonlySet<string>;
}>();

const JOBS_IN_LIST = 2;
const REPORTS_IN_LIST = 4;

// ----------[ Computed ]----------

const type = computed(() => props.entries[0].subagentMessage!.type);

const isList = computed(() => {
    if (type.value === "job") return props.entries.length >= JOBS_IN_LIST;

    return type.value === "report" && props.entries.length >= REPORTS_IN_LIST;
});

const boxes = computed(() => (type.value === "message" ? [props.entries] : props.entries.map((entry) => [entry])));

// ----------[ Methods ]----------

function stateOf(entry: ChatEntryData): SubagentStateData | null {
    return props.states.find((state) => state.agentId === entry.subagentMessage!.agentId) ?? null;
}

function shownStateOf(entries: ChatEntryData[]): SubagentStateData | null {
    const newest = entries.at(-1)!;

    return props.newestIds.has(newest.id) ? stateOf(newest) : null;
}
</script>

<template>
    <SubagentList v-if="isList" :entries="entries" :states="states" />
    <div v-else class="flex w-full flex-col gap-4">
        <SubagentBox
            v-for="box in boxes"
            :key="box[0].id"
            :entries="box"
            :state="shownStateOf(box)"
            :title="stateOf(box[0])?.title ?? null"
        />
    </div>
</template>
