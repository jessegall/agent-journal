<script setup lang="ts">
import { translate } from "@shared/translate";
import type { BookListItemData } from "@generated/types/books";
import { BOOK_COLUMNS } from "../bookColumns";
import BookLine from "./BookLine.vue";

/**
 * The books of the list under the names of their columns.
 */

// ----------[ Setup ]----------

defineProps<{
    items: BookListItemData[];
}>();
</script>

<template>
    <div class="pb-4 @max-[860px]:pt-0">
        <div class="h-10 pt-1 text-small text-text-3 @max-[860px]:hidden!" :class="BOOK_COLUMNS" aria-hidden="true">
            <span />
            <span>{{ translate("books.frontend.index.column.book") }}</span>
            <span>{{ translate("books.frontend.index.column.pages") }}</span>
            <span>{{ translate("books.frontend.index.column.project") }}</span>
            <span>{{ translate("books.frontend.index.column.writer") }}</span>
            <span class="text-right">{{ translate("books.frontend.index.column.changed") }}</span>
        </div>
        <template v-for="item in items" :key="item.key">
            <BookLine :item="item" />
        </template>
    </div>
</template>
