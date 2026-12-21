<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import Chip from "@components/display/Chip.vue";
import { clockTime } from "@shared/format";
import { translate } from "@shared/translate";
import type { ChatEntryData } from "@generated/types/chat";
import ChatAvatar from "../display/ChatAvatar.vue";
import SubagentMark from "./SubagentMark.vue";

/**
 * The line above a box: who wrote to whom, where the subagent runs when that is not in the journal, and when. Several
 * subagents are named by how many they are.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entry: ChatEntryData;
    several?: string;
    title?: string | null;
    isNameWhole?: boolean;
}>();

// ----------[ Computed ]----------

const message = computed(() => props.entry.subagentMessage!);
const time = computed(() => clockTime(props.entry.at));
const badge = computed(() => (props.several ? null : message.value.badge));
</script>

<template>
    <header class="flex min-h-4.5 min-w-0 items-center gap-1.5 text-badge text-text-3">
        <span
            class="flex min-w-0 items-center gap-1.5"
            :class="message.isBySubagent ? 'flex-row-reverse' : 'flex-row'"
            aria-hidden="true"
        >
            <span class="flex flex-none items-center gap-1.5">
                <ChatAvatar :author="message.parent" />
                <span class="font-medium text-text-2">{{ message.parent.name }}</span>
            </span>
            <Icon name="arrow" :size="12" class="flex-none text-text-4" />
            <span class="flex min-w-0 items-center gap-1.5">
                <SubagentMark />
                <span class="font-medium text-text-2" :class="isNameWhole ? '[overflow-wrap:anywhere]' : 'truncate'">
                    {{ several ?? message.name }}
                </span>
            </span>
        </span>
        <template v-if="badge">
            <Chip class="flex-none" variant="inverse" :title="badge.hint" data-item-badge>{{ badge.label }}</Chip>
        </template>
        <template v-if="title">
            <span class="min-w-0 flex-1 truncate">{{ title }}</span>
        </template>
        <time class="ml-auto flex-none pl-2 text-meta tabular-nums" :datetime="entry.at">{{ time }}</time>
    </header>
</template>
