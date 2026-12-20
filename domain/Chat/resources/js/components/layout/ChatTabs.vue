<script setup lang="ts">
import Tabs from "@components/tabs/Tabs.vue";
import Tab from "@components/tabs/Tab.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import IconButton from "@components/button/IconButton.vue";
import type { ChatLayoutData } from "@generated/types/chat";
import UnreadBadge from "../display/UnreadBadge.vue";

/**
 * The open chats, each a tab that can be closed or dragged to another place, and at the right the chat's agent with its
 * menu, New chat and All chats.
 */

// ----------[ Setup ]----------

defineProps<{
    layout: ChatLayoutData;
}>();

const emit = defineEmits<{
    closeTab: [key: string];
    moveTab: [key: string, before: string | null];
}>();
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
                    <template v-if="tab.agent">
                        <DriverMark :mark="tab.agent.mark" :size="12" :state="tab.agent.status" />
                    </template>
                    <span class="min-w-0 truncate">{{ tab.label }}</span>
                    <UnreadBadge :count="tab.count" />
                </Tab>
            </template>
        </template>
    </Tabs>
    <span class="flex flex-none items-center gap-0.5 px-1.5" data-chat-bar-actions>
        <IconButton icon="plus" :label="layout.newChatLabel" size="sm" :href="layout.newChatHref" data-new-chat />
    </span>
</template>
