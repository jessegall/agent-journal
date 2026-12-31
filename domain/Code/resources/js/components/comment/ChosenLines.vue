<script setup lang="ts">
import ChosenWordsButton from "@components/text/ChosenWordsButton.vue";
import ChosenWordsOffer from "@components/text/ChosenWordsOffer.vue";
import TextWordsOffers from "@components/text/TextWordsOffers.vue";
import type { ChosenCode } from "@components/code/codePlace";
import type { TextWordsOfferData } from "@generated/types/core";
import { translate } from "@shared/translate";

/**
 * What to do with chosen lines of a file, in the bar under them: Quote, Task, Comment and Ask. Only Task stands where
 * there are no chats.
 */

// ----------[ Setup ]----------

defineProps<{
    chosen: ChosenCode;
    offers: TextWordsOfferData[];
    words: string;
    hasChats: boolean;
}>();

const emit = defineEmits<{
    quote: [];
    comment: [];
    ask: [];
    taken: [];
}>();
</script>

<template>
    <ChosenWordsOffer :chosen="chosen.range" :frame="chosen.frame">
        <template v-if="hasChats">
            <ChosenWordsButton
                icon="quote"
                :label="translate('code.frontend.chosen.quote')"
                data-code-quote
                @choose="emit('quote')"
            />
        </template>
        <TextWordsOffers :offers="offers" :words="words" @taken="emit('taken')" />
        <template v-if="hasChats">
            <ChosenWordsButton
                icon="speech"
                :label="translate('code.frontend.chosen.comment')"
                data-code-comment
                @choose="emit('comment')"
            />
            <ChosenWordsButton
                icon="help"
                :label="translate('code.frontend.chosen.ask')"
                data-code-ask
                @choose="emit('ask')"
            />
        </template>
    </ChosenWordsOffer>
</template>
