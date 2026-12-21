<script setup lang="ts">
import { ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import { translate } from "@shared/translate";
import type { AgentStartFailureData } from "@generated/types/agents";

/**
 * What can be done about an agent that could not start, under why it could not when nothing else shows that. What a
 * build printed opens on request.
 */

// ----------[ Setup ]----------

defineProps<{
    failure: AgentStartFailureData;
    withReason: boolean;
}>();

// ----------[ State ]----------

const isOutputShown = ref(false);
</script>

<template>
    <div class="mt-3 max-w-140 text-body leading-[1.55]" data-start-failure>
        <p v-if="withReason" role="alert" class="text-pretty [overflow-wrap:anywhere]">
            {{ failure.reason }} {{ translate("agents.frontend.starts.kept") }}
        </p>
        <div v-if="isOutputShown" class="mt-2.5 flex max-h-37.5 overflow-hidden rounded-field">
            <TerminalScreen :content="failure.output" class="flex-1 px-3 py-2" tabindex="0">
                <p class="[overflow-wrap:anywhere] whitespace-pre-wrap">{{ failure.output }}</p>
            </TerminalScreen>
        </div>
        <div class="mt-2.5 flex flex-wrap gap-1.5">
            <PageActionButton v-for="action in failure.actions" :key="action.label" :action="action" />
            <GhostButton
                v-if="failure.output"
                size="small"
                :aria-expanded="isOutputShown"
                @click="isOutputShown = !isOutputShown"
            >
                {{ translate(`agents.frontend.starts.${isOutputShown ? "hide" : "show"}_output`) }}
            </GhostButton>
        </div>
    </div>
</template>
