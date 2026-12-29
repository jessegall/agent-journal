<script setup lang="ts">
import { computed } from "vue";
import type { TalkEntryData, StartedAgentStateData } from "@generated/types/chat";
import StartedAgentBox from "./TalkBox.vue";
import StartedAgentList from "../started/StartedAgentList.vue";
import StartedAgentStarts from "../started/StartedAgentStarts.vue";

/**
 * What agents wrote each other between two texts: the children that started, one box for the
 * messages one writes to the same readers, and a box for each report or one list for many.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: TalkEntryData[];
    states: StartedAgentStateData[];
    newestIds: ReadonlySet<string>;
    arrivedIds: ReadonlySet<string>;
}>();

const REPORTS_IN_LIST = 4;

// ----------[ Computed ]----------

const type = computed(() => props.entries[0].message.type);
const isList = computed(() => type.value === "report" && props.entries.length >= REPORTS_IN_LIST);

const boxes = computed(() => {
    if (type.value !== "message") return props.entries.map((entry) => ({ entry, earlier: [] }));

    return props.entries.slice(-1).map((entry) => ({ entry, earlier: props.entries.slice(0, -1) }));
});

// ----------[ Methods ]----------

function stateOf({ id, message }: TalkEntryData): StartedAgentStateData | null {
    if (!props.newestIds.has(id)) return null;

    return props.states.find((state) => state.agentId === message.agentId) ?? null;
}
</script>

<template>
    <template v-if="type === 'job'">
        <StartedAgentStarts :entries="entries" :states="states" :arrived-ids="arrivedIds" />
    </template>
    <template v-else-if="isList">
        <StartedAgentList :entries="entries" />
    </template>
    <template v-else>
        <div class="flex w-full flex-col gap-4">
            <template v-for="{ entry, earlier } in boxes" :key="entry.id">
                <StartedAgentBox :entry="entry" :earlier="earlier" :state="stateOf(entry)" />
            </template>
        </div>
    </template>
</template>
