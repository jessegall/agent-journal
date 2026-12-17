<script setup lang="ts">
import Tabs from "@components/tabs/Tabs.vue";
import Tab from "@components/tabs/Tab.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import TabCount from "@components/tabs/TabCount.vue";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import type { AgentState } from "@components/display/agentState";
import type { ChatAgentMenuData, ChatLayoutData, ChatTabData } from "@generated/types/chat";
import ChatAgentMenu from "../display/ChatAgentMenu.vue";

/**
 * The open chats, each a tab that can be closed or dragged to another place, and at the right the chat's agent with its
 * menu, New chat and All chats.
 */

// ----------[ Setup ]----------

defineProps<{
    layout: ChatLayoutData;
    agentMenu?: ChatAgentMenuData | null;
}>();

const emit = defineEmits<{
    closeTab: [key: string];
    moveTab: [key: string, before: string | null];
}>();

// ----------[ Methods ]----------

function stateOf(tab: ChatTabData): AgentState | undefined {
    if (tab.isWorking) return "working";

    return tab.isOnline ? undefined : "idle";
}
</script>

<template>
    <Tabs
        variant="bare"
        :label="layout.tabsLabel"
        :model-value="layout.currentKey"
        :has-panels="false"
        keeps-page-state
        reorderable
        class="min-w-0 flex-1 overflow-x-auto [scrollbar-width:none]"
        @close="emit('closeTab', $event)"
        @move="(key, before) => emit('moveTab', key, before)"
    >
        <template #tabs>
            <template v-for="tab in layout.tabs" :key="tab.key">
                <Tab
                    bare
                    strip
                    :value="tab.key"
                    :label="tab.label"
                    :href="tab.href"
                    closable
                    :data-chat-tab="tab.key"
                    class="flex min-w-0 items-center gap-1.5 whitespace-nowrap"
                >
                    <template v-if="tab.isLocal">
                        <Icon name="laptop" :size="12" :class="tab.isOnline ? 'text-text' : 'text-text-3 opacity-50'" />
                    </template>
                    <template v-else-if="tab.mark">
                        <DriverMark :mark="tab.mark" :size="12" :state="stateOf(tab)" />
                    </template>
                    <span class="min-w-0 truncate">{{ tab.label }}</span>
                    <template v-if="tab.count !== null">
                        <TabCount :count="tab.count" alert :aria-label="`${tab.count}`" />
                    </template>
                </Tab>
            </template>
        </template>
    </Tabs>
    <span class="flex flex-none items-center gap-0.5 px-1.5" data-chat-bar-actions>
        <template v-if="agentMenu">
            <ChatAgentMenu :menu="agentMenu" :open-key="layout.panel.openKey" />
        </template>
        <IconButton icon="plus" :label="layout.newChatLabel" size="sm" :href="layout.newChatHref" data-new-chat />
        <IconButton icon="list" :label="layout.listLabel" size="sm" :href="layout.listHref" data-all-chats />
    </span>
</template>
