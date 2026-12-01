<script setup lang="ts">
import Avatar from "@library/Avatar";
import Icon from "@library/Icon";
import { computed } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import type { RunningCommandData } from "@library/runningCommands";
import AgentMenu from "./AgentMenu.vue";
import AgentSessionActions from "./AgentSessionActions.vue";
import RunningCommand from "./RunningCommand.vue";

/**
 * The row above a chat's composer that names its agent: on the left what it does now, on the right its mark, name,
 * and the model and effort it runs, which open the agent's own menu. The one action a state needs, such as a failed
 * start's, sits beside it. Side by side each column has its own row. Above the composer of an empty chat only the
 * agent's menu shows: nothing has run yet, so there is no status to tell.
 */
const props = defineProps<{
    agent: AgentOptionData;
    inboxId: string;
    seed: RunningCommandData | null;
    isMenuOnly?: boolean;
}>();

const emit = defineEmits<{ switchDriver: []; sessionEnded: [] }>();

// The model and effort in quiet text; an agent with no session names none.
const settings = computed(() =>
    [props.agent.sessionModel, props.agent.sessionEffort].filter((part) => part !== null && part !== "").join(" · "),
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
        <AgentMenu :agent="agent" @switch-driver="emit('switchDriver')" @ended="emit('sessionEnded')">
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
