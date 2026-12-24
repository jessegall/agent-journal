<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import Icon from "@components/icon/Icon.vue";
import TextLink from "@components/text/TextLink.vue";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import type { AgentChangeData } from "@generated/types/chat";

/**
 * A line across the whole chat where its agent goes on with another account, model or effort. The words stay in the
 * middle, with how far the change is behind them: a ring until the next turn, a spinner while that starts, a check mark
 * once the agent runs on it, and what helps when the turn could not start. In a narrow chat a long name goes on below.
 */

// ----------[ Setup ]----------

defineProps<{
    change: AgentChangeData;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <div
        class="grid w-full grid-cols-[minmax(16px,1fr)_auto_minmax(min-content,1fr)] items-center gap-x-3 text-meta leading-4 text-text-4 @max-[480px]:flex @max-[480px]:gap-x-2.5"
        role="status"
        data-chat-boundary
        :data-agent-change="change.state"
    >
        <span class="h-px bg-line @max-[480px]:min-w-3.5 @max-[480px]:flex-1" aria-hidden="true"></span>
        <span
            class="contents @max-[480px]:block @max-[480px]:max-w-68 @max-[480px]:min-w-0 @max-[480px]:text-center @max-[480px]:text-balance"
        >
            <span>
                <span v-if="change.mark" class="mr-1.25 -mt-0.5 inline-block align-middle">
                    <DriverIcon :mark="change.mark" :size="12" />
                </span>
                {{ change.text }}
            </span>
            <span class="flex items-center whitespace-nowrap @max-[480px]:inline">
                <span
                    class="-ml-1 inline-flex items-center gap-1.25 @max-[480px]:ml-1 @max-[480px]:h-4 @max-[480px]:align-top"
                    :class="{ 'text-danger-text': change.state === 'failed' }"
                >
                    <span
                        v-if="change.state === 'queued'"
                        class="size-2.75 flex-none rounded-full border-[1.5px] border-current/45"
                        aria-hidden="true"
                    ></span>
                    <Spinner v-else-if="change.state === 'starting'" class="text-text-2" />
                    <Icon v-else-if="change.state === 'ready'" name="tick" :size="12" class="text-tone-good" />
                    <Icon v-else name="close" :size="11" />
                    <span v-if="change.label">{{ change.label }}</span>
                    <span v-else-if="change.state === 'ready' || change.state === 'starting'" class="sr-only">
                        {{ translate(`chat.frontend.agent_change.${change.state}`) }}
                    </span>
                    <TextLink
                        v-if="change.action"
                        class="relative ml-0.75 font-medium after:absolute after:-inset-x-2 after:-inset-y-1.5"
                        @click="choose(change.action)"
                    >
                        {{ change.action.label }}
                    </TextLink>
                </span>
                <span class="ml-3 h-px min-w-4 flex-1 bg-line @max-[480px]:hidden" aria-hidden="true"></span>
            </span>
        </span>
        <span class="hidden h-px min-w-3.5 flex-1 bg-line @max-[480px]:block" aria-hidden="true"></span>
    </div>
</template>
