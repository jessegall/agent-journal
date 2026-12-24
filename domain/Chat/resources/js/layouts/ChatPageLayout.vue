<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import CopyableText from "@components/display/CopyableText.vue";
import NoticeBar from "@components/feedback/NoticeBar.vue";
import SlidingBar from "@components/layout/SlidingBar.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { ref } from "vue";
import ChatSwitcher from "../components/menu/ChatSwitcher.vue";
import ChatHeader from "../components/layout/ChatHeader.vue";
import { useChatTabs } from "../composables/useChatTabs";
import { useChatSwitcherShortcut } from "../composables/useChatSwitcherShortcut";
import { pressedJournalLink } from "@shared/writtenLinks";
import type { ChatLayoutData } from "@generated/types/chat";
import type { PagePanelData } from "@generated/types/core";

/**
 * The chat page's frame: the header with the chats you have open, what is pinned below it, the conversation in the
 * reading width, and the chat's child pages in the panel beside it. The list of chats opens from the open chat's tab.
 * A record a text links to opens beside the chat too, in the tab its sort of record has there. Alone, only the
 * conversation shows: the header, the notice, the pins and the panel come in once it is no longer.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        layout: ChatLayoutData;
        panel: PagePanelData;
        isAlone?: boolean;
    }>(),
    {
        isAlone: false,
    },
);

// ----------[ State ]----------

const isSwitcherOpen = ref(false);
const switcherAnchor = ref<HTMLElement | null>(null);

// ----------[ Composables ]----------

const { shownLayout, isOpening, close, move } = useChatTabs(() => props.layout);

// ----------[ Lifecycle ]----------

useChatSwitcherShortcut(openSwitcherFromKeyboard);

// ----------[ Methods ]----------

function openBesideChat(event: MouseEvent): void {
    const url = pressedJournalLink(event);
    const [, list, record, ...rest] = url?.pathname.split("/") ?? [];
    const tab = props.panel.tabs.find(({ href }) => list && href.endsWith(`/${list}`));

    if (!url || !tab || !record || rest.length > 0) return;

    event.preventDefault();
    router.visit(`${tab.href}/${record}`, { preserveScroll: true, preserveState: true });
}

function openSwitcher(anchor: HTMLElement): void {
    switcherAnchor.value = anchor;
    isSwitcherOpen.value = !isSwitcherOpen.value;
}

function openSwitcherFromKeyboard(): void {
    const tab = document.querySelector<HTMLElement>(`[data-chat-tab="${props.layout.currentKey}"]`);

    if (tab !== null) {
        switcherAnchor.value = tab;
        isSwitcherOpen.value = true;
    }
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-chat-page @click="openBesideChat">
        <PagePanelLayout :panel="panel">
            <template #default="{ panel: panelButtons }">
                <div
                    class="flex flex-col transition-opacity duration-[600ms]"
                    :class="isAlone ? 'invisible opacity-0' : 'opacity-100'"
                    data-chat-surroundings
                >
                    <ChatHeader
                        :layout="shownLayout"
                        :panel="panelButtons"
                        @close-tab="close"
                        @move-tab="move"
                        @open-switcher="openSwitcher"
                    >
                        <slot name="cards" />
                    </ChatHeader>
                    <SlidingBar :is-shown="Boolean(layout.offlineNotice)">
                        <NoticeBar :text="layout.offlineNotice ?? ''">
                            <template v-if="layout.offlineCommand">
                                <CopyableText :text="layout.offlineCommand" />
                            </template>
                            <template v-if="layout.offlineAction">
                                <PageActionButton :action="layout.offlineAction" />
                            </template>
                        </NoticeBar>
                    </SlidingBar>
                    <slot name="pins" />
                </div>
                <div
                    class="@container relative mx-auto flex min-h-0 w-full max-w-190 flex-1 flex-col transition-opacity"
                    :class="{ 'opacity-40 delay-200': isOpening }"
                    :aria-busy="isOpening"
                >
                    <slot />
                </div>
            </template>
            <template #panelActions><slot name="panelActions" /></template>
            <template #panel><slot v-if="!isAlone" name="panel" /></template>
        </PagePanelLayout>
        <ChatSwitcher v-model:open="isSwitcherOpen" :anchor="switcherAnchor" :current-key="layout.currentKey" />
    </div>
</template>
