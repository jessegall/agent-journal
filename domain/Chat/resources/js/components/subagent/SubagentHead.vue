<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { clockTime } from "@shared/format";
import type { SubagentMessageEntryData } from "@generated/types/chat";
import ChatAvatar from "../display/ChatAvatar.vue";
import SubagentMark from "./SubagentMark.vue";

/**
 * The line above a box says who wrote to whom and when. Several subagents are named by how many they are.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entry: SubagentMessageEntryData;
    several?: string;
}>();

// ----------[ Computed ]----------

const message = computed(() => props.entry.message);
const time = computed(() => clockTime(props.entry.at));
</script>

<template>
    <header class="flex min-h-4.5 min-w-0 items-center gap-1.5 text-small text-text-3">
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
                <span class="truncate font-medium text-text-2">
                    {{ several ?? message.name }}
                </span>
            </span>
        </span>
        <time class="ml-auto flex-none pl-2 text-badge tabular-nums" :datetime="entry.at">{{ time }}</time>
    </header>
</template>
