<script setup lang="ts">
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { AskData, BookFactsData } from "@generated/types/books";
import AskButton from "./ask/AskButton.vue";

/**
 * The bar above the cover of a book.
 */

// ----------[ Setup ]----------

defineProps<{
    ask: AskData | null;
    facts: BookFactsData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="flex w-full items-center justify-end gap-1.5" data-cover-tools>
        <ItemMenuButton :mark="facts.menu.mark" :subject="facts.title" data-book-menu />
        <template v-if="ask"><AskButton :ask="ask" /></template>
    </div>
</template>
