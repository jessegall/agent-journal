<script setup lang="ts">
import ToolbarRegion from "./partials/ToolbarRegion.vue";
import type { NewChatPage } from "@generated/types/chat";
import SelectedAgent from "./SelectedAgent.vue";
import NewChatForm from "./partials/NewChatForm.vue";

/**
 * New chat as its own page: the chat tabs in the bar on top, and below, centered, the choices a new chat starts on.
 */
defineProps<{
    conversation: NewChatPage["conversation"];
    profiles: NewChatPage["profiles"];
    defaultProfileKey: NewChatPage["defaultProfileKey"];
    projectChoices: NewChatPage["projectChoices"];
    suggestedName: NewChatPage["suggestedName"];
    startProjectId: NewChatPage["startProjectId"];
}>();
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-new-chat-page>
        <ToolbarRegion label="Chats" data-chat-bar>
            <div class="flex h-full min-w-0 flex-1 items-center overflow-hidden">
                <SelectedAgent :selected-agents="conversation.selectedAgents" />
            </div>
        </ToolbarRegion>
        <div class="flex min-h-0 flex-1 overflow-y-auto px-4 py-6">
            <NewChatForm
                :chat-name="suggestedName"
                :profiles="profiles"
                :default-profile-key="defaultProfileKey"
                :project-choices="projectChoices"
                :start-project-id="startProjectId"
            />
        </div>
    </div>
</template>
