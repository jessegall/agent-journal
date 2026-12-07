<script setup lang="ts">
import AgentRunSettings from "@components/agents/AgentRunSettings.vue";
import { Form } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import FormErrors from "@components/form/FormErrors.vue";
import { releaseStopHold } from "@generated/routes/agents";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import type { AgentRunFactList } from "@/generated/types/core";
import { dateTime, timeAgo } from "@shared/format";

/**
 * An agent's General tab: what it runs on, with its model and effort to change, and the facts about it.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ facts: AgentRunFactList }>();
</script>

<template>
    <SettingGroup label="Runs on">
        <SettingItem title="Driver">{{ facts.sessionDriverLabel ?? "Not started" }}</SettingItem>
        <AgentRunSettings :agent="facts" />
        <Form v-if="facts.stopHoldId" v-bind="releaseStopHold.form({ agent: facts.id, hold: facts.stopHoldId })"
            v-slot="{ processing, errors }">
            <Button type="submit" variant="bordered" :pending="processing">Release stop hold</Button>
            <FormErrors :errors="errors" />
        </Form>
    </SettingGroup>
    <SettingGroup label="Agent">
        <SettingItem title="Project">{{ facts.project }}</SettingItem>
        <SettingItem title="Profile"><code>{{ facts.profileKey }}</code></SettingItem>
        <template v-if="facts.startedBy">
            <SettingItem title="Started by">{{ facts.startedBy }}</SettingItem>
        </template>
        <template v-if="facts.createdAt">
            <SettingItem title="Created">{{ dateTime(facts.createdAt) }}</SettingItem>
        </template>
        <template v-if="facts.lastWorkedAt">
            <SettingItem title="Last worked">{{ timeAgo(Date.parse(facts.lastWorkedAt)) }}</SettingItem>
        </template>
    </SettingGroup>
</template>
