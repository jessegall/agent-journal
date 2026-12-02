<script setup lang="ts">
import Button from "@library/Button";
import Icon from "@library/Icon";
import Spinner from "@library/Spinner";
import SwitchCase from "@library/SwitchCase";
import { timeOfDayToTheSecond } from "@library/format";
import { load, LoaderCancelled, webAgentToolCall } from "@library/loaders";
import type { AgentToolCallDetailData, AgentToolCallRowData } from "@library/CoreTypes";
import { computed, ref } from "vue";
import ToolCallJson from "./ToolCallJson.vue";

/**
 * One line of the tool call log, 34 px high: the tool, a refusal's code, how long the call took and when. Opening it
 * reads the call once and shows the arguments sent and the answer as highlighted JSON; a tool name too long for the
 * line shows whole at the top.
 */
const props = defineProps<{ agentId: string; call: AgentToolCallRowData }>();

// A name longer than this is cut off on the line, so it shows whole in the opened detail.
const LONGEST_NAME_ON_THE_LINE = 34;
const SKELETON_BAR_WIDTHS = ["40%", "72%", "58%", "30%"];

const isOpen = ref(false);
const detail = ref<AgentToolCallDetailData | "reading" | "unreadable">("reading");
const detailStatus = computed(() => (typeof detail.value === "string" ? detail.value : "read"));
const readDetail = computed(() => detail.value as AgentToolCallDetailData);
const isLongName = computed(() => props.call.tool.length > LONGEST_NAME_ON_THE_LINE);
const duration = computed(() => `${props.call.milliseconds.toLocaleString("en-US")} ms`);
const detailId = computed(() => `tool-call-${props.call.id}`);

function toggle(): void {
    isOpen.value = !isOpen.value;

    if (!isOpen.value || detail.value !== "reading") return;

    load(webAgentToolCall, { agentId: props.agentId, callId: props.call.id }).then(
        (answer) => (detail.value = answer.status === "ok" ? answer.value : "unreadable"),
        (error: Error) => {
            if (!(error instanceof LoaderCancelled)) detail.value = "unreadable";
        },
    );
}
</script>

<template>
    <li class="border-b border-line" data-tool-call>
        <Button
            variant="bare"
            type="button"
            class="flex h-[34px] w-full items-center gap-2 pr-3 pl-2.5 text-left text-text hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
            :class="isOpen && 'bg-sel hover:bg-sel'"
            :aria-expanded="isOpen"
            :aria-controls="detailId"
            :title="call.tool"
            @click="toggle"
        >
            <Icon
                name="chevron"
                :size="14"
                class="text-text-3 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                :class="isOpen && 'rotate-90'"
            />
            <span class="min-w-0 flex-1 truncate font-mono text-small">{{ call.tool }}</span>
            <template v-if="call.isRefused">
                <span
                    class="flex-none rounded-badge border border-danger/40 bg-danger/8 px-1.5 font-mono text-meta leading-[17px] text-danger"
                    data-tool-call-refused
                    >{{ call.outcome }}</span
                >
            </template>
            <span class="w-[62px] flex-none text-right text-badge text-text-3 tabular-nums">{{ duration }}</span>
            <span class="w-[56px] flex-none text-right text-badge whitespace-nowrap text-text-3 tabular-nums">{{
                timeOfDayToTheSecond(call.calledAt)
            }}</span>
        </Button>
        <template v-if="isOpen">
            <div :id="detailId" class="flex flex-col gap-2.5 pt-1.5 pr-3 pb-3 pl-8" data-tool-call-detail>
                <template v-if="isLongName">
                    <div class="font-mono text-badge leading-[1.4] wrap-anywhere text-text-2" data-tool-call-name>
                        {{ call.tool }}
                    </div>
                </template>
                <SwitchCase :value="detailStatus">
                    <template #reading>
                        <div>
                            <div class="mb-1 text-badge font-medium text-text-3">Arguments</div>
                            <div
                                class="flex h-24 flex-col gap-[7px] rounded-field border border-line bg-code-bg p-2.5"
                                aria-label="Reading the call"
                            >
                                <template v-for="width in SKELETON_BAR_WIDTHS" :key="width">
                                    <div
                                        class="h-[9px] animate-pulse rounded-[3px] bg-skel motion-reduce:animate-none"
                                        :style="{ width }"
                                    />
                                </template>
                            </div>
                        </div>
                        <p class="flex items-center gap-1.5 text-small text-text-3" role="status">
                            <Spinner />Reading the call…
                        </p>
                    </template>
                    <template #unreadable>
                        <p class="text-small text-danger" role="alert">This call could not be read.</p>
                    </template>
                    <template #read>
                        <ToolCallJson heading="Arguments" :text="readDetail.arguments" />
                        <ToolCallJson heading="Answer" :text="readDetail.answer" />
                    </template>
                </SwitchCase>
            </div>
        </template>
    </li>
</template>
