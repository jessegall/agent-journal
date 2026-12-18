<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import SearchField from "@components/form/SearchField.vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import PageViews from "@components/layout/PageViews.vue";
import type { ListFrameData, ListResultsData, ListSearchData, PageActionData } from "@/generated/types/core";

/**
 * The head of a list page: its title, its search, its actions, what the page adds beside them, and its views.
 */

// ----------[ Setup ]----------

defineProps<{
    frame: ListFrameData;
    results: ListResultsData;
    listSearch: ListSearchData | null;
    pendingAction?: PageActionData | null;
    isListHiddenOnPhone?: boolean;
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
                    class="w-50 @max-2xl:w-32"
                    :class="{ '@max-2xl:hidden': isListHiddenOnPhone }"
                    data-list-search
                    @search="emit('search', $event)"
                />
            </template>
            <template v-if="pendingAction">
                <PageActionButton :action="pendingAction" data-pending-action />
            </template>
            <HeaderActions :actions="frame.actions" />
            <slot name="actions" />
        </template>
    </PageHeader>
    <template v-if="frame.views.length > 0"><PageViews :views="frame.views" /></template>
</template>
