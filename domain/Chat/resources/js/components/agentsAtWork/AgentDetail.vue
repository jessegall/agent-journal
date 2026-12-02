<script setup lang="ts">
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import Tabs from "@library/Tabs";
import { elapsed } from "@library/format";
import { load, webSubagentActivity, webSubagentDetail } from "@library/loaders";
import type { SubagentActivityData, SubagentDetailData } from "@library/CoreTypes";
import { router } from "@inertiajs/vue3";
import { startPair } from "@generated/routes/chat";
import { computed, ref, watch } from "vue";
import ToolCallLine from "../toolLog/ToolCallLine.vue";
import AgentJobChat from "./AgentJobChat.vue";
import { BANNERS, STATUS_WORDS } from "./agentsAtWork";

/**
 * One delegated job opened in the Agents at work panel: a banner when it failed, was stopped or waits on its report,
 * then its Chat (the brief first), the Activity its child made during the job, and its Work. Open goes to the child's
 * own chat.
 */
const props = defineProps<{ rootId: string; jobId: string }>();
const emit = defineEmits<{ back: [] }>();

const TABS = [
    { key: "chat", label: "Chat" },
    { key: "activity", label: "Activity" },
    { key: "work", label: "Work" },
];

const tab = ref("chat");
const detail = ref<SubagentDetailData | null>(null);
const activity = ref<SubagentActivityData | null>(null);
const summary = computed(() => detail.value?.summary ?? null);
const banner = computed(() => {
    if (detail.value === null) return null;
    const status = detail.value.summary.status;
    const kind = BANNERS[status];

    if (kind === "owed") return "The child is idle with its report still owed.";

    return kind === "reason" ? (detail.value.reason ?? STATUS_WORDS[status]) : null;
});

watch(() => props.jobId, (jobId) => {
    detail.value = null;
    activity.value = null;
    load(webSubagentDetail, { rootId: props.rootId, jobId }).then((answer) => {
        if (answer.status === "ok") detail.value = answer.value;
    });
}, { immediate: true });

watch(tab, (chosen) => {
    if (chosen !== "activity" || activity.value !== null) return;

    load(webSubagentActivity, { rootId: props.rootId, jobId: props.jobId }).then((answer) => {
        if (answer.status === "ok") activity.value = answer.value;
    });
});

function openChat(): void {
    if (summary.value !== null) router.post(startPair().url, { agentId: summary.value.childId });
}
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col" :data-agent-detail="jobId">
        <div class="flex items-center gap-2 border-b border-line px-3 py-2">
            <Button variant="word" size="sm" @click="emit('back')">Back</Button>
            <template v-if="summary">
                <b class="min-w-0 flex-1 truncate">{{ summary.childName }}</b>
                <span class="text-badge text-text-3">{{ STATUS_WORDS[summary.status] }}</span>
                <Button variant="bordered" size="sm" data-open-child-chat @click="openChat">Open</Button>
            </template>
        </div>
        <template v-if="detail === null || summary === null">
            <div class="space-y-2 p-4" aria-busy="true">
                <template v-for="line in 4" :key="line">
                    <div class="h-5 animate-pulse rounded bg-hover motion-reduce:animate-none" />
                </template>
            </div>
        </template>
        <template v-else>
            <template v-if="banner">
                <p role="status" class="border-b border-line bg-raised px-3 py-2 text-small text-warn" data-agent-banner>{{ banner }}</p>
            </template>
            <p class="px-3 pt-2 text-badge text-text-3">
                Ran {{ elapsed(detail.runSeconds * 1000) }} of {{ elapsed(detail.wallSeconds * 1000) }}; billing is not observed.
            </p>
            <Tabs v-model="tab" :tabs="TABS" label="Job" variant="inline">
                <template #chat>
                    <AgentJobChat :messages="detail.messages" :child-id="summary.childId" :child-name="summary.childName" />
                </template>
                <template #activity>
                    <template v-if="activity === null">
                        <p class="p-3 text-small text-text-3" role="status">Reading the calls…</p>
                    </template>
                    <template v-else-if="activity.calls.length === 0">
                        <div class="p-6"><EmptyState title="No calls yet" text="The child made no tool call during this job." /></div>
                    </template>
                    <template v-else>
                        <template v-for="call in activity.calls" :key="call.id">
                            <ToolCallLine :agent-id="summary.childId" :call="call" />
                        </template>
                    </template>
                </template>
                <template #work>
                    <template v-if="detail.evidence.length === 0">
                        <div class="p-6">
                            <EmptyState title="Work is unavailable" text="This job left no task, checkout or merge to show." />
                        </div>
                    </template>
                    <template v-else>
                        <ul class="divide-y divide-line">
                            <template v-for="item in detail.evidence" :key="item.title">
                                <li class="flex items-baseline justify-between gap-4 px-3 py-2 text-small">
                                    <span class="min-w-0 flex-1 truncate">{{ item.title }}</span>
                                    <span class="flex-none text-badge text-text-3">{{ item.standing }}</span>
                                </li>
                            </template>
                        </ul>
                    </template>
                </template>
            </Tabs>
        </template>
    </div>
</template>
