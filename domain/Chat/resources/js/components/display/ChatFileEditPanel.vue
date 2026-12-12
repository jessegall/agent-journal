<script setup lang="ts">
import { computed } from "vue";
import { useStoredChoice } from "@shared/useStoredChoice";
import ChatFileEditList from "../list/ChatFileEditList.vue";
import ChatPanelViewMenu from "../menu/ChatPanelViewMenu.vue";
import type { ChatFileEditData, ChatPanelData } from "@generated/types/chat";

/**
 * The panel beside a chat that lists the files its agents changed, as cards or flush, with five lines of each change
 * or all of them, as the viewer chose.
 */
// Every panel is handed the chat's layout too; this one draws without it.
defineOptions({ inheritAttrs: false });
const props = defineProps<{ panel: ChatPanelData; items?: ChatFileEditData[] }>();

const look = useStoredChoice(`chat-panel-look:${props.panel.key}`, ["cards", "flush"] as const);
const length = useStoredChoice(`chat-panel-length:${props.panel.key}`, ["short", "all"] as const);

const options = computed(() => [
    {
        label: "Show as",
        choices: [
            { key: "cards", label: "Cards" },
            { key: "flush", label: "Flush" },
        ],
        chosen: look.value,
    },
    {
        label: "Lines",
        choices: [
            { key: "short", label: "5 lines a change" },
            { key: "all", label: "Every line" },
        ],
        chosen: length.value,
    },
]);

function choose(index: number, choice: string): void {
    if (index === 0) look.value = choice === "flush" ? "flush" : "cards";
    else length.value = choice === "all" ? "all" : "short";
}
</script>

<template>
    <ChatPanelViewMenu :options="options" @choose="choose" />
    <ChatFileEditList
        :edits="items"
        :empty-text="panel.emptyNotice.title"
        :empty-line="panel.emptyNotice.text"
        :empty-icon="panel.emptyNotice.icon"
        :is-flush="look === 'flush'"
        :shows-every-line="length === 'all'"
    />
</template>
