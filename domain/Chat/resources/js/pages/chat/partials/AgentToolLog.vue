<script setup lang="ts">
import Dialog from "@library/Dialog";
import Disclosure from "@library/Disclosure";
import SwitchCase from "@library/SwitchCase";
import { timeOfDay } from "@library/format";
import { load, LoaderCancelled, webAgentToolCall, webAgentToolCalls } from "@library/loaders";
import type { AgentToolCallDetailData, AgentToolCallRowData } from "@library/CoreTypes";
import { computed, onMounted, ref } from "vue";

/**
 * The agent's tool call log, opened from its menu: its newest MCP tool calls first, each line naming the tool, a
 * refusal's code, how long the call took and when. A line opens to show the arguments sent and the answer as JSON,
 * read when it is first opened.
 */
const props = defineProps<{ agentId: string; agentName: string; returnFocus?: HTMLElement }>();
const emit = defineEmits<{ close: [] }>();

const CODE_BLOCK = "overflow-x-auto rounded-field border border-line bg-code-bg p-2 font-mono text-badge text-text";

const calls = ref<AgentToolCallRowData[] | null>(null);
const isUnreadable = ref(false);
const opened = ref(new Set<string>());
const details = ref(new Map<string, AgentToolCallDetailData | "unreadable">());

function settle<T>(read: Promise<T>, reached: (value: T) => void): void {
    read.then(reached, (error: Error) => {
        if (!(error instanceof LoaderCancelled)) {
            throw error;
        }
    });
}

onMounted(() => {
    settle(load(webAgentToolCalls, { agentId: props.agentId }), (answer) => {
        if (answer.status === "ok") {
            calls.value = answer.value.calls;

            return;
        }

        isUnreadable.value = true;
    });
});

function toggle(call: AgentToolCallRowData): void {
    const open = new Set(opened.value);

    if (open.delete(call.id)) {
        opened.value = open;

        return;
    }

    opened.value = open.add(call.id);

    if (details.value.has(call.id)) {
        return;
    }

    settle(load(webAgentToolCall, { agentId: props.agentId, callId: call.id }), (answer) => {
        details.value = new Map(details.value).set(call.id, answer.status === "ok" ? answer.value : "unreadable");
    });
}

const logStatus = computed(() => {
    if (isUnreadable.value) {
        return "unreadable";
    }

    if (calls.value === null) {
        return "reading";
    }

    return calls.value.length === 0 ? "empty" : "listed";
});

function detailStatus(callId: string): "reading" | "unreadable" | "read" {
    const detail = details.value.get(callId);

    if (detail === undefined) {
        return "reading";
    }

    return detail === "unreadable" ? "unreadable" : "read";
}

function detailOf(callId: string): AgentToolCallDetailData {
    return details.value.get(callId) as AgentToolCallDetailData;
}

// Arguments and answer are the JSON text that passed, shown indented; text that is not JSON shows as it came.
function indented(text: string): string {
    try {
        return JSON.stringify(JSON.parse(text), null, 2);
    } catch {
        return text;
    }
}
</script>

<template>
    <Dialog
        :open="true"
        :title="`${agentName}'s tool calls`"
        size="lg"
        :return-focus="returnFocus"
        @close="emit('close')"
    >
        <SwitchCase :value="logStatus">
            <template #unreadable>
                <p class="text-small text-danger" role="alert">The log could not be read.</p>
            </template>
            <template #reading>
                <p class="text-small text-text-3">Reading the log…</p>
            </template>
            <template #empty>
                <p class="text-small text-text-3" data-tool-log-empty>No tool calls yet.</p>
            </template>
            <template #listed>
                <ul class="max-h-[65vh] divide-y divide-line overflow-y-auto" data-tool-log>
                    <template v-for="call in calls ?? []" :key="call.id">
                        <li class="py-1" data-tool-call>
                            <Disclosure
                                :expanded="opened.has(call.id)"
                                :controls="`tool-call-${call.id}`"
                                class="w-full gap-2 px-1.5 py-1 hover:bg-hover"
                                @toggle="toggle(call)"
                            >
                                <span class="min-w-0 flex-1 truncate font-mono text-small text-text">{{
                                    call.tool
                                }}</span>
                                <template v-if="call.isRefused">
                                    <span class="text-badge text-danger" data-tool-call-refused>{{
                                        call.outcome
                                    }}</span>
                                </template>
                                <span class="text-badge text-text-3 tabular-nums">{{ call.milliseconds }} ms</span>
                                <span class="text-badge text-text-3 tabular-nums">{{ timeOfDay(call.calledAt) }}</span>
                            </Disclosure>
                            <template v-if="opened.has(call.id)">
                                <div
                                    :id="`tool-call-${call.id}`"
                                    class="space-y-2 px-1.5 pt-1 pb-2"
                                    data-tool-call-detail
                                >
                                    <SwitchCase :value="detailStatus(call.id)">
                                        <template #reading>
                                            <p class="text-small text-text-3">Reading the call…</p>
                                        </template>
                                        <template #unreadable>
                                            <p class="text-small text-danger" role="alert">
                                                The call could not be read.
                                            </p>
                                        </template>
                                        <template #read>
                                            <section>
                                                <h3 class="text-badge font-medium text-text-3">Arguments</h3>
                                                <pre :class="CODE_BLOCK" data-tool-call-arguments>{{
                                                    indented(detailOf(call.id).arguments)
                                                }}</pre>
                                            </section>
                                            <section>
                                                <h3 class="text-badge font-medium text-text-3">Answer</h3>
                                                <pre :class="CODE_BLOCK" data-tool-call-answer>{{
                                                    indented(detailOf(call.id).answer)
                                                }}</pre>
                                            </section>
                                        </template>
                                    </SwitchCase>
                                </div>
                            </template>
                        </li>
                    </template>
                </ul>
            </template>
        </SwitchCase>
    </Dialog>
</template>
