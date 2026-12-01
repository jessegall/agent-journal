<script setup lang="ts">
import Avatar from "@library/Avatar";
import Icon from "@library/Icon";
import { computed, ref, watch } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import type { RunningCommandData } from "@library/runningCommands";
import AgentMenu from "./AgentMenu.vue";
import AgentSessionActions from "./AgentSessionActions.vue";
import RunningCommand from "./RunningCommand.vue";

/**
 * The row above a chat's composer that names its agent: on the left what it does now, on the right its mark, name,
 * and the model and effort it runs, which open the agent's own menu. The one action a state needs, such as a failed
 * start's, sits beside it. Above an empty chat's composer only the agent's menu shows.
 */
const props = defineProps<{
    agent: AgentOptionData;
    inboxId: string;
    seed: RunningCommandData | null;
    isMenuOnly?: boolean;
}>();

const emit = defineEmits<{ switchDriver: []; sessionEnded: [] }>();

// A model or effort chosen in the menu shows at once, before the next turn applies it, until the session runs at it.
const chosen = ref<{ model: string | null; effort: string | null }>({ model: null, effort: null });
const shown = computed<AgentOptionData>(() => ({
    ...props.agent,
    sessionModel: chosen.value.model ?? props.agent.sessionModel,
    sessionEffort: chosen.value.effort ?? props.agent.sessionEffort,
}));

watch(
    () => [props.agent.sessionId, props.agent.sessionModel, props.agent.sessionEffort],
    ([, model, effort], [sessionBefore]) => {
        const isNewSession = props.agent.sessionId !== sessionBefore;
        chosen.value = {
            model: isNewSession || model === chosen.value.model ? null : chosen.value.model,
            effort: isNewSession || effort === chosen.value.effort ? null : chosen.value.effort,
        };
    },
);

function choose(setting: "model" | "effort", value: string): void {
    chosen.value = { ...chosen.value, [setting]: value };
}

// The model and effort in quiet text; an agent with no session names none.
const settings = computed(() =>
    [shown.value.sessionModel, shown.value.sessionEffort].filter((part) => part !== null && part !== "").join(" · "),
);
</script>

<template>
    <div class="flex min-h-7 flex-wrap items-center gap-x-2 gap-y-1" data-agent-row>
        <div class="min-w-0 flex-1">
            <template v-if="!isMenuOnly">
                <RunningCommand :agent="agent" :inbox-id="inboxId" :seed="seed" />
            </template>
        </div>
        <template v-if="!isMenuOnly">
            <AgentSessionActions :key="`${agent.id}-${agent.sessionGeneration}`" :agent="agent" />
        </template>
        <AgentMenu
            :agent="shown"
            @switch-driver="emit('switchDriver')"
            @ended="emit('sessionEnded')"
            @chose="choose"
        >
            <template #trigger>
                <span class="flex min-w-0 items-center gap-[7px]" :data-agent-chip="agent.id">
                    <Avatar :participant="{ kind: 'agent', driver: agent.avatarDriver ?? '' }" />
                    <span class="min-w-0 truncate text-small font-medium text-text">{{ agent.name }}</span>
                    <template v-if="settings !== ''">
                        <span class="text-meta whitespace-nowrap text-text-4 @max-[560px]:hidden" data-agent-settings>{{
                            settings
                        }}</span>
                    </template>
                    <Icon name="caret" :size="13" class="shrink-0 rotate-180 text-text-3" />
                </span>
            </template>
        </AgentMenu>
        <div class="min-w-0 basis-full text-meta [overflow-wrap:anywhere]">
            <p
                v-if="agent.waitingProjectLine || agent.failedProjectReason"
                class="m-0 text-text-3"
                data-agent-project-change
            >
                {{ agent.waitingProjectLine || agent.failedProjectReason }}
            </p>
        </div>
    </div>
</template>
