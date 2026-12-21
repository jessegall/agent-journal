<script setup lang="ts">
import ToolButton from "@components/button/ToolButton.vue";
import ChatAgentBar from "../display/ChatAgentBar.vue";
import ChatAgentMenu from "../display/ChatAgentMenu.vue";
import type { ChatShowPage } from "@generated/types/chat";

/**
 * The line under a chat's composer: what its agent does, the project it works in and the agent's menu at the end.
 */

// ----------[ Setup ]----------

defineProps<{
    bar?: ChatShowPage["agentBar"];
    activity?: ChatShowPage["agentActivity"];
    menu?: ChatShowPage["agentMenu"];
    isStartInSight?: boolean;
}>();
</script>

<template>
    <div class="flex h-7 min-w-0 items-center gap-3 px-1" data-chat-agent-line>
        <template v-if="bar">
            <ChatAgentBar :bar="bar" :activity="activity" :is-start-in-sight="isStartInSight" />
        </template>
        <template v-if="bar?.location">
            <ToolButton
                icon="folder"
                :label="bar.location.label"
                :href="bar.location.href"
                class="ml-auto"
                data-chat-toolbar-place
            />
        </template>
        <template v-if="menu">
            <span class="flex flex-none" :class="{ 'ml-auto': !bar?.location }" data-chat-agent-menu>
                <ChatAgentMenu :menu="menu" />
            </span>
        </template>
    </div>
</template>
