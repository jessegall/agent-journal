<script setup lang="ts">
import NamingName from "@components/text/NamingName.vue";
import { computed } from "vue";
import { agentStateWords } from "@components/display/agentState";
import DriverMark from "@components/icon/DriverMark.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import HighlightedText from "@components/text/HighlightedText.vue";
import { timeOrDate } from "@shared/format";
import type { ChatTabData } from "@generated/types/chat";
import UnreadBadge from "../display/UnreadBadge.vue";

/**
 * A chat in the list: its agent's mark, its name, who its agent is and when something was last written, and at the end
 * how it stands and how much you have not read. The words typed stand out in both names.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    id: string;
    chat: ChatTabData;
    isCurrent: boolean;
    words: string;
}>();

// ----------[ Computed ]----------

const state = computed(() => props.chat.displayStatus);
const stateWord = computed(() => (state.value === null || state.value === "idle" ? "" : agentStateWords[state.value]));
const isStrong = computed(() => props.isCurrent || state.value === "waiting" || props.chat.count > 0);
const writtenAt = computed(() => props.chat.lastWrittenAt && timeOrDate(props.chat.lastWrittenAt, new Date()));

const stateColor = computed(() => {
    if (state.value === "waiting") return "font-medium text-tone-warn";

    return state.value === "offline" ? "text-text-4" : "text-text-3";
});
</script>

<template>
    <MenuItem :id="id" option :aria-current="isCurrent ? 'page' : undefined" :href="chat.href">
        <template #leading>
            <span class="grid w-3.5 place-items-center">
                <template v-if="chat.agent">
                    <DriverMark :mark="chat.agent.mark" :size="12" :state="state ?? undefined" />
                </template>
            </span>
        </template>
        <span class="flex h-4.5 flex-wrap items-baseline gap-x-2 overflow-hidden">
            <span class="max-w-full min-w-0 truncate" :class="{ 'font-medium text-text': isStrong }">
                <NamingName :is-naming="chat.isNaming">
                    <HighlightedText :text="chat.label" :words="words" look="bright" />
                </NamingName>
            </span>
            <template v-if="chat.agent">
                <span class="text-small whitespace-nowrap" :class="isCurrent ? 'text-text-2' : 'text-text-4'">
                    <HighlightedText :text="chat.agent.name" :words="words" look="bright" />
                    <template v-if="writtenAt">{{ ` · ${writtenAt}` }}</template>
                </span>
            </template>
        </span>
        <template #trailing>
            <span class="flex items-center gap-2 text-small tabular-nums">
                <template v-if="stateWord">
                    <span :class="stateColor" data-chat-state>{{ stateWord }}</span>
                </template>
                <UnreadBadge :count="chat.count" />
            </span>
        </template>
    </MenuItem>
</template>
