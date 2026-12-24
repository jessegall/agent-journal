<script setup lang="ts">
import { pageComponent } from "@layouts/pageComponents";
import type { WordsOfferData } from "@generated/types/chat";

/**
 * The buttons other domains add beside words in a chat, each drawn by its own domain: beside those typed in the message
 * field, or those chosen in a message of the author.
 */

// ----------[ Setup ]----------

defineProps<{
    offers: WordsOfferData[];
    words: string;
    /** Who wrote the message the words were chosen in; null for words typed in the message field. */
    authorId: string | null;
}>();

const emit = defineEmits<{
    taken: [];
}>();
</script>

<template>
    <component
        :is="pageComponent(offer.component)"
        v-for="offer in offers"
        :key="offer.component.path"
        :offer="offer"
        :words="words"
        :author-id="authorId"
        @taken="emit('taken')"
    />
</template>
