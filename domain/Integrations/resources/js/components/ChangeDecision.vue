<script setup lang="ts">
import CodeBlock from "@components/reader/CodeBlock.vue";
import type { IntegrationChangeDecisionData } from "@generated/types/integrations";
import ChangeDecisionButtons from "./ChangeDecisionButtons.vue";

/**
 * Exactly what a prepared change sends, with the buttons that allow it once or refuse it, and what the service gave back once it was
 * sent.
 */

// ----------[ Setup ]----------

defineProps<{
    decision: IntegrationChangeDecisionData;
}>();
</script>

<template>
    <div class="flex flex-col gap-3" data-change-decision>
        <CodeBlock :block="decision.request" />
        <template v-if="decision.output">
            <span class="text-small text-text-3">{{ decision.outputLabel }}</span>
            <CodeBlock :block="decision.output" />
        </template>
        <ChangeDecisionButtons :decision="decision" />
    </div>
</template>
