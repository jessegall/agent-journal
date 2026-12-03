<script setup lang="ts">
import ToolbarRegion from "./partials/ToolbarRegion.vue";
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
    projectChoices: NewChatPage["projectChoices"];
    selectedProjectId: NewChatPage["selectedProjectId"];
}>();
const agentName = computed(() => `Agent ${props.chat.agents.length + 1}`);

</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-new-chat-page>
        <ToolbarRegion label="Chats" data-chat-bar>
            <div class="flex h-full min-w-0 flex-1 items-center overflow-hidden">
                <ChosenAgent :agents="chat.agents" :next-agents="chat.nextAgents" />
            </div>
        </ToolbarRegion>
        <div class="flex min-h-0 flex-1 overflow-y-auto px-4 py-6">
            <NewChatForm
                :agent-name="agentName"
                :profiles="profiles"
                :selected-profile-key="selectedProfileKey"
                :project-choices="projectChoices"
                :selected-project-id="selectedProjectId"
            />
        </div>
    </div>
</template>
