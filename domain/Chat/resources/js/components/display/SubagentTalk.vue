<script setup lang="ts">
import RichText from "@components/text/RichText.vue";
import { messageTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import type { SubagentLineData } from "@generated/types/chat";
import ChatBubble from "./ChatBubble.vue";

/**
 * What a subagent and the agent that started it wrote each other: the subagent as words on the page, the other in a
 * bubble on the right.
 */

// ----------[ Setup ]----------

defineProps<{
    messages: SubagentLineData[];
}>();

// ----------[ Composables ]----------

const now = useNow();
</script>

<template>
    <ol class="flex flex-col gap-4 px-6 pt-4 pb-5" data-subagent-talk>
        <template v-for="message in messages" :key="message.key">
            <li class="flex min-w-0 flex-col gap-0.75" :class="message.isBySubagent ? 'items-start' : 'items-end'">
                <span class="text-small text-text-3 tabular-nums">
                    {{ message.writer }} · {{ messageTime(message.writtenAt, now) }}
                </span>
                <ChatBubble :is-own="!message.isBySubagent" class="[overflow-wrap:anywhere]">
                    <RichText class="text-body" :html="message.html" />
                </ChatBubble>
            </li>
        </template>
    </ol>
</template>
