<script setup lang="ts">
import { translate } from "@shared/translate";
import type { BookListItemData, HelpBookData } from "@generated/types/books";
import { BOOK_COLUMNS } from "../bookColumns";
import BookLine from "./BookLine.vue";
import HelpBookLine from "./HelpBookLine.vue";

/**
 * The books of the list under the names of their columns, with the help of the journal below a line.
 */

// ----------[ Setup ]----------

defineProps<{
    items: BookListItemData[];
    help: HelpBookData | null;
}>();
</script>

<template>
    <div class="pb-4 @max-[860px]:pt-0">
        <div
            class="h-10 pt-1 text-small text-text-3 @max-[860px]:hidden!"
            :class="BOOK_COLUMNS"
            aria-hidden="true"
        >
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
        <template v-if="help">
            <div class="mx-4 my-2 border-t border-line @min-[860px]:mx-7" />
            <HelpBookLine :help="help" />
        </template>
    </div>
</template>
