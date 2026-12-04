<script setup lang="ts">
import AgentRunSettings from "@components/agents/AgentRunSettings.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingRow from "@components/display/SettingRow.vue";
import ListPageRow from "@components/list/ListPageRow.vue";
import Reader from "@components/reader/Reader.vue";
import Tabs from "@components/tabs/Tabs.vue";
import type { AgentReader } from "@shared/CoreTypes";
import { dateTime, timeAgo } from "@shared/format";
import { computed, ref, watch } from "vue";

/**
 * One agent beside the Agents list, in tabs: General with what it runs on and its facts, its session history and the
 * subagents it started. The reader opens on General again whenever another agent is chosen.
 */
const props = defineProps<{ agent: AgentReader }>();
const chosen = ref("general");
const tabs = computed(() => [
    { key: "general", label: "General" },
    { key: "sessions", label: "Session history", count: props.agent.sessions.length },
    { key: "subagents", label: "Subagents", count: props.agent.subagents.length },
]);

watch(
    () => props.agent.id,
    () => (chosen.value = "general"),
);

function periodOf(startedAt: string | null, endedAt: string | null): string {
    const started = startedAt === null ? "" : dateTime(startedAt);

    return endedAt === null ? `${started} · running` : `${started} – ${dateTime(endedAt)}`;
}
</script>

<template>
    <Reader compact :title="agent.name" data-agent-reader>
        <Tabs v-model="chosen" :tabs="tabs" label="Agent">
            <template #general>
                <SettingGroup label="Runs on">
                    <SettingRow title="Driver">{{ agent.sessionDriverLabel ?? "Not started" }}</SettingRow>
                </SettingGroup>
                <AgentRunSettings :agent="agent" />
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
