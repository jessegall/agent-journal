<script setup lang="ts">
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import PagesButton from "@components/layout/PagesButton.vue";
import type { ChatLayoutData } from "@generated/types/chat";
import type { PagePanelData } from "@generated/types/core";
import ChatPanelButton from "./ChatPanelButton.vue";
import ChatTabs from "./ChatTabs.vue";

/**
 * The one line on top of a chat: the chats you have open, the chat's menu straight after them, and the button of the panel
 * at the right.
 */

// ----------[ Setup ]----------

defineProps<{
    layout: ChatLayoutData;
    panel: PagePanelData;
}>();

const emit = defineEmits<{
    closeTab: [key: string];
    moveTab: [key: string, before: string | null];
    openSwitcher: [anchor: HTMLElement];
}>();
</script>

<template>
    <header
        role="region"
        :aria-label="layout.tabsLabel"
        class="flex h-11 flex-none items-center gap-1 border-b border-line px-2 text-body"
        data-chat-bar
    >
        <PagesButton />
        <ChatTabs
            :layout="layout"
            @close-tab="emit('closeTab', $event)"
            @move-tab="(key, before) => emit('moveTab', key, before)"
            @open-switcher="emit('openSwitcher', $event)"
        >
            <template v-if="layout.contextMenu" #end>
                <ItemMenuButton
                    class="ml-0.5"
                    :mark="layout.contextMenu.mark"
                    :subject="layout.menuSubject"
                    data-chat-toolbar-menu
                />
            </template>
        </ChatTabs>
        <ChatPanelButton :panel="panel" />
    </header>
</template>
