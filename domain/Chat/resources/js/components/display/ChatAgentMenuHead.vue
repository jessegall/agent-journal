<script setup lang="ts">
import DriverMark from "@components/icon/DriverMark.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import NameBlock from "@components/text/NameBlock.vue";
import { translate } from "@shared/translate";
import type { AgentSwitchesData } from "@generated/types/agents";
import type { AgentMenuHeadingData, ChatAgentData } from "@generated/types/chat";
import { computed } from "vue";
import { useAgentUsage } from "../../composables/agentUsage";
import AgentSwitches from "../menu/AgentSwitches.vue";
import ChatAgentHeading from "./ChatAgentHeading.vue";
import ChatAgentUsage from "./ChatAgentUsage.vue";

/**
 * The head of a chat's agent menu: the agent with its own menu, what other domains say of it, what it may do, how full
 * it is, and what they let you set.
 */

// ----------[ Setup ]----------

defineProps<{
    agent: ChatAgentData;
    headings: AgentMenuHeadingData[];
    switches: AgentSwitchesData | null;
}>();

// ----------[ Composables ]----------

const givenUsage = useAgentUsage();

// ----------[ Computed ]----------

const usage = computed(givenUsage);
</script>

<template>
    <div class="flex items-center gap-2 border-b border-line px-3 py-2.5">
        <DriverMark :mark="agent.mark" :size="16" />
        <NameBlock>
            <template #title>
                <b class="text-body font-medium">{{ agent.name }}</b>
            </template>
            <template #subline>{{ agent.line }}</template>
        </NameBlock>
        <template v-if="agent.contextMenu">
            <ItemMenuButton :mark="agent.contextMenu.mark" :subject="agent.name" />
        </template>
    </div>
    <template v-for="heading in headings" :key="heading.label">
        <ChatAgentHeading :heading="heading" />
    </template>
    <template v-if="switches">
        <AgentSwitches :switches="switches" :label="translate('chat.frontend.agent_menu.permissions')" />
    </template>
    <template v-if="usage">
        <ChatAgentUsage :context="usage.context" :account-limits="usage.accountLimits" />
    </template>
    <template v-if="agent.settings.length > 0">
        <div class="flex flex-col border-b border-line px-1 py-1" data-agent-settings>
            <template v-for="setting in agent.settings" :key="setting.title">
                <ReaderSettingSelect :setting="setting" />
            </template>
        </div>
    </template>
</template>
