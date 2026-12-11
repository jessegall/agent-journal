<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Textarea from "@components/form/Textarea.vue";
import ChatActivityList from "../../components/list/ChatActivityList.vue";
import ChatPageLayout from "../../layouts/ChatPageLayout.vue";
import { read as readChat } from "@generated/routes/chats";
import { store as writeChatMessage } from "@generated/routes/chats/messages";
import type { ChatPanelData, ChatShowPage } from "@generated/types/chat";

/**
 * One chat: the tabs of the viewer's chats, its messages and marks in order with a box to write in it, and the tools or
 * subagents its agent used in a panel beside it.
 */
const props = defineProps<
    Required<Pick<ChatShowPage, "layout" | "entries">> & Partial<Pick<ChatShowPage, "activity" | "subagents">>
>();

const MARK_LOOK = "text-badge italic text-text-3";
const MESSAGE_LOOK = "whitespace-pre-wrap rounded-md bg-raised px-3 py-2 text-body text-text";

const form = useForm({ body: "" });
const openPanel = ref<ChatPanelData | null>(null);

function writeMessage(): void {
    form.submit(writeChatMessage(props.layout.currentKey), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function readPanel(): void {
    if (openPanel.value === null) return;

    router.reload({ only: [openPanel.value.prop], preserveErrors: true });
}

function linesOf(panel: ChatPanelData): ChatShowPage["activity"] | undefined {
    return panel.prop === "subagents" ? props.subagents : props.activity;
}

// Showing the chat reads its messages, so its tab's unread count clears as new ones arrive.
function markRead(): void {
    router.visit(readChat(props.layout.currentKey), { preserveScroll: true, preserveState: true, only: ["layout"] });
}

// The panel shows what the agent did, so it reads again each time the conversation changes while it is open.
watch(openPanel, readPanel);
watch(() => props.entries, readPanel);
watch(() => props.entries, markRead, { immediate: true });
</script>

<template>
    <ChatPageLayout v-model:panel="openPanel" :layout="layout">
        <template v-if="entries.length > 0">
            <ol class="flex-1 space-y-2 overflow-y-auto p-4" data-chat-entries>
                <template v-for="entry in entries" :key="entry.id">
                    <li :class="entry.type === 'mark' ? MARK_LOOK : MESSAGE_LOOK">{{ entry.text }}</li>
                </template>
            </ol>
        </template>
        <template v-else>
            <div class="flex-1">
                <EmptyState density="spacious" :title="layout.emptyText" />
            </div>
        </template>
        <form class="flex items-end gap-2 border-t border-border p-3" @submit.prevent="writeMessage">
            <Textarea
                v-model="form.body"
                name="body"
                :rows="2"
                bare
                size="body"
                class="flex-1"
                :placeholder="layout.composerPlaceholder"
                @keydown.enter.exact.prevent="writeMessage"
            />
            <Button type="submit" variant="primary" :pending="form.processing">{{ layout.sendLabel }}</Button>
        </form>
        <template #panel="{ panel }">
            <ChatActivityList :lines="linesOf(panel)" :empty-text="panel.emptyText" />
        </template>
    </ChatPageLayout>
</template>
