<script setup lang="ts">
import type { ChatReplyData } from "@generated/types/chat";

/**
 * The message before the one a card shows, such as the one it answers, on one line with who wrote it.
 */

// ----------[ Setup ]----------

defineProps<{
    message: ChatReplyData;
}>();
</script>

<template>
    <span class="mt-1.5 flex min-w-0 gap-1.5 border-l-2 border-line pl-2 text-small">
        <span class="flex-none font-medium text-text-2">{{ message.authorName }}</span>
        <span class="truncate">{{ message.text }}</span>
    </span>
</template>
