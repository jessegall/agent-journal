<script setup lang="ts">
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import IconButton from "@components/button/IconButton.vue";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { load, chatSubagentChat, webAgentToolCall, webAgentToolCalls } from "@shared/loaders";
import type { AgentToolCallDetailData, AgentToolCallsData } from "@shared/CoreTypes";
import type { ChatItemsPageData, SubagentData } from "@generated/types/chat";
import { router } from "@inertiajs/vue3";
import { startPair } from "@generated/routes/chat";
import { ref, watch } from "vue";
import ToolCallLine from "../toolLog/ToolCallLine.vue";
import { ToolCallUnreadable } from "../toolLog/ToolCallUnreadable";
import SubagentChat from "./SubagentChat.vue";
import AgentTaskList from "@domain/tasks/exports/AgentTaskList";

/**
 * One subagent opened in the Subagents panel: its Chat with its parent (the brief first), the Activity of its tool
 * calls and the Tasks it holds. The header and the tabs stay put while the open tab scrolls. Open goes to the child's
 * own chat.
 */
const props = defineProps<{ child: SubagentData }>();
const emit = defineEmits<{ back: [] }>();

const TABS = [
    { key: "chat", label: "Chat" },
    { key: "activity", label: "Activity" },
    { key: "tasks", label: "Tasks" },
];

const tab = ref("chat");
const conversation = ref<ChatItemsPageData | null>(null);
const activity = ref<AgentToolCallsData | null>(null);

watch(
    () => props.child.id,
    (agentId) => {
        conversation.value = null;
        activity.value = null;
        load(chatSubagentChat, { agentId }).then((reply) => {
            if (reply.status === "ok") conversation.value = reply.value;
        });
    },
    { immediate: true },
);

watch(tab, (chosen) => {
    if (chosen === "activity" && activity.value === null) readActivity();
});

function readActivity(): void {
    load(webAgentToolCalls, { agentId: props.child.id }).then((reply) => {
        if (reply.status === "ok") activity.value = reply.value;
    });
}

/**
 * Reads one opened call of the child's activity.
 */
async function readCall(callId: string): Promise<AgentToolCallDetailData> {
    const reply = await load(webAgentToolCall, { agentId: props.child.id, callId });

    if (reply.status !== "ok") throw new ToolCallUnreadable(callId);

    return reply.value;
}

function openChat(): void {
    router.post(startPair().url, { agentId: props.child.id });
}
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col" :data-agent-detail="child.id">
        <div class="flex flex-none items-center gap-2 border-b border-line px-3 py-2">
            <IconButton icon="back" size="sm" label="Back to the subagents" @click="emit('back')" />
            <b class="min-w-0 flex-1 truncate">{{ child.name }}</b>
            <span class="text-badge text-text-3">{{ child.status.label }}</span>
            <Button variant="bordered" size="sm" data-open-child-chat @click="openChat">Open</Button>
        </div>
        <!-- Only the open tab scrolls: the tab bar and the header above it stay put. -->
        <Tabs
            v-model="tab"
            :tabs="TABS"
            label="Subagent"
            variant="filters"
            fill
        >
            <template #chat>
                <template v-if="conversation === null">
                    <SkeletonLines :count="4" />
                </template>
                <template v-else>
                    <SubagentChat :entries="conversation.entries" />
                </template>
            </template>
            <template #activity>
                <template v-if="activity === null">
                    <p class="p-3 text-small text-text-3" role="status">Loading activity…</p>
                </template>
                <template v-else-if="activity.items.length === 0">
                    <div class="p-6">
                        <EmptyState title="No calls yet" text="This subagent hasn’t used any tools yet." />
                    </div>
                </template>
                <template v-else>
                    <template v-for="call in activity.items" :key="call.id">
                        <ToolCallLine :call="call" :read-call="readCall" />
                    </template>
                </template>
            </template>
            <template #tasks>
                <AgentTaskList :agent-id="child.id" />
            </template>
        </Tabs>
    </div>
</template>
