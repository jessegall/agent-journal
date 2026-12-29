<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { ref, useTemplateRef } from "vue";
import ChatSwitcher from "../components/menu/ChatSwitcher.vue";
import ChatHeader from "../components/layout/ChatHeader.vue";
import ChatNoticeBar from "../components/layout/ChatNoticeBar.vue";
import { useChatTabs } from "../composables/useChatTabs";
import { useChatSwitcherShortcut } from "../composables/useChatSwitcherShortcut";
import { besideAddressOf } from "../recordAddresses";
import { pressedJournalLink } from "@shared/writtenLinks";
import type { ChatLayoutData } from "@generated/types/chat";
import type { PagePanelData } from "@generated/types/core";

/**
 * The chat page's frame: the header with the chats you have open, what is pinned below it, the conversation in the
 * reading width, and the chat's child pages in the panel beside it.
 * A record a text links to opens beside the chat too, in the tab its sort of record has there. Alone, the conversation has
 * only the header above it: the notice and the pins come in once it is no longer, and keep their place until then.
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
const page = useTemplateRef<HTMLElement>("page");

// ----------[ Composables ]----------

const { shownLayout, isOpening, close, move } = useChatTabs(() => props.layout);

// ----------[ Lifecycle ]----------

useChatSwitcherShortcut(openSwitcherFromKeyboard);

// ----------[ Methods ]----------

function openBesideChat(event: MouseEvent): void {
    const url = pressedJournalLink(event);
    const href = url === null ? undefined : besideAddressOf(url.pathname, props.layout.recordAddresses);

    if (href === undefined) return;

    event.preventDefault();
    router.visit(href, { preserveScroll: true, preserveState: true });
}

function openSwitcher(anchor: HTMLElement): void {
    switcherAnchor.value = anchor;
    isSwitcherOpen.value = !isSwitcherOpen.value;
}

function openSwitcherFromKeyboard(): void {
    const trigger = page.value?.querySelector<HTMLElement>("[data-chat-switcher-trigger]");

    if (trigger) {
        switcherAnchor.value = trigger;
        isSwitcherOpen.value = true;
    }
}
</script>

<template>
    <div ref="page" class="flex h-full min-h-0 flex-col" data-chat-page @click="openBesideChat">
        <PagePanelLayout :panel="panel">
            <template #default="{ panel: panelButtons }">
                <ChatHeader
                    :layout="shownLayout"
                    :panel="panelButtons"
                    @close-tab="close"
                    @move-tab="move"
                    @open-switcher="openSwitcher"
                >
                    <slot name="cards" />
                </ChatHeader>
                <div
                    class="flex flex-col transition-opacity duration-[600ms]"
                    :class="isAlone ? 'invisible opacity-0' : 'opacity-100'"
                    data-chat-surroundings
                >
                    <ChatNoticeBar :notice="layout.notice" />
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
            <template #panel><slot name="panel" /></template>
        </PagePanelLayout>
        <ChatSwitcher v-model:open="isSwitcherOpen" :anchor="switcherAnchor" :current-key="layout.currentKey" />
    </div>
</template>
