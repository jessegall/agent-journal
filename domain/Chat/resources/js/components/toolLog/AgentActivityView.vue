<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, useTemplateRef, watch } from "vue";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import SidePanelHeader from "@components/reader/SidePanelHeader.vue";
import HintText from "@components/Text/HintText.vue";
import type { AgentToolCallDetailData, AgentToolCallsData } from "@shared/CoreTypes";
import { ReadCancelled } from "../../composables/useLoadOnOpen";
import ToolCallLine from "./ToolCallLine.vue";

/**
 * An agent's recent activity as it was sent: its newest tool calls first, one line each, the list scrolling inside.
 * Calls that arrive while the list is scrolled down wait behind a New calls button instead of pushing it.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ agentId: string; activity: AgentToolCallsData }>();
const emit = defineEmits<{ close: [] }>();

const log = ref<AgentToolCallsData>(props.activity);
const waitingLog = ref<AgentToolCallsData | null>(null);
const body = useTemplateRef<HTMLElement>("body");
const subline = computed(() => `${log.value.agentName}'s tool calls, newest first`);

// A newer call while the list is scrolled down waits behind New calls; at the top it shows at once.
watch(
    () => props.activity,
    (activity) => {
        const isScrolledDown = body.value !== null && body.value.scrollTop > 0;
        const isNewer = activity.items[0]?.id !== log.value.items[0]?.id;

        if (isNewer && isScrolledDown) {
            waitingLog.value = activity;

            return;
        }

        log.value = activity;
    },
);

/**
 * Reads one opened call as the page's optional toolCall prop, and nothing else.
 */
function readCall(callId: string): Promise<AgentToolCallDetailData> {
    return new Promise((resolve, refuse) => {
        router.reload({
            only: ["toolCall"],
            data: { call: callId },
            onSuccess: (page) => resolve(page.props.toolCall as AgentToolCallDetailData),
            onError: refuse,
            onHttpException: refuse,
            onNetworkError: refuse,
            onFinish: () => refuse(new ReadCancelled()),
        });
    });
}

function showNewCalls(): void {
    log.value = waitingLog.value ?? log.value;
    waitingLog.value = null;
    body.value?.scrollTo({ top: 0 });
}
</script>

<template>
    <SidePanelHeader icon="clock" title="Recent activity" :subline="subline" @close="emit('close')" />
    <div ref="body" class="relative min-h-0 flex-1 overflow-y-auto" data-tool-log>
        <template v-if="log.items.length === 0">
            <div
                class="flex h-full flex-col items-center justify-center gap-1 px-10 text-center"
                data-tool-log-empty
            >
                <b class="text-empty font-medium text-text-2">No tool calls yet</b>
                <HintText>Tools used by {{ log.agentName }} will appear here.</HintText>
            </div>
        </template>
        <template v-else>
            <template v-if="waitingLog">
                <div class="sticky top-2 z-2 flex h-0 justify-center">
                    <Button
                        variant="bare"
                        type="button"
                        class="inline-flex h-6.5 items-center gap-1.25 rounded-full border border-border-3 bg-raised pr-2.5 pl-2 text-small text-text shadow-pop focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                        data-tool-log-new-calls
                        @click="showNewCalls"
                    >
                        <Icon name="send" :size="13" />
                        New calls
                    </Button>
                </div>
            </template>
            <ul class="py-1">
                <template v-for="call in log.items" :key="call.id">
                    <ToolCallLine :call="call" :read-call="readCall" />
                </template>
            </ul>
        </template>
    </div>
</template>
