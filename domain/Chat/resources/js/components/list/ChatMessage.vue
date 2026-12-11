<script setup lang="ts">
import { computed } from "vue";
import RichText from "@components/Text/RichText.vue";
import ChatAvatar from "../display/ChatAvatar.vue";
import type { ChatEntryData } from "@generated/types/chat";

/**
 * One message of a chat as the design draws it: your own on the right in its bubble, as you typed it; anyone else's on
 * the left in a fainter bubble, drawn from its Markdown, under a head of avatar, name and time unless it follows another
 * message of the same author.
 */
const props = defineProps<{ message: ChatEntryData; continuesRun: boolean }>();

const time = computed(() => new Date(props.message.at).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" }));
const OWN_LOOK = "max-w-full self-end rounded-[10px_10px_4px_10px] bg-bubble";
const OTHER_LOOK = "w-fit max-w-[92%] self-start rounded-[10px_10px_10px_4px] bg-bubble-agent";
const RUN_LOOK = "-mt-1.5 rounded-tl-[4px]";

const look = computed(() => {
    if (props.message.isOwn) {
        return OWN_LOOK;
    }

    return props.continuesRun ? [OTHER_LOOK, RUN_LOOK] : OTHER_LOOK;
});
</script>

<template>
    <article
        :id="`message-${message.id}`"
        tabindex="0"
        :aria-label="`${message.author.name}, ${time}`"
        class="group/message relative flex flex-col gap-0.5 px-3 py-2 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus"
        :class="look"
        data-chat-message
    >
        <template v-if="!message.isOwn && !continuesRun">
            <span class="mb-0.5 flex items-center gap-[5px] text-badge text-text-3">
                <ChatAvatar :author="message.author" />
                <span class="font-medium text-text-2">{{ message.author.name }}</span>
                <span>· {{ time }}</span>
            </span>
        </template>
        <template v-if="message.isOwn">
            <p class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]">{{ message.text }}</p>
        </template>
        <template v-else>
            <RichText class="text-body" :html="message.html" />
        </template>
    </article>
</template>
