<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { IntegrationChangeDecisionData } from "@generated/types/integrations";

/**
 * The buttons that refuse a prepared change or allow it once, for the one who may decide it while it waits.
 */

// ----------[ Setup ]----------

defineProps<{
    decision: IntegrationChangeDecisionData;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <template v-if="decision.allow && decision.refuse">
        <div class="flex justify-end gap-2">
            <SecondaryButton class="@max-[480px]:h-10" size="small" data-change-refuse @click="choose(decision.refuse)">
                {{ decision.refuse.label }}
            </SecondaryButton>
            <PrimaryButton class="@max-[480px]:h-10" size="small" data-change-allow @click="choose(decision.allow)">
                {{ decision.allow.label }}
            </PrimaryButton>
        </div>
    </template>
</template>
