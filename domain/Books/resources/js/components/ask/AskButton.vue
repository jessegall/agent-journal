<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import { openFloatingChat } from "@domain/chat/exports/floatingChat";
import { translate } from "@shared/translate";
import type { AskData } from "@generated/types/books";

/**
 * Opens the chat with the writer of a book over the page, to ask about it.
 */

// ----------[ Setup ]----------

defineProps<{
    ask: AskData;
    namesWriter?: boolean;
}>();
</script>

<template>
    <SecondaryButton data-ask-writer @click="openFloatingChat(ask.inboxId)">
        <template v-if="namesWriter">{{ translate("books.frontend.ask.writer", { name: ask.name }) }}</template>
        <template v-else>
            <template v-if="ask.mark"><DriverIcon :mark="ask.mark" :size="14" /></template>
            {{ translate("books.frontend.ask.ask") }}
        </template>
    </SecondaryButton>
</template>
