<script setup lang="ts">
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import Tabs from "@library/Tabs";
import { Link } from "@inertiajs/vue3";
import { load, chatSubagentChat, tasksAgentTasks, webAgentToolCalls } from "@library/loaders";
import type { AgentToolCallsData } from "@library/CoreTypes";
import type { ChatRowsPageData, SubagentData } from "@generated/types/chat";
import type { TaskListView } from "@generated/types/tasks";
import { task as taskRoute } from "@generated/routes/tasks";
import { router } from "@inertiajs/vue3";
import { startPair } from "@generated/routes/chat";
import { ref, watch } from "vue";
import ToolCallLine from "../toolLog/ToolCallLine.vue";
import SubagentChat from "./SubagentChat.vue";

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
const conversation = ref<ChatRowsPageData | null>(null);
const activity = ref<AgentToolCallsData | null>(null);
const tasks = ref<TaskListView | null>(null);

watch(
    () => props.child.id,
    (agentId) => {
        conversation.value = null;
        activity.value = null;
        tasks.value = null;
        load(chatSubagentChat, { agentId }).then((answer) => {
            if (answer.status === "ok") conversation.value = answer.value;
        });
    },
    { immediate: true },
);

watch(tab, (chosen) => {
    if (chosen === "activity" && activity.value === null) readActivity();
    if (chosen === "tasks" && tasks.value === null) readTasks();
});

function readActivity(): void {
    load(webAgentToolCalls, { agentId: props.child.id }).then((answer) => {
        if (answer.status === "ok") activity.value = answer.value;
    });
}

function readTasks(): void {
    load(tasksAgentTasks, { agentId: props.child.id }).then((answer) => {
        if (answer.status === "ok") tasks.value = answer.value;
    });
}

function openChat(): void {
    router.post(startPair().url, { agentId: props.child.id });
}
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col" :data-agent-detail="child.id">
        <div class="flex flex-none items-center gap-2 border-b border-line px-3 py-2">
            <Button variant="word" size="sm" @click="emit('back')">Back</Button>
            <b class="min-w-0 flex-1 truncate">{{ child.name }}</b>
            <span class="text-badge text-text-3">{{ child.status.label }}</span>
            <Button variant="bordered" size="sm" data-open-child-chat @click="openChat">Open</Button>
        </div>
        <!-- Only the open tab scrolls: the tab bar and the header above it stay put. -->
        <Tabs
            v-model="tab"
            :tabs="TABS"
            label="Subagent"
            variant="inline"
            class="min-h-0 flex-1 [&>[role=tablist]]:flex-none [&>[role=tabpanel]]:min-h-0 [&>[role=tabpanel]]:flex-1 [&>[role=tabpanel]]:overflow-y-auto"
        >
            <template #chat>
                <template v-if="conversation === null">
                    <div class="space-y-2 p-4" aria-busy="true">
                        <template v-for="line in 4" :key="line">
                            <div class="h-5 animate-pulse rounded bg-hover motion-reduce:animate-none" />
                        </template>
                    </div>
                </template>
                <template v-else>
                    <SubagentChat :entries="conversation.entries" />
                </template>
            </template>
            <template #activity>
                <template v-if="activity === null">
                    <p class="p-3 text-small text-text-3" role="status">Reading the calls…</p>
                </template>
                <template v-else-if="activity.calls.length === 0">
                    <div class="p-6">
                        <EmptyState title="No calls yet" text="The child has made no tool call yet." />
                    </div>
                </template>
                <template v-else>
                    <template v-for="call in activity.calls" :key="call.id">
                        <ToolCallLine :agent-id="child.id" :call="call" />
                    </template>
                </template>
            </template>
            <template #tasks>
                <template v-if="tasks === null">
                    <p class="p-3 text-small text-text-3" role="status">Reading the tasks…</p>
                </template>
                <template v-else-if="tasks.rows.length === 0">
                    <div class="p-6"><EmptyState title="No tasks" text="The child holds no task." /></div>
                </template>
                <template v-else>
                    <ul class="divide-y divide-line" data-subagent-tasks>
                        <template v-for="row in tasks.rows" :key="row.id">
                            <li>
                                <Link
                                    :href="taskRoute.url(row.number)"
                                    class="flex items-baseline gap-3 px-3 py-2 text-small hover:bg-hover"
                                >
                                    <span class="flex-none text-text-3 tabular-nums">#{{ row.number }}</span>
                                    <span class="min-w-0 flex-1 truncate">{{ row.title }}</span>
                                    <span class="flex-none text-badge text-text-3 capitalize">{{ row.status }}</span>
                                </Link>
                            </li>
                        </template>
                    </ul>
                </template>
            </template>
        </Tabs>
    </div>
</template>
