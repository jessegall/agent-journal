<script setup lang="ts">
import { computed } from "vue";
import type { ChatEntryData, SubagentStateData } from "@generated/types/chat";
import SubagentBox from "./SubagentBox.vue";
import SubagentList from "./SubagentList.vue";
import SubagentStarts from "./SubagentStarts.vue";

/**
 * What an agent and its subagents wrote each other between two texts: the subagents that started, one box for the
 * messages with one of them, and a box for each report or one list for many.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: ChatEntryData[];
    states: SubagentStateData[];
    newestIds: ReadonlySet<string>;
    arrivedIds: ReadonlySet<string>;
}>();

const REPORTS_IN_LIST = 4;

// ----------[ Computed ]----------

const type = computed(() => props.entries[0].subagentMessage!.type);

const isList = computed(() => type.value === "report" && props.entries.length >= REPORTS_IN_LIST);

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
    <SubagentStarts v-if="type === 'job'" :entries="entries" :states="states" :arrived-ids="arrivedIds" />
    <SubagentList v-else-if="isList" :entries="entries" />
    <div v-else class="flex w-full flex-col gap-4">
        <SubagentBox
            v-for="(box, index) in boxes"
            :key="box[0].id"
            :entries="box"
            :state="shownStateOf(box)"
            :title="stateOf(box[0])?.title ?? null"
            :is-last="index === boxes.length - 1"
        />
    </div>
</template>
