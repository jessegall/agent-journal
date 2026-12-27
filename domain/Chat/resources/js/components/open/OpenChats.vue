<script setup lang="ts">
import { useChatWindows } from "../../composables/useChatWindows";
import { useOpenChatShortcut } from "../../composables/useChatSwitcherShortcut";
import { useOpenChats } from "../../composables/useOpenChats";
import OpenChatTabs from "./OpenChatTabs.vue";
import { ChatChooser, OpenChatWindow } from "./windowComponents";

/**
 * The chats this tab keeps open over every page: the windows, the minimised ones at the bottom, and the list to open one
 * from.
 */

// ----------[ Composables ]----------

const { isChooserOpen, justOpened, open, minimise, close, move, bringToFront } = useOpenChats();
const { isPhone, shown, byLevel, frontKey, tabKeys, tabsRight, chats, conversations, forgetOpened } = useChatWindows();

// ----------[ Lifecycle ]----------

useOpenChatShortcut(openChooser);

// ----------[ Methods ]----------

function openChooser(): void {
    isChooserOpen.value = true;
}
</script>

<template>
    <template v-for="window in shown" :key="window.key">
        <OpenChatWindow
            :chat-key="window.key"
            :chat="chats[window.key] ?? null"
            :conversation="conversations[window.key] ?? null"
            :position="window.position"
            :order="byLevel.indexOf(window.key) + 1"
            :is-in-front="window.key === frontKey"
            :is-on-phone="isPhone"
            :takes-focus="window.key === justOpened"
            @move="move(window.key, $event)"
            @front="bringToFront(window.key)"
            @minimise="minimise(window.key)"
            @close="close(window.key)"
            @focused="forgetOpened"
        />
    </template>
    <template v-if="tabKeys.length > 0">
        <OpenChatTabs :chat-keys="tabKeys" :chats="chats" :right="tabsRight" @open="open" @close="close" />
    </template>
    <template v-if="isChooserOpen"><ChatChooser @close="isChooserOpen = false" @open="open" /></template>
</template>
