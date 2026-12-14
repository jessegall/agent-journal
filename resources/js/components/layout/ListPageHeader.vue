<script setup lang="ts">
import PageHeader from "@components/reader/PageHeader.vue";
import SearchField from "@components/form/SearchField.vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import PageViews from "@components/list/PageViews.vue";
import type { ListFrameData, ListResultsData, ListSearchData } from "@/generated/types/core";

/**
 * The head of a list page: its title, its search, its actions, what the page adds beside them, and its views.
 */

// ----------[ Setup ]----------

defineProps<{
    frame: ListFrameData;
    results: ListResultsData;
    listSearch: ListSearchData | null;
}>();

const emit = defineEmits<{
    search: [words: string];
}>();

const searchWords = defineModel<string>("searchWords", { required: true });
</script>

<template>
    <PageHeader :title="frame.title" :count="results.total">
        <template #actions>
            <template v-if="listSearch">
                <SearchField
                    v-model="searchWords"
                    inset
                    :label="listSearch.label"
                    :search-delay="300"
                    class="w-50"
                    data-list-search
                    @search="emit('search', $event)"
                />
            </template>
            <HeaderActions :actions="frame.actions" />
            <slot name="actions" />
        </template>
    </PageHeader>
    <template v-if="frame.views.length > 0"><PageViews :views="frame.views" /></template>
</template>
