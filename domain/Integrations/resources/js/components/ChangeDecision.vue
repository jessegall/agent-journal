<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import CodeBlock from "@components/reader/CodeBlock.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { IntegrationChangeDecisionData } from "@generated/types/integrations";

/**
 * Exactly what a prepared change sends, with the buttons that allow it once or refuse it, and what the service gave back once it was
 * sent.
 */

// ----------[ Setup ]----------

defineProps<{
    decision: IntegrationChangeDecisionData;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <div class="flex flex-col gap-3" data-change-decision>
        <CodeBlock :block="decision.request" />
        <template v-if="decision.output">
            <span class="text-small text-text-3">{{ decision.outputLabel }}</span>
            <CodeBlock :block="decision.output" />
        </template>
        <template v-if="decision.allow && decision.refuse">
            <div class="flex justify-end gap-2">
                <SecondaryButton size="small" data-change-refuse @click="choose(decision.refuse)">
                    {{ decision.refuse.label }}
                </SecondaryButton>
                <PrimaryButton size="small" data-change-allow @click="choose(decision.allow)">
                    {{ decision.allow.label }}
                </PrimaryButton>
            </div>
        </template>
    </div>
</template>
