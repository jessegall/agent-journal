<script setup lang="ts">
import type { IntegrationProposalCardData } from "@generated/types/integrations";
import ProposalDecision from "../components/ProposalDecision.vue";

/**
 * What stands under the title of a proposed integration on its card.
 */

// ----------[ Setup ]----------

defineProps<{
    card: IntegrationProposalCardData;
}>();
</script>

<template>
    <div class="px-3 pt-0.5 pb-3" data-proposal-card-body>
        <ProposalDecision :decision="card.decision" />
    </div>
</template>
