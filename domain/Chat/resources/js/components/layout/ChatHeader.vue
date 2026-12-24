<script setup lang="ts">
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import PagesButton from "@components/layout/PagesButton.vue";
import PageBar from "@components/layout/PageBar.vue";
import type { ChatLayoutData } from "@generated/types/chat";
import type { PagePanelData } from "@generated/types/core";
import FloatChatButton from "../open/FloatChatButton.vue";
import ChatPanelButton from "./ChatPanelButton.vue";
import ChatTabs from "./ChatTabs.vue";

/**
 * The one line on top of a chat: the chats you have open with the menu of the one you look at after them, and at the
 * right the buttons of its floating cards, Undock and the button of the panel.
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
    <PageBar role="region" :aria-label="layout.tabsLabel" class="gap-1 px-2 text-body" data-chat-bar>
        <PagesButton />
        <ChatTabs
            :layout="layout"
            @close-tab="emit('closeTab', $event)"
            @move-tab="(key, before) => emit('moveTab', key, before)"
            @open-switcher="emit('openSwitcher', $event)"
        >
            <template v-if="layout.contextMenu">
                <ItemMenuButton
                    :mark="layout.contextMenu.mark"
                    :subject="layout.menuSubject"
                    :title="layout.title"
                    data-chat-toolbar-menu
                />
            </template>
        </ChatTabs>
        <slot />
        <template v-if="layout.contextMenu">
            <FloatChatButton :chat-key="layout.currentKey" />
        </template>
        <ChatPanelButton :panel="panel" />
    </PageBar>
</template>
