<script setup lang="ts">
import ChatAgentBar from "../display/ChatAgentBar.vue";
import ChatAgentMenu from "../display/ChatAgentMenu.vue";
import type { ChatShowPage } from "@generated/types/chat";

/**
 * The line under a chat's composer: what its agent runs on and does, and the agent's menu at the end.
 */

// ----------[ Setup ]----------

defineProps<{
    bar?: ChatShowPage["agentBar"];
    activity?: ChatShowPage["agentActivity"];
    menu?: ChatShowPage["agentMenu"];
}>();
</script>

<template>
    <div class="flex h-7 min-w-0 items-center gap-3 px-1" data-chat-agent-line>
        <template v-if="bar">
            <ChatAgentBar :bar="bar" :activity="activity" />
        </template>
        <template v-if="menu">
            <span class="ml-auto flex flex-none" data-chat-agent-menu>
                <ChatAgentMenu :menu="menu" />
            </span>
        </template>
    </div>
</template>
