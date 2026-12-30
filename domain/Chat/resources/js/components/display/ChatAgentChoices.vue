<script setup lang="ts">
import type {
    AgentMenuHeadingData,
    ChatAgentChoicesData,
    ChatAgentData,
    ChatAgentUsageData,
} from "@generated/types/chat";
import type { AgentSwitchesData } from "@generated/types/agents";
import { useAgentChoices } from "../../composables/useAgentChoices";
import AgentMenu from "../menu/AgentMenu.vue";
import ChatAgentMenuHead from "./ChatAgentMenuHead.vue";

/**
 * The account, model and effort of an open chat's agent, each saved at once for its next turn.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    agent: ChatAgentData;
    headings: AgentMenuHeadingData[];
    usage: ChatAgentUsageData | null;
    switches: AgentSwitchesData | null;
    choices: ChatAgentChoicesData;
}>();

// ----------[ Composables ]----------

const { values, chooseModel, chooseEffort } = useAgentChoices(() => props.choices);
</script>

<template>
    <AgentMenu
        :accounts="choices.accounts"
        :chosen="values"
        :name="agent.name"
        side="above"
        align="right"
        @choose-model="chooseModel"
        @choose-effort="chooseEffort"
    >
        <template #head>
            <ChatAgentMenuHead :agent="agent" :headings="headings" :usage="usage" :switches="switches" />
        </template>
    </AgentMenu>
</template>
