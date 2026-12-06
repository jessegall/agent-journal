<script setup lang="ts">
import Chip from "@components/display/Chip.vue";
import ItemAction from "@domain/chat/components/button/ItemAction.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { milliseconds, timeOfDayToTheSecond } from "@shared/format";
import type { AgentToolCallDetailData, AgentToolCallListItemData } from "@shared/CoreTypes";
import { computed } from "vue";
import JsonView from "@components/Text/JsonView.vue";
import { useLoadOnOpen } from "../../composables/useLoadOnOpen";

/**
 * One line of the tool call log, 34 px high: the tool, a refusal's code, how long the call took and when. Opening it
 * reads the call once, through the read its host gives, and shows the arguments sent and the answer as highlighted JSON;
 * a tool name too long for the line shows whole at the top.
 */
const props = defineProps<{
    call: AgentToolCallListItemData;
    readCall: (callId: string) => Promise<AgentToolCallDetailData>;
}>();

// A name longer than this is cut off on the line, so it shows whole in the opened detail.
const LONGEST_NAME_ON_THE_LINE = 34;

const { isOpen, status: detailStatus, reply: readDetail, toggle } = useLoadOnOpen(
    (callId: string) => props.readCall(callId),
    () => props.call.id,
);
const isLongName = computed(() => props.call.tool.length > LONGEST_NAME_ON_THE_LINE);
const duration = computed(() => milliseconds(props.call.milliseconds));
const detailId = computed(() => `tool-call-${props.call.id}`);

</script>

<template>
    <li class="border-b border-line" data-tool-call>
        <ItemAction
            appearance="log"
            marked
            class="flex h-[34px] w-full items-center gap-2 pr-3 pl-2.5 text-left text-text hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
            :class="isOpen && 'bg-sel hover:bg-sel'"
            :expanded="isOpen"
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
                <Chip variant="danger" class="flex-none font-mono" data-tool-call-refused>{{ call.outcome }}</Chip>
            </template>
            <span class="w-[62px] flex-none text-right text-badge text-text-3 tabular-nums">{{ duration }}</span>
            <span class="w-[56px] flex-none text-right text-badge whitespace-nowrap text-text-3 tabular-nums">{{
                timeOfDayToTheSecond(call.calledAt)
            }}</span>
        </ItemAction>
        <template v-if="isOpen">
            <div :id="detailId" class="flex flex-col gap-2.5 pt-1.5 pr-3 pb-3 pl-8" data-tool-call-detail>
                <template v-if="isLongName">
                    <div class="font-mono text-badge leading-[1.4] wrap-anywhere text-text-2" data-tool-call-name>
                        {{ call.tool }}
                    </div>
                </template>
                <SwitchCase :value="detailStatus">
                    <template #unreadable>
                        <p class="text-small text-danger" role="alert">This call could not be read.</p>
                    </template>
                    <template #default>
                        <span v-if="readDetail === null" class="sr-only" role="status">Reading the call…</span>
                        <JsonView heading="Arguments" :text="readDetail?.arguments ?? null" />
                        <JsonView heading="Reply" :text="readDetail?.reply ?? null" />
                    </template>
                </SwitchCase>
            </div>
        </template>
    </li>
</template>
