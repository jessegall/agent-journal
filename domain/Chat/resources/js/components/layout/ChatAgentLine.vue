<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import ToolButton from "@components/button/ToolButton.vue";
import ChatAgentBar from "../display/ChatAgentBar.vue";
import ChatAgentMenu from "../display/ChatAgentMenu.vue";
import type { ShownAgentBar } from "../../exports/shownAgentBar";
import type { ChatShowPage } from "@generated/types/chat";

/**
 * The line under a chat's composer: what its agent does, the project it works in with the Git branch it is on, and the agent's menu at the end.
 */

// ----------[ Setup ]----------

defineProps<{
    bar: ShownAgentBar;
    activity: ChatShowPage["agentActivity"];
    menu: ChatShowPage["agentMenu"];
    usage: ChatShowPage["agentUsage"];
    isStartInSight?: boolean;
}>();
</script>

<template>
    <div class="flex h-7 min-w-0 items-center gap-3 px-1" data-chat-agent-line>
        <ChatAgentBar :bar="bar" :activity="activity" :is-start-in-sight="isStartInSight" />
        <template v-if="bar.location">
            <ToolButton
                icon="folder"
                :label="bar.location.label"
                :href="bar.location.href"
                class="ml-auto"
                data-chat-toolbar-place
            />
            <span
                v-if="bar.branch"
                class="-ml-2 flex max-w-48 min-w-0 items-center gap-1.5 text-[11px] text-text-3"
                :title="bar.branch"
                data-chat-toolbar-branch
            >
                <Icon name="branch" :size="12" class="flex-none" />
                <span class="truncate">{{ bar.branch }}</span>
            </span>
        </template>
        <template v-if="menu">
            <span class="flex flex-none" :class="{ 'ml-auto': !bar.location }" data-chat-agent-menu>
                <ChatAgentMenu :menu="menu" :usage="usage" />
            </span>
        </template>
    </div>
</template>
