<script setup lang="ts">
import NoticeBar from "@components/feedback/NoticeBar.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { router, useForm } from "@inertiajs/vue3";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { ref } from "vue";
import ChatChoices from "../components/layout/ChatChoices.vue";
import ChatPanelButton from "../components/layout/ChatPanelButton.vue";
import ChatTabs from "../components/layout/ChatTabs.vue";
import { useChatChoicesShortcut } from "../composables/useChatChoicesShortcut";
import type { ChatLayoutData } from "@generated/types/chat";

/**
 * The chat page's frame as the design draws it: one 44 px header with the chats you have open, the button for the panel
 * and the chat's menu; the conversation in the reading width, with the chat's child pages in the panel beside it. The
 * list of chats opens from the open chat's tab.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: ChatLayoutData;
}>();

// ----------[ State ]----------

const isChoicesOpen = ref(false);
const choicesAnchor = ref<HTMLElement | null>(null);

// ----------[ Lifecycle ]----------

useChatChoicesShortcut(openChoicesFromKeyboard);

// ----------[ Methods ]----------

function openChoices(anchor: HTMLElement): void {
    choicesAnchor.value = anchor;
    isChoicesOpen.value = !isChoicesOpen.value;
}

function openChoicesFromKeyboard(): void {
    const tab = document.querySelector<HTMLElement>(`[data-chat-tab="${props.layout.currentKey}"]`);

    if (tab !== null) {
        choicesAnchor.value = tab;
        isChoicesOpen.value = true;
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

    useForm({}).post(tabs[index].closeUrl, {
        preserveScroll: true,
        preserveState: true,
        only: ["layout"],
        onSuccess: () => isOpen && router.visit(next?.href ?? props.layout.listHref),
    });
}

function moveTab(key: string, before: string | null): void {
    const tab = props.layout.tabs.find((candidate) => candidate.key === key);

    if (tab === undefined) {
        return;
    }

    const others = props.layout.tabs.filter((candidate) => candidate.key !== key);
    const index = before === null ? others.length : others.findIndex((candidate) => candidate.key === before);

    useForm({ after: others[index - 1]?.key ?? null, before: others[index]?.key ?? null }).post(tab.moveUrl, {
        preserveScroll: true,
        preserveState: true,
        only: ["layout"],
    });
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-chat-page>
        <PagePanelLayout :panel="layout.panel">
            <header
                role="region"
                :aria-label="layout.tabsLabel"
                class="flex h-11 flex-none items-center gap-1 border-b border-line px-2 text-body"
                data-chat-bar
            >
                <ChatTabs :layout="layout" @close-tab="closeTab" @move-tab="moveTab" @open-choices="openChoices" />
                <ChatPanelButton :panel="layout.panel" />
                <template v-if="layout.contextMenu">
                    <ItemMenuButton
                        round
                        :mark="layout.contextMenu.mark"
                        :subject="layout.menuSubject"
                        data-chat-toolbar-menu
                    />
                </template>
            </header>
            <template v-if="layout.offlineNotice">
                <NoticeBar :text="layout.offlineNotice" />
            </template>
            <div class="@container relative mx-auto flex min-h-0 w-full max-w-190 flex-1 flex-col">
                <slot />
            </div>
            <template #panel><slot name="panel" /></template>
        </PagePanelLayout>
        <ChatChoices v-model:open="isChoicesOpen" :anchor="choicesAnchor" :current-key="layout.currentKey" />
    </div>
</template>
