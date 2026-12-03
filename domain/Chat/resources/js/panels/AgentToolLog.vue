<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import SidePanelHeader from "@components/reader/SidePanelHeader.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { load, LoaderCancelled, webAgentToolCalls } from "@shared/loaders";
import type { AgentToolCallsData } from "@shared/CoreTypes";
import { computed, ref, useTemplateRef, watch } from "vue";
import ToolCallLine from "../components/toolLog/ToolCallLine.vue";
import HintText from "@components/Text/HintText.vue";

/**
 * An agent's recent activity beside the chat, or in a side panel: its newest MCP tool calls first, one line each, at
 * the full height of the chat with the list scrolling inside. Calls that arrive while the list is scrolled down wait
 * behind a New calls button instead of pushing it.
 */
const props = defineProps<{ recordKey: string }>();
const emit = defineEmits<{ close: [] }>();

const SKELETON_LINE_WIDTHS = [124, 96, 140, 80, 110, 132, 88, 116, 100, 124, 94, 138, 104];

const log = ref<AgentToolCallsData | null>(null);
const isUnreadable = ref(false);
const waitingLog = ref<AgentToolCallsData | null>(null);
const body = useTemplateRef<HTMLElement>("body");

const logStatus = computed(() => {
    if (isUnreadable.value) return "unreadable";
    if (log.value === null) return "reading";

    return log.value.calls.length === 0 ? "empty" : "listed";
});
const subline = computed(() => (log.value === null ? undefined : `${log.value.agentName}'s tool calls, newest first`));

function read(agentId: string, reached: (answer: AgentToolCallsData) => void): void {
    load(webAgentToolCalls, { agentId }).then(
        (answer) => {
            if (answer.status === "ok") reached(answer.value);
            else isUnreadable.value = true;
        },
        (error: Error) => {
            if (!(error instanceof LoaderCancelled)) isUnreadable.value = true;
        },
    );
}

function readAnew(): void {
    log.value = null;
    waitingLog.value = null;
    isUnreadable.value = false;
    read(props.recordKey, (answer) => (log.value = answer));
}

// A newer call while the list is scrolled down waits behind New calls; at the top it shows at once.
function takeNewer(answer: AgentToolCallsData): void {
    const isScrolledDown = body.value !== null && body.value.scrollTop > 0;
    const isNewer = answer.calls[0]?.id !== log.value?.calls[0]?.id;

    if (isNewer && isScrolledDown) {
        waitingLog.value = answer;

        return;
    }

    log.value = answer;
}

function readAgain(): void {
    if (logStatus.value === "reading" || logStatus.value === "unreadable") return;

    read(props.recordKey, takeNewer);
}

function showNewCalls(): void {
    log.value = waitingLog.value;
    waitingLog.value = null;
    body.value?.scrollTo({ top: 0 });
}

watch(() => props.recordKey, readAnew, { immediate: true });

const page = usePage();
watch(() => page.props.toolCallsVersion, readAgain);
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col" :data-tool-log-panel="recordKey">
        <SidePanelHeader icon="clock" title="Recent activity" :subline="subline" @close="emit('close')" />
        <div ref="body" class="relative min-h-0 flex-1 overflow-y-auto" data-tool-log>
            <SwitchCase :value="logStatus">
                <template #reading>
                    <div aria-label="Reading the log" role="status">
                        <template v-for="(width, line) in SKELETON_LINE_WIDTHS" :key="line">
                            <div class="flex h-[34px] items-center gap-2 border-b border-line pr-3 pl-2.5">
                                <SkeletonBar height="column" class="w-3" />
                                <SkeletonBar height="column" :width="`${width}px`" />
                                <div class="flex-1" />
                                <SkeletonBar height="column" class="w-10" />
                                <SkeletonBar height="column" class="w-[46px]" />
                            </div>
                        </template>
                    </div>
                </template>
                <template #empty>
                    <div
                        class="flex h-full flex-col items-center justify-center gap-1 px-10 text-center"
                        data-tool-log-empty
                    >
                        <b class="text-empty font-medium text-text-2">No tool calls yet</b>
                        <HintText>Tools used by {{ log?.agentName }} will appear here.</HintText>
                    </div>
                </template>
                <template #unreadable>
                    <div
                        class="flex h-full flex-col items-center justify-center gap-1 px-10 text-center"
                        role="alert"
                        data-tool-log-unreadable
                    >
                        <b class="text-empty font-medium text-text-2">The log could not be read</b>
                        <HintText>Couldn’t load recent activity. Please try again.</HintText>
                        <Button size="small" class="mt-2.5" data-tool-log-retry @click="readAnew">Try again</Button>
                    </div>
                </template>
                <template #listed>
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
                        <template v-for="call in log?.calls ?? []" :key="call.id">
                            <ToolCallLine :agent-id="recordKey" :call="call" />
                        </template>
                    </ul>
                </template>
            </SwitchCase>
        </div>
    </div>
</template>
