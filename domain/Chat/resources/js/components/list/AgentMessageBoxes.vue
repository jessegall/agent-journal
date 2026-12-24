<script setup lang="ts">
import type { AgentMessageEntryData, AgentMessageStateData } from "@generated/types/chat";
import AgentMessageBox from "./AgentMessageBox.vue";

/**
 * Boxes of messages between agents that follow each other, in one frame; from four on each keeps to one line. Only the
 * newest box of the same agents says what they do now.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: AgentMessageEntryData[];
    states: AgentMessageStateData[];
}>();

const COMPACT_FROM = 4;

// ----------[ Methods ]----------

function stateOf({ box }: AgentMessageEntryData): AgentMessageStateData | undefined {
    return box.isLast ? props.states.find((state) => state.inboxId === box.inboxId) : undefined;
}
</script>

<template>
    <div
        class="flex w-full max-w-120 flex-col self-start rounded-field border border-line bg-bg-2"
        data-agent-message-boxes
    >
        <template v-for="entry in entries" :key="entry.id">
            <AgentMessageBox :entry="entry" :state="stateOf(entry)" :compact="entries.length >= COMPACT_FROM" />
        </template>
    </div>
</template>
