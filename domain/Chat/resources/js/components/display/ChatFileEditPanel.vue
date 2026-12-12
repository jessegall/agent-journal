<script setup lang="ts">
import ChatFileEditList from "../list/ChatFileEditList.vue";
import type { ChatFileEditData, ChatPanelData } from "@generated/types/chat";

/**
 * The panel beside a chat that lists the files its agents changed.
 */
defineProps<{ panel: ChatPanelData; items?: ChatFileEditData[] }>();
</script>

<template>
    <ChatFileEditList
        :edits="items"
        :empty-text="panel.emptyNotice.title"
        :empty-line="panel.emptyNotice.text"
        :empty-icon="panel.emptyNotice.icon"
    />
</template>
