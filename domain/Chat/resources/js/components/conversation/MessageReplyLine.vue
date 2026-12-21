<script setup lang="ts">
import WrittenText from "../display/WrittenText.vue";
import type { ChatReplyData } from "@generated/types/chat";

/**
 * The message another one answers, in one line above it: pressing it goes there.
 */

// ----------[ Setup ]----------

defineProps<{
    message: ChatReplyData;
}>();
</script>

<template>
    <a
        :href="`#message-${message.id}`"
        class="mb-1 flex min-w-0 items-center gap-1.5 border-l-2 border-line pl-2 text-small text-text-3 hover:text-text-2"
        data-chat-reply-to
    >
        <span class="flex-none font-medium text-text-2">{{ message.authorName }}</span>
        <WrittenText class="truncate" :text="message.text" />
    </a>
</template>
