<script setup lang="ts">
import Tabs from "@components/tabs/Tabs.vue";
import Tab from "@components/tabs/Tab.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import TabCount from "@components/tabs/TabCount.vue";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import BaseButton from "@components/button/BaseButton.vue";
import type { AgentState } from "@components/display/agentState";
import type { ChatLayoutData, ChatTabData } from "@generated/types/chat";

/**
 * The open chats, each a tab that can be closed or dragged to another place.
 */

// ----------[ Setup ]----------

defineProps<{
    layout: ChatLayoutData;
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
    <BaseButton
        class="relative -ml-px flex flex-none items-center gap-1.5 border-x border-line px-2.5 before:pointer-events-none before:absolute before:inset-y-0 before:-left-1.5 before:w-1.5 before:backdrop-blur-[1.5px] before:[mask-image:linear-gradient(to_left,black,transparent)] before:content-[''] text-small whitespace-nowrap text-text-2 hover:bg-hover"
        :href="layout.newChatHref"
        data-new-chat
    >
        <Icon name="plus" :size="14" />
        <span>{{ layout.newChatLabel }}</span>
    </BaseButton>
    <span class="flex flex-none items-center gap-0.5 px-1.5">
        <IconButton icon="list" :label="layout.listLabel" size="sm" :href="layout.listHref" data-all-chats />
    </span>
</template>
