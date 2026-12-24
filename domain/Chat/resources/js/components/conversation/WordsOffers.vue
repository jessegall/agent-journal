<script setup lang="ts">
import { pageComponent } from "@layouts/pageComponents";
import type { WordsOfferData } from "@generated/types/chat";
import type { OfferedMessage } from "../../exports/offeredMessage";

/**
 * The buttons other domains add beside words in a chat, each drawn by its own domain: beside those typed in the message
 * field, or those chosen in a message of the author.
 */

// ----------[ Setup ]----------

defineProps<{
    offers: WordsOfferData[];
    words: string;
    message: OfferedMessage | null;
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
        :message="message"
        @taken="emit('taken')"
    />
</template>
