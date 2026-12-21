<script setup lang="ts">
import CopyableText from "@components/display/CopyableText.vue";
import NoticeBar from "@components/feedback/NoticeBar.vue";
import { router, useForm } from "@inertiajs/vue3";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { ref } from "vue";
import ChatSwitcher from "../components/menu/ChatSwitcher.vue";
import ChatHeader from "../components/layout/ChatHeader.vue";
import { useChatSwitcherShortcut } from "../composables/useChatSwitcherShortcut";
import { pressedJournalLink } from "@shared/writtenLinks";
import type { ChatLayoutData } from "@generated/types/chat";

/**
 * The chat page's frame: the header with the chats you have open, what is pinned below it, the conversation in the
 * reading width, and the chat's child pages in the panel beside it, where a record linked in a text opens too. The list of chats opens from the open chat's tab.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: ChatLayoutData;
}>();

// ----------[ State ]----------

const isSwitcherOpen = ref(false);
const switcherAnchor = ref<HTMLElement | null>(null);

// ----------[ Lifecycle ]----------

useChatSwitcherShortcut(openSwitcherFromKeyboard);

// ----------[ Methods ]----------

/** Opens a record a text links to beside the chat, in the tab its sort of record has there; any other link is left alone. */
function openBesideChat(event: MouseEvent): void {
    const url = pressedJournalLink(event);
    const [, list, record, ...rest] = url?.pathname.split("/") ?? [];
    const tab = props.layout.panel.tabs.find(({ href }) => list && href.endsWith(`/${list}`));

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

function closeTab(key: string): void {
    const tabs = props.layout.tabs;
    const index = tabs.findIndex((candidate) => candidate.key === key);

    if (index === -1) {
        return;
    }

    const isOpen = key === props.layout.currentKey;
    const next = tabs[index - 1] ?? tabs[index + 1];
    const { closeUrl } = tabs[index];

    if (!closeUrl) {
        router.visit(next?.href ?? props.layout.listHref);

        return;
    }

    useForm({}).post(closeUrl, {
        preserveScroll: true,
        preserveState: true,
        only: ["layout"],
        onSuccess: () => isOpen && router.visit(next?.href ?? props.layout.listHref),
    });
}

function moveTab(key: string, before: string | null): void {
    const tab = props.layout.tabs.find((candidate) => candidate.key === key);

    if (!tab?.moveUrl) {
        return;
    }

    const others = props.layout.tabs.filter((candidate) => candidate.key !== key && candidate.moveUrl);
    const found = others.findIndex((candidate) => candidate.key === before);
    const index = found === -1 ? others.length : found;

    useForm({ after: others[index - 1]?.key ?? null, before: others[index]?.key ?? null }).post(tab.moveUrl, {
        preserveScroll: true,
        preserveState: true,
        only: ["layout"],
    });
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-chat-page @click="openBesideChat">
        <PagePanelLayout :panel="layout.panel">
            <template #default="{ panel }">
                <ChatHeader
                    :layout="layout"
                    :panel="panel"
                    @close-tab="closeTab"
                    @move-tab="moveTab"
                    @open-switcher="openSwitcher"
                />
                <template v-if="layout.offlineNotice">
                    <NoticeBar :text="layout.offlineNotice">
                        <CopyableText v-if="layout.offlineCommand" :text="layout.offlineCommand" />
                    </NoticeBar>
                </template>
                <slot name="pins" />
                <div class="@container relative mx-auto flex min-h-0 w-full max-w-190 flex-1 flex-col">
                    <slot />
                </div>
            </template>
            <template #panel><slot name="panel" /></template>
        </PagePanelLayout>
        <ChatSwitcher v-model:open="isSwitcherOpen" :anchor="switcherAnchor" :current-key="layout.currentKey" />
    </div>
</template>
