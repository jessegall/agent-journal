<script setup lang="ts">
import AgentRecordTab from "./AgentRecordTab.vue";
import AgentRunSettings from "@components/agents/AgentRunSettings.vue";
import ConfirmAction from "@components/dialog/ConfirmAction.vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import Button from "@components/button/Button.vue";
import DeleteAgentController from "@/actions/App/Http/Controllers/Agents/DeleteAgentController";
import StopAgentController from "@/actions/App/Http/Controllers/Agents/StopAgentController";
import { sendPageAction } from "@shared/pageActions";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingRow from "@components/display/SettingRow.vue";
import ListPageRow from "@components/list/ListPageRow.vue";
import Reader from "@components/reader/Reader.vue";
import Tabs from "@components/tabs/Tabs.vue";
import type { AgentReader } from "@shared/CoreTypes";
import { dateTime, timeAgo } from "@shared/format";
import { router } from "@inertiajs/vue3";
import { agent as agentRoute, agentTab } from "@/routes/agents";
import { computed, ref, watch } from "vue";

/**
 * One agent beside the Agents list, in tabs: General with what it runs on and its facts, its session history and the
 * subagents it started. The reader opens on General again whenever another agent is chosen.
 */
const props = defineProps<{ agent: AgentReader; tab: string }>();
const chosen = ref(props.tab);
const deleting = ref(false);
const stopping = ref(false);

function stopAgent(): void {
    stopping.value = true;
    const route = StopAgentController(props.agent.id);

    sendPageAction(route, {}, { only: ["layout", "shown"], onFinish: () => (stopping.value = false) });
}

function deleteAgent(): void {
    deleting.value = true;
    const route = DeleteAgentController(props.agent.id);

    sendPageAction(route, {}, { only: ["layout", "shown"], onFinish: () => (deleting.value = false) });
}
const tabs = computed(() => [
    { key: "general", label: "General" },
    ...props.agent.lists.map((list) => ({ key: list.key, label: list.label, count: list.count })),
    { key: "sessions", label: "Session history", count: props.agent.sessions.length },
    { key: "subagents", label: "Subagents", count: props.agent.subagents.length },
]);

watch(
    () => props.tab,
    (tab) => (chosen.value = tab),
);

/** Each tab has its own address: choosing one shows it in the address bar. */
watch(chosen, (tab) => {
    const url = tab === "general" ? agentRoute.url(props.agent.id) : agentTab.url({ agent: props.agent.id, tab });

    router.replace({ url, preserveState: true, preserveScroll: true });
});

function periodOf(startedAt: string | null, endedAt: string | null): string {
    const started = startedAt === null ? "" : dateTime(startedAt);

    return endedAt === null ? `${started} · running` : `${started} – ${dateTime(endedAt)}`;
}
</script>

<template>
    <Reader compact :title="agent.name" data-agent-reader>
        <template #actions>
            <HeaderActions :actions="agent.actions" />
            <template v-if="agent.sessionId !== null">
                <Button size="small" variant="bordered" :disabled="stopping" data-stop-agent @click="stopAgent">Stop</Button>
            </template>
            <span data-delete-agent>
                <ConfirmAction
                    label="Delete agent"
                    :question="`Delete ${agent.name}? It stops and leaves the list; its history stays.`"
                    confirm-label="Delete"
                    :pending="deleting"
                    @confirm="deleteAgent"
                />
            </span>
        </template>
        <Tabs v-model="chosen" :tabs="tabs" label="Agent">
            <template #general>
                <SettingGroup label="Runs on">
                    <SettingRow title="Driver">{{ agent.sessionDriverLabel ?? "Not started" }}</SettingRow>
                    <AgentRunSettings :agent="agent" />
                </SettingGroup>
                <SettingGroup label="Agent">
                    <SettingRow title="Project">{{ agent.project }}</SettingRow>
                    <SettingRow title="Profile"><code>{{ agent.profileKey }}</code></SettingRow>
                    <template v-if="agent.startedBy">
                        <SettingRow title="Started by">{{ agent.startedBy }}</SettingRow>
                    </template>
                    <template v-if="agent.createdAt">
                        <SettingRow title="Created">{{ dateTime(agent.createdAt) }}</SettingRow>
                    </template>
                    <template v-if="agent.lastWorkedAt">
                        <SettingRow title="Last worked">{{ timeAgo(Date.parse(agent.lastWorkedAt)) }}</SettingRow>
                    </template>
                </SettingGroup>
            </template>
            <template #sessions>
                <template v-if="agent.sessions.length === 0">
                    <p class="px-1 py-3 text-small text-text-3">No sessions yet.</p>
                </template>
                <ul class="flex flex-col" data-agent-sessions>
                    <template v-for="session in agent.sessions" :key="session.id">
                        <li class="flex flex-col gap-0.5 border-b border-line px-1 py-2 text-small">
                            <span class="text-text">{{ session.driverLabel }} · {{ session.model }} · {{ session.effort }}</span>
                            <span class="text-text-3 tabular-nums">{{ periodOf(session.startedAt, session.endedAt) }}</span>
                            <span class="font-mono text-badge text-text-3">{{ session.id }}</span>
                            <template v-if="session.failure">
                                <span class="text-danger">{{ session.failure }}</span>
                            </template>
                        </li>
                    </template>
                </ul>
            </template>
            <template v-for="list in agent.lists" :key="list.key" #[list.key]>
                <AgentRecordTab :agent-id="agent.id" :list="list" />
            </template>
            <template #subagents>
                <template v-if="agent.subagents.length === 0">
                    <p class="px-1 py-3 text-small text-text-3">It has started no subagents.</p>
                </template>
                <template v-for="subagent in agent.subagents" :key="subagent.key">
                    <ListPageRow :item="subagent" :selected="false" />
                </template>
            </template>
        </Tabs>
    </Reader>
</template>
