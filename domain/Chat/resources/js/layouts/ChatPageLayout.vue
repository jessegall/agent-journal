<script setup lang="ts">
import ChatToolbar from "../components/layout/ChatToolbar.vue";
import NoticeBar from "@components/feedback/NoticeBar.vue";
import { router, useForm } from "@inertiajs/vue3";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import ChatTabs from "../components/layout/ChatTabs.vue";
import type { ChatLayoutData } from "@generated/types/chat";

/**
 * The chat page's frame as the design draws it: a 38 px bar with a strip of the viewer's chats, each with its agent's
 * mark, state and unread count, and the way to every chat; the conversation in the reading width, with the chat's child
 * pages in the panel beside it. The page fills both.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: ChatLayoutData;
}>();

// ----------[ Methods ]----------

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
        <div
            role="region"
            :aria-label="layout.tabsLabel"
            class="flex h-[38px] flex-none items-center gap-1 border-b border-border pr-3 text-body"
            data-chat-bar
        >
            <div class="flex h-full w-full min-w-0 items-stretch" data-chat-tabs>
                <ChatTabs :layout="layout" @close-tab="closeTab" @move-tab="moveTab" />
            </div>
        </div>
        <template v-if="layout.offlineNotice">
            <NoticeBar :text="layout.offlineNotice" />
        </template>
        <PagePanelLayout :panel="layout.panel">
            <div class="flex min-h-0 min-w-0 flex-1 flex-col" data-chat-side>
                <ChatToolbar
                    :toolbar="layout.toolbar"
                    :open-key="layout.panel.openKey ?? null"
                    :close-href="layout.panel.closeHref"
                />
                <div class="@container relative mx-auto flex min-h-0 w-full max-w-190 flex-1 flex-col">
                    <slot />
                </div>
            </div>
            <template #panel><slot name="panel" /></template>
        </PagePanelLayout>
    </div>
</template>
