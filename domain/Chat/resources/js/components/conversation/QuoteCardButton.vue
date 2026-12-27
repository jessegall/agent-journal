<script setup lang="ts">
import { computed, inject } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";
import { mayWriteInChat, quoteInChat } from "../../chatWriting";

/**
 * The button on a card of a chat that starts a reply to it: a message in this chat that quotes the card. Outside a chat,
 * and for somebody who only reads along, it is not there.
 */

// ----------[ Setup ]----------

defineProps<{
    quote: string;
    subject: string;
}>();

// ----------[ Composables ]----------

const quoteCard = inject(quoteInChat, null);
const mayWrite = inject(mayWriteInChat, null);

// ----------[ Computed ]----------

const isShown = computed(() => quoteCard !== null && mayWrite?.value !== false);
</script>

<template>
    <template v-if="isShown">
        <IconButton
            icon="reply"
            size="xs"
            :label="translate('chat.frontend.conversation.reply_to_card', { subject })"
            data-quote-card
            @click="quoteCard?.(quote)"
        />
    </template>
</template>
