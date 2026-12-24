<script setup lang="ts">
import { clockTime } from "@shared/format";
import type { CallOutcome, IntegrationCallLineData } from "@generated/types/integrations";
import OverviewLine from "./OverviewLine.vue";

/**
 * A call an agent made of an integration: the action, the agent with its chat, what came of it and the time.
 */

// ----------[ Setup ]----------

defineProps<{
    call: IntegrationCallLineData;
}>();

const TONES: Record<CallOutcome, string> = {
    done: "text-text-3",
    refused: "text-danger-text",
    denied: "text-text",
    no_answer: "text-text",
};
</script>

<template>
    <OverviewLine :name="call.action" data-integration-call>
        <p class="m-0 truncate text-small text-text-3">{{ call.caller }}</p>
        <template #end>
            <span class="flex-none text-small" :class="TONES[call.outcome]" data-call-outcome>
                {{ call.outcomeLabel }}
            </span>
            <time class="w-10 flex-none text-right text-small text-text-3 tabular-nums" :datetime="call.at">
                {{ clockTime(call.at) }}
            </time>
        </template>
    </OverviewLine>
</template>
