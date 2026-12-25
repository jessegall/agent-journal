<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import type { ListFiltersData, ListFrameData, ListResultsData } from "@generated/types/core";
import type { BookListItemData, BookTypeData, HelpBookData } from "@generated/types/books";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import BookLines from "../../components/BookLines.vue";
import BookTypeCards from "../../components/BookTypeCards.vue";
import HelpBookLine from "../../components/HelpBookLine.vue";

/**
 * The books: the list page with its items in columns, and the help of the journal as the last of them. Without a book it
 * offers what a first one can start from.
 */

// ----------[ Types ]----------

type BookResults = ListResultsData & { items: BookListItemData[] };

// ----------[ Setup ]----------

const props = defineProps<{
    results: BookResults;
    frame: ListFrameData;
    filters: ListFiltersData;
    types: BookTypeData[];
    helpBook: HelpBookData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const isNarrowed = computed(
    () =>
        Boolean(props.filters.search?.words) ||
        props.filters.groups.some((group) => !group.choices[0].isCurrent) ||
        props.results.pager.currentPage < props.results.pager.lastPage,
);

const shownHelp = computed(() => (isNarrowed.value ? null : props.helpBook));

/** The books with the help among them, as both stand in the list. */
const counted = computed(() => ({ ...props.results, total: props.results.total + (shownHelp.value ? 1 : 0) }));
</script>

<template>
    <ListPageLayout :results="counted" :frame="frame" :filters="filters" :selected-key="null" data-books-page>
        <template #items>
            <BookLines :items="results.items" :help="shownHelp" />
        </template>
        <template #empty>
            <div class="flex flex-1 flex-col items-center justify-center px-4 py-10" data-no-books>
                <span class="grid size-8 place-items-center rounded-control bg-chip text-text-2">
                    <Icon name="books" :size="16" />
                </span>
                <p class="mt-3.5 mb-6.5 text-empty font-medium text-text">{{ frame.empty.title }}</p>
                <BookTypeCards :types="types" />
            </div>
            <HelpBookLine :help="helpBook" class="mb-4 flex-none" />
        </template>
    </ListPageLayout>
</template>
