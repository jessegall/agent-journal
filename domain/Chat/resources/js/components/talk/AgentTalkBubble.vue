<script setup lang="ts">
import IconText from "@components/text/IconText.vue";
import { clockTime } from "@shared/format";
import type { TalkMessageData } from "@generated/types/chat";
import AnswerRequested from "../display/AnswerRequested.vue";
import ChatMessageBody from "../list/ChatMessageBody.vue";

/**
 * One message of a talk between agents, in the shade of its side, with its time beside or under the words.
 */

// ----------[ Setup ]----------

defineProps<{
    message: TalkMessageData;
    isLit: boolean;
}>();
</script>

<template>
    <article
        class="flex max-w-full min-w-0 flex-wrap items-end gap-x-3.5 gap-y-1 px-3 py-2"
        :class="[
            message.isOwn
                ? 'rounded-[10px_4px_10px_10px] bg-(--talk-own)'
                : 'rounded-[4px_10px_10px_10px] bg-(--talk-other)',
            { 'agent-talk-lit': isLit, 'text-text-2': message.isNarration },
        ]"
        :data-message-id="message.id"
        data-agent-talk-bubble
    >
        <div class="max-w-full min-w-0 [overflow-wrap:anywhere]">
            <ChatMessageBody
                :text="message.text"
                :html="message.html"
                :blocks="message.textBlocks"
                :attachments="message.attachments"
            />
        </div>
        <footer class="ml-auto flex flex-none items-center gap-3 text-meta text-text-3">
            <template v-if="message.changes">
                <IconText class="[&_svg]:text-tone-good" icon="tick" :size="13" :text="message.changes" />
            </template>
            <template v-if="message.requestsAnswer">
                <AnswerRequested />
            </template>
            <time class="tabular-nums" :datetime="message.at">{{ clockTime(message.at) }}</time>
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
