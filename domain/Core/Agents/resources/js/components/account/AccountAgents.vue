<script setup lang="ts">
import { computed } from "vue";
import ChipButton from "@components/button/ChipButton.vue";
import { translate } from "@shared/translate";
import AccountAgentChip from "./AccountAgentChip.vue";
import type { AccountCardData } from "@generated/types/agents";

/**
 * The agents at work on an account: the first three by name, and how many more there are.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    account: AccountCardData;
}>();

const SHOWN_COUNT = 3;

// ----------[ Computed ]----------

const shown = computed(() => props.account.workingAgents.slice(0, SHOWN_COUNT));
const hiddenCount = computed(() => props.account.workingAgents.length - shown.value.length);
</script>

<template>
    <div class="flex flex-wrap gap-1 pt-1.5" data-account-agents>
        <template v-for="agent in shown" :key="agent.href">
            <AccountAgentChip :agent="agent" :mark="account.mark" />
        </template>
        <template v-if="hiddenCount > 0">
            <ChipButton size="md" shape="pill" :href="account.agents.href">
                {{ translate("agents.frontend.account_card.more_agents", { count: hiddenCount }) }}
            </ChipButton>
        </template>
    </div>
</template>
