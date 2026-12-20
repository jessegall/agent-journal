<script setup lang="ts">
import { nextTick, ref, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SearchField from "@components/form/SearchField.vue";
import CreateButton from "@components/layout/CreateButton.vue";
import PagesButton from "@components/layout/PagesButton.vue";
import FilterMenu from "@components/list/FilterMenu.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type {
    ListFiltersData,
    ListFrameData,
    ListResultsData,
    ListSearchData,
    PageActionData,
} from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * The head of a list on one line: its name, how many it shows and the page's menu, then what waits to be done, search,
 * the filter and the way to a new record. Search opens a field in place of the name; Escape or the cross closes it.
 */

// ----------[ Setup ]----------

defineProps<{
    frame: ListFrameData;
    results: ListResultsData;
    listSearch: ListSearchData | null;
    filters: ListFiltersData;
    filteringOnly: string[];
    menuMark: string;
    pendingAction?: PageActionData | null;
}>();

const emit = defineEmits<{
    search: [words: string];
}>();

const searchWords = defineModel<string>("searchWords", { required: true });

// ----------[ State ]----------

const isSearching = ref(searchWords.value !== "");
const field = useTemplateRef<InstanceType<typeof SearchField>>("field");

// ----------[ Methods ]----------

async function openSearch(): Promise<void> {
    isSearching.value = true;
    await nextTick();
    field.value?.focus();
}

function closeSearch(): void {
    isSearching.value = false;

    if (searchWords.value === "") return;

    searchWords.value = "";
    emit("search", "");
}
</script>

<template>
    <header class="flex h-11 flex-none items-center gap-1 border-b border-line pr-2 pl-4" data-list-header>
        <PagesButton />
        <template v-if="isSearching && listSearch">
            <SearchField
                ref="field"
                v-model="searchWords"
                plain
                :label="listSearch.label"
                :search-delay="300"
                class="min-w-0 flex-1"
                data-list-search
                @search="emit('search', $event)"
                @keydown.esc="closeSearch"
            />
            <IconButton
                icon="close"
                size="lg"
                round
                :label="translate('core.frontend.list.page_header.close_search')"
                @click="closeSearch"
            />
        </template>
        <template v-else>
            <h1 class="truncate text-empty font-semibold text-text">{{ frame.title }}</h1>
            <span class="pl-1 text-field text-text-3 tabular-nums" data-list-count>{{ results.total }}</span>
            <template v-if="frame.menu">
                <ItemMenuButton icon="dots" :mark="menuMark" :subject="frame.title" :menu="frame.menu" round />
            </template>
            <span class="flex-1" />
            <template v-if="pendingAction">
                <PageActionButton :action="pendingAction" data-pending-action />
            </template>
            <slot name="actions" />
            <template v-if="listSearch">
                <IconButton icon="search" size="lg" round :label="listSearch.label" @click="openSearch" />
            </template>
        </template>
        <template v-if="filters.choices.length > 1 && !results.isBlank">
            <FilterMenu :filters="filters" :only="filteringOnly" />
        </template>
        <template v-if="frame.actions.primary">
            <CreateButton :action="frame.actions.primary" />
        </template>
    </header>
</template>
