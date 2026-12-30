<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import ToolButton from "@components/button/ToolButton.vue";
import { provideAgentUsage } from "../../composables/agentUsage";
import ChatAgentBar from "../display/ChatAgentBar.vue";
import ChatAgentMenu from "../display/ChatAgentMenu.vue";
import ChatWorkMenu from "./ChatWorkMenu.vue";
import type { PageActionData } from "@generated/types/core";
import type { ChatAgentTurnData, ChatShowPage, ChatWorkOptionData } from "@generated/types/chat";

/**
 * The line under a chat's composer: what its agent does, the project it works in with the Git branch it is on, what its
 * agents may do in a chat shared with another place, and the agent's menu at the end.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    bar: ChatShowPage["agentBar"];
    turn: ChatAgentTurnData;
    activity: ChatShowPage["agentActivity"];
    menu: ChatShowPage["agentMenu"];
    usage: ChatShowPage["agentUsage"];
    isStartInSight?: boolean;
    workOptions?: ChatWorkOptionData[];
    workSettings?: PageActionData[];
}>();

// ----------[ Composables ]----------

provideAgentUsage(() => props.usage);
</script>

<template>
    <div class="flex h-7 min-w-0 items-center gap-3 px-1" data-chat-agent-line>
        <ChatAgentBar :bar="bar" :turn="turn" :activity="activity" :is-start-in-sight="isStartInSight" />
        <template v-if="bar.location">
            <ToolButton
                icon="folder"
                :label="bar.location.label"
                :href="bar.location.href"
                class="ml-auto"
                data-chat-toolbar-place
            />
            <template v-if="bar.branch">
                <span
                    class="-ml-2 flex max-w-48 min-w-0 items-center gap-1.5 text-[11px] text-text-3"
                    :title="bar.branch"
                    data-chat-toolbar-branch
                >
                    <Icon name="branch" :size="12" class="flex-none" />
                    <span class="truncate">{{ bar.branch }}</span>
                </span>
            </template>
        </template>
        <template v-if="workOptions?.length">
            <span class="flex flex-none" :class="{ 'ml-auto': !bar.location }">
                <ChatWorkMenu :options="workOptions" :settings="workSettings ?? []" />
            </span>
        </template>
        <template v-if="menu">
            <span
                class="flex flex-none"
                :class="{ 'ml-auto': !bar.location && !workOptions?.length }"
                data-chat-agent-menu
            >
                <ChatAgentMenu :menu="menu" />
            </span>
        </template>
    </div>
</template>
