<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { ref, useTemplateRef } from "vue";
import ChatChoiceDialog from "../components/dialog/ChatChoiceDialog.vue";
import ChatSwitcher from "../components/menu/ChatSwitcher.vue";
import ChatHeader from "../components/layout/ChatHeader.vue";
import ChatNoticeBar from "../components/layout/ChatNoticeBar.vue";
import { useChatChoice } from "../composables/useChatChoice";
import { useChatTabs } from "../composables/useChatTabs";
import { useChatSwitcherShortcut } from "../composables/useChatSwitcherShortcut";
import { besideAddressOf } from "../recordAddresses";
import { useFullScreen } from "@shared/fullScreen";
import { pressedJournalLink } from "@shared/writtenLinks";
import type { ChatLayoutData } from "@generated/types/chat";
import type { PagePanelData } from "@generated/types/core";

/**
 * The chat page's frame: the header with the chats you have open, what is pinned below it, the conversation in the
 * reading width, and the chat's child pages in the panel beside it.
 * A record a text links to opens beside the chat too, in the tab its sort of record has there.
 * While the chat asks how it goes on, its messages and message box are blurred under the dialog that asks, which stands in for the bar of the notice.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: ChatLayoutData;
    panel: PagePanelData;
}>();

// ----------[ State ]----------

const isSwitcherOpen = ref(false);
const switcherAnchor = ref<HTMLElement | null>(null);
const page = useTemplateRef<HTMLElement>("page");

// ----------[ Composables ]----------

const { shownLayout, isOpening, close, move } = useChatTabs(() => props.layout);
const choice = useChatChoice(() => props.layout);
const { isFullScreen } = useFullScreen();

// ----------[ Lifecycle ]----------

useChatSwitcherShortcut(openSwitcherFromKeyboard);

// ----------[ Methods ]----------

function remindOfChoice(event: Event): void {
    const field = event.target;

    if (field instanceof HTMLTextAreaElement && field.closest("[data-chat-composer]")) choice.type(field.value);
}

function closeChoiceByKey(event: KeyboardEvent): void {
    if (!choice.isOpen.value) return;

    event.stopPropagation();
    choice.close();
}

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
        <PagePanelLayout :panel="panel" :is-panel-hidden="isFullScreen">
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
                <ChatNoticeBar :notice="choice.isOpen.value ? null : layout.notice" />
                <slot name="pins" />
                <div
                    class="relative isolate flex min-h-0 flex-1 flex-col"
                    @input="remindOfChoice"
                    @keydown.esc.capture="closeChoiceByKey"
                >
                    <div
                        class="@container relative mx-auto flex min-h-0 w-full max-w-190 flex-1 flex-col transition-[opacity,filter]"
                        :class="{ 'opacity-40 delay-200': isOpening, 'blur-sm': choice.isOpen.value }"
                        :aria-busy="isOpening"
                        data-chat-conversation
                    >
                        <slot />
                    </div>
                    <ChatChoiceDialog
                        :notice="layout.notice"
                        :open="choice.isOpen.value"
                        :leaves-focus="choice.isBroughtBack.value"
                        @close="choice.close"
                    />
                </div>
            </template>
            <template #panelActions><slot name="panelActions" /></template>
            <template #panel><slot name="panel" /></template>
        </PagePanelLayout>
        <ChatSwitcher v-model:open="isSwitcherOpen" :anchor="switcherAnchor" :current-key="layout.currentKey" />
    </div>
</template>
