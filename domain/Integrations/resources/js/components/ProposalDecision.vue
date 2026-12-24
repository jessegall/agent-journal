<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { IntegrationProposalDecisionData } from "@generated/types/integrations";

/**
 * What an agent proposes in short: the address, why, and what its actions need, with the buttons that review and deny it
 * for the one who decides.
 */

// ----------[ Setup ]----------

defineProps<{
    decision: IntegrationProposalDecisionData;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <div class="flex flex-col gap-2.5" data-proposal-decision>
        <div class="flex flex-col gap-0.5">
            <p class="m-0 text-body wrap-anywhere text-text">{{ decision.address }}</p>
            <p class="m-0 text-small wrap-anywhere text-text-3">{{ decision.reason }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="min-w-0 flex-1 text-small text-text-2">{{ decision.facts }}</span>
            <template v-if="decision.review && decision.refuse">
                <SecondaryButton
                    class="@max-[480px]:h-10"
                    size="small"
                    data-proposal-refuse
                    @click="choose(decision.refuse)"
                >
                    {{ decision.refuse.label }}
                </SecondaryButton>
                <PrimaryButton
                    class="@max-[480px]:h-10"
                    size="small"
                    data-proposal-review
                    @click="choose(decision.review)"
                >
                    {{ decision.review.label }}
                </PrimaryButton>
            </template>
        </div>
    </div>
</template>
