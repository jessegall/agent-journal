<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";

/**
 * Your message on its way, drawn as your own message with a spinner until the chat holds it.
 */
defineProps<{ text: string }>();

// The words of the line that says the message is on its way.
const SENDING_LABEL = "Sending";
</script>

<template>
    <article
        class="flex flex-col gap-0.5 self-end rounded-[10px_10px_4px_10px] bg-bubble px-3 py-2 opacity-70"
        data-chat-pending-message
    >
        <p class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]" v-text="text" />
        <span class="flex items-center gap-1 self-end text-badge text-text-3">
            <Spinner />
            <span>{{ SENDING_LABEL }}</span>
        </span>
    </article>
</template>
