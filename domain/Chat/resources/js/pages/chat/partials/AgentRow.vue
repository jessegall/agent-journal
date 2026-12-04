<script setup lang="ts">
import Avatar from "./Avatar.vue";
import Icon from "@components/icon/Icon.vue";
import { computed, ref, watch } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import type { RunningCommandData } from "@shared/runningCommands";
import { useChatSplit } from "../../../composables/useChatSplit";
import AgentMenu from "./AgentMenu.vue";
import AgentsAtWorkButton from "./AgentsAtWorkButton.vue";
import RunningCommand from "./RunningCommand.vue";

/**
 * The row above a chat's composer that names its agent: on the left what it does now, on the right its mark, name,
 * and the model and effort it runs, which open the agent's own menu, with its Subagents button just left of them while
 * it has any. Above an empty chat's composer only the agent's menu shows.
 */
const props = defineProps<{
    agent: AgentOptionData;
    inboxId: string;
    seed: RunningCommandData | null;
    isMenuOnly?: boolean;
    removal?: { inboxId: string; agentIds: string[] } | null;
}>();

const emit = defineEmits<{ switchDriver: []; sessionEnded: [] }>();

// The panel of the subagents the agent dispatched: panels/AgentsAtWork.vue of this domain, beside the chat.
const SUBAGENTS = "chat.agents-at-work";
const split = useChatSplit();

function openSubagents(): void {
    split.open({ recordType: SUBAGENTS, recordKey: props.agent.id, label: "Subagents" });
}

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
            <AgentsAtWorkButton :agent-id="agent.id" @open="openSubagents" />
        </template>
        <AgentMenu
            :agent="shown"
            :removal="removal"
            @switch-driver="emit('switchDriver')"
            @ended="emit('sessionEnded')"
            @chose="choose"
        >
            <template #trigger>
                <span class="flex min-w-0 items-center gap-[7px]" :data-agent-chip="agent.id">
                    <Avatar :participant="{ kind: 'agent', driver: agent.sessionDriver ?? '' }" />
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
    </div>
</template>
