<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import type { ChatWindowData, NewChatPage } from "@generated/types/chat";
import { computed } from "vue";
import ChosenAgent from "./ChosenAgent.vue";
import NewChatForm from "./partials/NewChatForm.vue";

/**
 * New chat as its own page: the chat tabs in the bar on top, and below, centered, the choices a new chat starts on.
 */
const props = defineProps<{
    chat: ChatWindowData;
    profiles: NewChatPage["profiles"];
    selectedProfileKey: NewChatPage["selectedProfileKey"];
}>();
const agentName = computed(() => `Agent ${props.chat.agents.length + 1}`);

setLayoutProps({ title: "New chat" });
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-new-chat-page>
        <div
            class="flex h-[38px] flex-none items-center gap-1 border-b border-border pr-3 text-body"
            role="region"
            aria-label="Chats"
            data-chat-bar
        >
            <div class="flex h-full min-w-0 flex-1 items-center overflow-hidden">
                <ChosenAgent :agents="chat.agents" :next-agents="chat.nextAgents" />
            </div>
        </div>
        <div class="flex min-h-0 flex-1 overflow-y-auto px-4 py-6">
            <NewChatForm :agent-name="agentName" :profiles="profiles" :selected-profile-key="selectedProfileKey" />
        </div>
    </div>
</template>
