<script setup lang="ts">
import PageHeader from "@components/reader/PageHeader.vue";
import ChatConversation from "@domain/chat/exports/ChatConversation.vue";
import type { ChatShowPage } from "@domain/chat/exports/types";

/** The conversation of one chat. */

// ----------[ Setup ]----------

const props = defineProps<
    { title: string } & Pick<
        ChatShowPage,
        | "conversation"
        | "entries"
        | "newestEntries"
        | "agentBar"
        | "agentTurn"
        | "agentMenu"
        | "agentUsage"
        | "agentActivity"
        | "agentText"
        | "agentStarts"
        | "connection"
        | "composerTop"
        | "dock"
        | "dockOverflow"
        | "missedReplies"
        | "childStates"
    >
>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-col">
        <PageHeader :title="title" />
        <ChatConversation v-bind="props" class="min-h-0 flex-1" />
    </div>
</template>
