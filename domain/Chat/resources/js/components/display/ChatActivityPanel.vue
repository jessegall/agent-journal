<script setup lang="ts">
import { computed } from "vue";
import { useStoredChoice } from "@shared/useStoredChoice";
import ChatActivityList from "../list/ChatActivityList.vue";
import ChatPanelViewMenu from "../menu/ChatPanelViewMenu.vue";
import type { ChatActivityData, ChatLayoutData, ChatPanelData } from "@generated/types/chat";

/**
 * A panel beside a chat that lists what its agents did: the activity, the subagents and the terminal, each line alone
 * or open to its input and output, as the viewer chose.
 */
const props = defineProps<{ panel: ChatPanelData; layout: ChatLayoutData; items?: ChatActivityData[] }>();

const detail = useStoredChoice(`chat-panel-detail:${props.panel.key}`, ["lines", "open"] as const);

const options = computed(() => [
    {
        label: "Show",
        choices: [
            { key: "lines", label: "One line each" },
            { key: "open", label: "With input and output" },
        ],
        chosen: detail.value,
    },
]);

function choose(_index: number, choice: string): void {
    detail.value = choice === "open" ? "open" : "lines";
}
</script>

<template>
    <ChatPanelViewMenu :options="options" @choose="choose" />
    <ChatActivityList
        :lines="items"
        :empty-text="panel.emptyNotice.title"
        :empty-line="panel.emptyNotice.text"
        :empty-icon="panel.emptyNotice.icon"
        :input-label="layout.inputLabel"
        :output-label="layout.outputLabel"
        :no-output-text="layout.noOutputText"
        :is-open-by-default="detail === 'open'"
    />
</template>
