<script setup lang="ts">
import { router, useProp } from "@inertiajs/vue3";
import { computed, ref, shallowRef, watch, type Component } from "vue";
import CreationDialog from "@components/dialog/CreationDialog.vue";
import PageActionHost from "@components/dialog/PageActionHost.vue";
import ListReaderLayout from "@layouts/ListReaderLayout.vue";
import PageFilters from "@components/list/PageFilters.vue";
import ListPageEmpty from "@components/list/ListPageEmpty.vue";
import ReaderStart from "@components/reader/ReaderStart.vue";
import ListPageHeader from "@components/layout/ListPageHeader.vue";
import ListPageNoMatch from "@components/layout/ListPageNoMatch.vue";
import ListPageItems from "@components/layout/ListPageItems.vue";
import type {
    CreationFormData,
    ListFiltersData,
    ListFrameData,
    DialogDraftData,
    ListPageItemData,
    ListResultsData,
    PageActionData,
    RecordActionsData,
} from "@/generated/types/core";
import { pageComponent, UndeclaredDialog } from "./pageComponents";

/**
 * A list page, drawn from the layout its page object sends: header, actions, views, filters, rows (default or
 * the page's own row component), empty state, pager, and the reader beside the list. A creation form or a dialog its
 * frame declares opens when an action names it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    results: ListResultsData;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
    readerWidth?: "settings" | "unrestricted";
    pageProps?: Record<string, unknown>;
}>();

defineOptions({
    inheritAttrs: false,
});

defineSlots<{
    row?: (props: { item: ListPageItemData; selected: boolean }) => unknown;
}>();

const FILTERING_ONLY = ["results", "filters"];

// ----------[ State ]----------

const shownForm = shallowRef<CreationFormData | null>(null);
const shownDialog = shallowRef<Component | null>(null);
const isOpenDrafted = ref(false);
const searchWords = ref(props.filters.search?.words ?? "");

// ----------[ Composables ]----------

const dialogDraft = useProp<DialogDraftData | null>("dialogDraft");
const recordActions = useProp<RecordActionsData | undefined>("recordActions");

// ----------[ Computed ]----------

const shownDraft = computed(() => dialogDraft.value.value ?? null);
const listSearch = computed(() => props.filters.search);
const isSearched = computed(() => listSearch.value !== null && listSearch.value.words !== "");
const start = computed(() => props.frame.start);
const primary = computed(() => props.frame.actions.primary);

const slotComponent = computed(() => {
    const named = props.frame.slotComponent;

    return named === undefined ? null : pageComponent(named);
});

const back = computed(() => ({ href: props.filters.listHref, label: props.frame.title }));
const isReaderShown = computed(() => slotComponent.value !== null);
const isListHidden = computed(() => props.frame.isListHidden && isReaderShown.value);
const hasReader = computed(() => isReaderShown.value || start.value !== undefined);

// ----------[ Watchers ]----------

watch(
    () => listSearch.value?.words,
    (words) => (searchWords.value = words ?? ""),
);

// ----------[ Methods ]----------

function openDialog(action: PageActionData): void {
    const forms = [...props.frame.forms, ...(recordActions.value.value?.forms ?? [])];
    const named = forms.find((form) => form.dialog === action.dialog);

    if (named === undefined) {
        shownDialog.value = dialogNamed(action.dialog);

        return;
    }

    shownForm.value = named;
    isOpenDrafted.value = action.isDrafted;
}

function closeDialog(): void {
    shownDialog.value = null;
}

function dialogNamed(name: string | null): Component {
    const named = props.frame.dialogs.find((dialog) => dialog.name === name);

    if (named === undefined) throw UndeclaredDialog.named(name);

    return pageComponent(named.component);
}

function search(words: string): void {
    const query = listSearch.value;

    if (query === null) return;

    const searched = words === "" ? {} : { [query.parameter]: words };

    router.get(query.href, searched, {
        only: FILTERING_ONLY,
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}
</script>

<template>
    <PageActionHost @dialog="openDialog">
        <template v-if="results.isBlank && !isReaderShown">
            <div class="h-full" v-bind="$attrs" data-list-page data-list-page-blank>
                <ListPageEmpty class="h-full" :notice="frame.empty" :action="primary" />
            </div>
        </template>
        <template v-else>
            <ListReaderLayout
                :narrow-shows="isReaderShown ? 'reader' : 'list'"
                :back="back"
                :reader-width="readerWidth"
                :list-hidden="isListHidden"
                v-bind="$attrs"
                data-list-page
            >
                <template v-if="!isListHidden" #top>
                    <ListPageHeader
                        v-model:search-words="searchWords"
                        :frame="frame"
                        :results="results"
                        :list-search="listSearch"
                        @search="search"
                    />
                </template>
                <template #list>
                    <template v-if="filters.choices.length > 0">
                        <PageFilters
                            :filters="filters.choices"
                            :only="FILTERING_ONLY"
                            class="sticky top-0 z-10 bg-bg"
                        />
                    </template>
                    <template v-if="results.items.length === 0 && isSearched && listSearch">
                        <ListPageNoMatch :list-search="listSearch" @search="search" />
                    </template>
                    <template v-else-if="results.items.length === 0">
                        <ListPageEmpty :notice="frame.empty" :action="primary" />
                    </template>
                    <template v-else>
                        <ListPageItems :frame="frame" :results="results" :selected-key="selectedKey" />
                    </template>
                </template>
                <template v-if="hasReader" #reader>
                    <template v-if="slotComponent">
                        <component :is="slotComponent" v-bind="pageProps" :back="isListHidden ? back : undefined" />
                    </template>
                    <template v-else-if="start">
                        <ReaderStart v-bind="start" :action="primary" />
                    </template>
                </template>
            </ListReaderLayout>
        </template>
        <template v-if="shownForm">
            <CreationDialog
                :form="shownForm"
                :is-drafted="isOpenDrafted"
                :draft="shownDraft"
                @close="shownForm = null"
            />
        </template>
        <template v-if="shownDialog">
            <component :is="shownDialog" v-bind="pageProps" @close="closeDialog" />
        </template>
    </PageActionHost>
</template>
