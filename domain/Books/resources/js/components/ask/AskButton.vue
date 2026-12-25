<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import { openFloatingChat } from "@domain/chat/exports/floatingChat";
import { translate } from "@shared/translate";
import type { WriterChatData } from "@generated/types/books";

/**
 * Opens the chat with the writer of a book over the page, to ask about it.
 */

// ----------[ Setup ]----------

defineProps<{
    writerChat: WriterChatData;
    namesWriter?: boolean;
}>();
</script>

<template>
    <SecondaryButton data-ask-writer @click="openFloatingChat(writerChat.inboxId)">
        <template v-if="namesWriter">{{ translate("books.frontend.ask.writer", { name: writerChat.name }) }}</template>
        <template v-else>
            <template v-if="writerChat.mark"><DriverIcon :mark="writerChat.mark" :size="14" /></template>
            {{ translate("books.frontend.ask.ask") }}
        </template>
    </SecondaryButton>
</template>
