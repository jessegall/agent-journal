<script setup lang="ts">
import type {
    AgentMenuHeadingData,
    ChatAgentChoicesData,
    ChatAgentData,
} from "@generated/types/chat";
import type { AgentSwitchesData } from "@generated/types/agents";
import { useAgentChoices } from "../../composables/useAgentChoices";
import AgentMenu from "../menu/AgentMenu.vue";
import ChatAgentMenuHead from "./ChatAgentMenuHead.vue";

/**
 * The account, model and effort of an open chat's agent, each saved at once for its next turn, with what the agent waits for
 * before it changes account.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    agent: ChatAgentData;
    headings: AgentMenuHeadingData[];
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
            <ChatAgentMenuHead :agent="agent" :headings="headings" :switches="switches" />
            <template v-if="choices.wait">
                <p class="m-0 border-b border-line px-3 py-2.5 text-small text-text-3" data-account-wait>
                    {{ choices.wait }}
                </p>
            </template>
        </template>
    </AgentMenu>
</template>
