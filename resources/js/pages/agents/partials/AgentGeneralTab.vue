<script setup lang="ts">
import AgentRunSettings from "@components/agents/AgentRunSettings.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingRow from "@components/display/SettingRow.vue";
import type { AgentRunFacts } from "@/generated/types/core";
import { dateTime, timeAgo } from "@shared/format";

/**
 * An agent's General tab: what it runs on, with its model and effort to change, and the facts about it.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ facts: AgentRunFacts }>();
</script>

<template>
    <SettingGroup label="Runs on">
        <SettingRow title="Driver">{{ facts.sessionDriverLabel ?? "Not started" }}</SettingRow>
        <AgentRunSettings :agent="facts" />
    </SettingGroup>
    <SettingGroup label="Agent">
        <SettingRow title="Project">{{ facts.project }}</SettingRow>
        <SettingRow title="Profile"><code>{{ facts.profileKey }}</code></SettingRow>
        <template v-if="facts.startedBy">
            <SettingRow title="Started by">{{ facts.startedBy }}</SettingRow>
        </template>
        <template v-if="facts.createdAt">
            <SettingRow title="Created">{{ dateTime(facts.createdAt) }}</SettingRow>
        </template>
        <template v-if="facts.lastWorkedAt">
            <SettingRow title="Last worked">{{ timeAgo(Date.parse(facts.lastWorkedAt)) }}</SettingRow>
        </template>
    </SettingGroup>
</template>
