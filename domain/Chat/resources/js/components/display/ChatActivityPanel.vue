<script setup lang="ts">
import ChatActivityList from "../list/ChatActivityList.vue";
import type { ChatActivityData, ChatLayoutData, ChatPanelData } from "@generated/types/chat";

/**
 * A panel beside a chat that lists what its agents did, each line opening to its input and output: the activity, the
 * subagents and the terminal.
 */
defineProps<{ panel: ChatPanelData; layout: ChatLayoutData; items?: ChatActivityData[] }>();
</script>

<template>
    <ChatActivityList
        :lines="items"
        :empty-text="panel.emptyNotice.title"
        :empty-line="panel.emptyNotice.text"
        :empty-icon="panel.emptyNotice.icon"
        :input-label="layout.inputLabel"
        :output-label="layout.outputLabel"
        :no-output-text="layout.noOutputText"
    />
</template>
