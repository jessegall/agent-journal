<script setup lang="ts">
import Button from "@components/button/Button.vue";
import { computed } from "vue";
import type { AgentOptionData, StatusActionData } from "@generated/types/chat";
import { newProviderSession, retryProviderSession } from "@shared/sessionStarts";
import { sendPageAction } from "@shared/pageActions";

const props = defineProps<{ agent: AgentOptionData }>();

// The owner's two ways on for a session its provider refused, by the status action that offers each.
const recoveryRoutes = {
    "retry-provider-session": retryProviderSession,
    "new-provider-session": newProviderSession,
};

type RecoveryType = keyof typeof recoveryRoutes;

const choices = computed(() =>
    props.agent.status.actions.filter(
        (action): action is StatusActionData & { type: RecoveryType } => action.type in recoveryRoutes,
    ),
);

function choose(type: RecoveryType): void {
    sendPageAction(recoveryRoutes[type](props.agent.id), {}, { only: ["conversation"] });
}
</script>

<template>
    <template v-if="choices.length > 0">
        <div class="flex flex-col items-start gap-2" role="group" :aria-label="agent.status.label" data-provider-recovery>
            <p class="text-small text-danger">{{ agent.status.reason }}</p>
            <div class="flex gap-2">
                <template v-for="choice in choices" :key="choice.type">
                    <Button variant="bordered" :data-recovery-choice="choice.type" @click="choose(choice.type)">
                        {{ choice.label }}
                    </Button>
                </template>
            </div>
        </div>
    </template>
</template>
