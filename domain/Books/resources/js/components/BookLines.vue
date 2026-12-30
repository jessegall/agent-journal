<script setup lang="ts">
import ColumnNames from "@components/list/ColumnNames.vue";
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
        <ColumnNames
            :class="BOOK_COLUMNS"
            :names="[
                translate('books.frontend.index.column.book'),
                translate('books.frontend.index.column.pages'),
                translate('books.frontend.index.column.project'),
                translate('books.frontend.index.column.writer'),
                translate('books.frontend.index.column.changed'),
            ]"
        />
        <template v-for="item in items" :key="item.key">
            <BookLine :item="item" />
        </template>
    </div>
</template>
