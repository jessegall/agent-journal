<script setup lang="ts">
import { computed } from "vue";
import type { ConversationHeaderData } from "@generated/types/chat";
import ChatTabs from "./partials/ChatTabs.vue";
import { useStatusAnnouncement } from "../../composables/useStatusAnnouncement";

/**
 * The chat bar: the open chats as tabs with New chat and the chat list. The chosen agent is named
 * in its chat, above the composer; here its state changes are read out.
 */
const props = defineProps<Pick<ConversationHeaderData,"selectedAgents" | "selectedAgentId">>();

const selected = computed(() => props.selectedAgents.find((agent) => agent.id === props.selectedAgentId));
const announcement = useStatusAnnouncement(
    () => selected.value?.status,
    () => false,
);
</script>

<template>
    <div class="relative z-90 flex h-full min-w-0 flex-1 items-center gap-2" data-chosen-agent>
        <ChatTabs :agents="selectedAgents" :selected-agent-id="selectedAgentId" />
        <p class="sr-only" aria-live="polite">{{ announcement.polite.value }}</p>
        <p class="sr-only" role="alert">{{ announcement.alert.value }}</p>
    </div>
</template>
