<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { ListFiltersData, ListFrameData, ListResultsData } from "@generated/types/core";
import type { BookListItemData, BookTypeData } from "@generated/types/books";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import BookLines from "../../components/BookLines.vue";
import BookTypeCards from "../../components/BookTypeCards.vue";

/**
 * The books: the list page with its items in columns. Without a book it offers what a first one can start from.
 */

// ----------[ Types ]----------

type BookResults = ListResultsData & { items: BookListItemData[] };

// ----------[ Setup ]----------

defineProps<{
    results: BookResults;
    frame: ListFrameData;
    filters: ListFiltersData;
    types: BookTypeData[];
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="null" data-books-page>
        <template #items>
            <BookLines :items="results.items" />
        </template>
        <template #empty>
            <div class="flex flex-1 flex-col items-center justify-center px-4 py-10" data-no-books>
                <span class="grid size-8 place-items-center rounded-control bg-chip text-text-2">
                    <Icon name="books" :size="16" />
                </span>
                <p class="mt-3.5 mb-6.5 text-empty font-medium text-text">{{ frame.empty.title }}</p>
                <BookTypeCards :types="types" />
            </div>
        </template>
    </ListPageLayout>
</template>
