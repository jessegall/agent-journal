<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import { openFloatingChat } from "@domain/chat/exports/floatingChat";
import { translate } from "@shared/translate";
import type { WriterChatData } from "@generated/types/books";

/**
 * On a phone, the mark of the writer of a book, which opens the chat with them.
 */

// ----------[ Setup ]----------

defineProps<{
    writerChat: WriterChatData;
}>();
</script>

<template>
    <BaseButton
        class="grid size-9 flex-none place-items-center rounded-full hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus"
        :aria-label="translate('books.frontend.ask.writer', { name: writerChat.name })"
        data-ask-writer
        @click="openFloatingChat(writerChat.inboxId)"
    >
        <DriverIcon :mark="writerChat.mark" :size="16" />
    </BaseButton>
</template>
