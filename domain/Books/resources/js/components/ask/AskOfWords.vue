<script setup lang="ts">
import DriverIcon from "@components/icon/DriverIcon.vue";
import ChosenWordsButton from "@components/text/ChosenWordsButton.vue";
import { openFloatingChat } from "@domain/chat/exports/floatingChat";
import { translate } from "@shared/translate";
import type { PageQuestionData } from "@generated/types/books";

/**
 * Asks the writer of a book about the words somebody chose on a page: they stand as a quote in the box of the chat.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    offer: PageQuestionData;
    words: string;
    isIcon?: boolean;
}>();

const emit = defineEmits<{
    taken: [];
}>();

// ----------[ Methods ]----------

function ask(): void {
    const quote = props.words
        .split("\n")
        .map((line) => `> ${line}`)
        .join("\n");

    openFloatingChat(props.offer.writerChat.inboxId, `${props.offer.pageTitle}\n\n${quote}\n\n`);
    emit("taken");
}
</script>

<template>
    <ChosenWordsButton icon="speech" :label="translate('books.frontend.ask.ask')" data-ask-of-words @choose="ask">
        <template v-if="offer.writerChat.mark" #icon><DriverIcon :mark="offer.writerChat.mark" :size="14" /></template>
    </ChosenWordsButton>
</template>
