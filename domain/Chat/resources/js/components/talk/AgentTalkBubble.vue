<script setup lang="ts">
import { computed } from "vue";
import IconText from "@components/text/IconText.vue";
import { clockTime } from "@shared/format";
import type { ChatMessageEntryData, SubagentMessageEntryData } from "@generated/types/chat";
import AnswerRequested from "../display/AnswerRequested.vue";
import ChatMessageBody from "../list/ChatMessageBody.vue";

/**
 * One message of a talk between agents, in the shade of its side, with its time beside or under the words.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entry: ChatMessageEntryData | SubagentMessageEntryData;
    isOwn: boolean;
    isLit: boolean;
}>();

// ----------[ Computed ]----------

const attachments = computed(() => (props.entry.type === "message" ? props.entry.attachments : []));
const changes = computed(() => (props.entry.type === "subagent-message" ? props.entry.message.changes : null));
</script>

<template>
    <article
        class="flex max-w-full min-w-0 flex-wrap items-end gap-x-3.5 gap-y-1 px-3 py-2"
        :class="[
            isOwn ? 'rounded-[10px_4px_10px_10px] bg-(--talk-own)' : 'rounded-[4px_10px_10px_10px] bg-(--talk-other)',
            { 'agent-talk-lit': isLit },
        ]"
        :data-message-id="entry.id"
        data-agent-talk-bubble
    >
        <div class="max-w-full min-w-0 [overflow-wrap:anywhere]">
            <ChatMessageBody
                :text="entry.text"
                :html="entry.html"
                :blocks="entry.textBlocks"
                :attachments="attachments"
            />
        </div>
        <footer class="ml-auto flex flex-none items-center gap-3 text-meta text-text-3">
            <IconText v-if="changes" class="[&_svg]:text-tone-good" icon="tick" :size="13" :text="changes" />
            <AnswerRequested v-if="entry.requestsAnswer" />
            <time class="tabular-nums" :datetime="entry.at">{{ clockTime(entry.at) }}</time>
        </footer>
    </article>
</template>

<style>
:root {
    --talk-own: #dfe8f3;
    --talk-other: #f1efec;
}

.dark {
    --talk-own: #1d2a3a;
    --talk-other: #232326;
}

/* The message a card opened: a ring that stays a moment and then fades. */
.agent-talk-lit {
    animation: agent-talk-lit 2000ms ease-in both;
}

@keyframes agent-talk-lit {
    0%,
    60% {
        box-shadow: 0 0 0 2px var(--focus);
    }
    to {
        box-shadow: 0 0 0 2px transparent;
    }
}
</style>
