<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import PagesButton from "@components/layout/PagesButton.vue";
import PageBar from "@components/layout/PageBar.vue";
import type { ChatLayoutData } from "@generated/types/chat";
import type { PagePanelData } from "@generated/types/core";
import { useFullScreen } from "@shared/fullScreen";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";
import FloatChatButton from "../open/FloatChatButton.vue";
import ChatPanelButton from "./ChatPanelButton.vue";
import ChatTabs from "./ChatTabs.vue";

/**
 * The one line on top of a chat: the chats you have open with the menu of the one you look at after them, and at the
 * right the buttons of its floating cards, Undock, Full screen and the button of the panel. In full screen the menu, the
 * cards and the way out stay.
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

const ENTER_LABEL = translate("chat.frontend.layout.chat_header.full_screen");
const EXIT_LABEL = translate("chat.frontend.layout.chat_header.exit_full_screen");
const SHORTCUT_GROUP = translate("core.frontend.shared.shortcuts.this_page");

// ----------[ Composables ]----------

const { isFullScreen, enterFullScreen, leaveFullScreen } = useFullScreen();

// ----------[ Lifecycle ]----------

useShortcuts(SHORTCUT_GROUP, [{ keys: ["Esc"], does: EXIT_LABEL }], isFullScreen);

// ----------[ Methods ]----------

function toggleFullScreen(): void {
    if (isFullScreen.value) leaveFullScreen();
    else enterFullScreen();
}
</script>

<template>
    <PageBar role="region" :aria-label="layout.tabsLabel" class="gap-1 px-2 text-body" data-chat-bar>
        <PagesButton v-show="!isFullScreen" />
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
            <FloatChatButton v-show="!isFullScreen" :chat-key="layout.currentKey" />
            <IconButton
                round
                size="lg"
                :icon="isFullScreen ? 'narrow' : 'wide'"
                :label="isFullScreen ? EXIT_LABEL : ENTER_LABEL"
                data-chat-full-screen
                @click="toggleFullScreen"
            />
        </template>
        <div v-show="!isFullScreen" class="contents">
            <ChatPanelButton :panel="panel" />
        </div>
    </PageBar>
</template>
