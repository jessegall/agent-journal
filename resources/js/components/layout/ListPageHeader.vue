<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SearchField from "@components/form/SearchField.vue";
import CreateButton from "@components/layout/CreateButton.vue";
import PagesButton from "@components/layout/PagesButton.vue";
import PageBar from "@components/layout/PageBar.vue";
import FilterMenu from "@components/list/FilterMenu.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type {
    ListFiltersData,
    ListFrameData,
    ListResultsData,
    ListSearchData,
    PageActionData,
} from "@/generated/types/core";
import { listPageMenu } from "@shared/listPageMenu";
import { translate } from "@shared/translate";

/**
 * The head of a list on one line: its name, how many it shows and the page's menu, then what waits to be done, search,
 * the filter and the way to a new record. Search opens a field in place of the name; Escape or the cross closes it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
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

// ----------[ Computed ]----------

const menu = computed(() => listPageMenu(props.frame));

const hasFilterChoices = computed(
    () =>
        props.filters.choices.length > 1 ||
        props.filters.groups.some((group) => group.choices.length > 1) ||
        (props.filters.owners?.choices.length ?? 0) > 2,
);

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
    <PageBar class="gap-1 pr-2 pl-4" data-list-header>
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
            <CloseButton :label="translate('core.frontend.list.page_header.close_search')" @click="closeSearch" />
        </template>
        <template v-else>
            <h1 class="truncate text-empty font-semibold text-text">{{ frame.title }}</h1>
            <span class="pl-1 text-field text-text-3 tabular-nums" data-list-count>{{ results.total }}</span>
            <template v-if="menu">
                <ItemMenuButton :mark="menuMark" :subject="frame.title" :menu="menu" />
            </template>
            <span class="flex-1" />
            <template v-if="pendingAction">
                <PageActionButton
                    :action="pendingAction"
                    class="max-sm:min-w-20 max-sm:shrink-[99999]"
                    data-pending-action
                />
            </template>
            <slot name="actions" />
            <template v-if="listSearch">
                <IconButton icon="search" size="lg" round :label="listSearch.label" @click="openSearch" />
            </template>
        </template>
        <template v-if="hasFilterChoices && !results.isBlank">
            <FilterMenu :filters="filters" :only="filteringOnly" />
        </template>
        <template v-if="frame.actions.primary">
            <CreateButton :action="frame.actions.primary" />
        </template>
    </PageBar>
</template>
