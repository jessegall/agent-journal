<script setup lang="ts">
import { pageComponent } from "@layouts/pageComponents";
import type { TextWordsOfferData } from "@generated/types/core";

/**
 * The buttons the domains add beside Comment for words chosen in a text, each drawn by its own domain: under the words, or
 * as an icon in the toolbar over them.
 */

// ----------[ Setup ]----------

defineProps<{
    offers: TextWordsOfferData[];
    words: string;
    isIcon?: boolean;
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
        :is-icon="isIcon"
        @taken="emit('taken')"
    />
</template>
