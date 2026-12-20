<script setup lang="ts">
import { computed } from "vue";
import ChipButton from "@components/button/ChipButton.vue";
import TextLink from "@components/text/TextLink.vue";
import { translate } from "@shared/translate";
import AccountAgentChip from "./AccountAgentChip.vue";
import AccountFact from "./AccountFact.vue";
import type { AccountCardData } from "@generated/types/agents";

/**
 * The agents on an account: how many there are and work now, and the first three at work by name.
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
    <div data-account-agents>
        <AccountFact :label="translate('agents.frontend.account_card.agents')">
            <TextLink variant="quiet" :href="account.agents.href">{{ account.agents.label }}</TextLink>
        </AccountFact>
        <template v-if="shown.length > 0">
            <div class="flex flex-wrap gap-1 pt-1 pb-1.5">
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
    </div>
</template>
