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
// The page's own attributes, such as its data marker, go on the list.
defineOptions({ inheritAttrs: false });

const props = defineProps<{
    results: ListResultsData;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
    readerWidth?: "settings" | "unrestricted";
    /** The page's own props, handed to the component the page names for its slot. */
    pageProps?: Record<string, unknown>;
}>();
defineSlots<{ row?: (props: { item: ListPageItemData; selected: boolean }) => unknown }>();

// The form the chosen action opens; none while no dialog is open. It is kept whole, since a refusal sends the page
// back without the actions a context menu read.
const shownForm = shallowRef<CreationFormData | null>(null);
// The page's own dialog the chosen action opens; none while it is closed.
const shownDialog = shallowRef<Component | null>(null);
// Whether the open dialog's action lets an agent draft it from a sentence.
const isOpenDrafted = ref(false);
const dialogDraft = useProp<DialogDraftData | null>("dialogDraft");
const shownDraft = computed(() => dialogDraft.value.value ?? null);
// The actions of the record a context menu opened on, with the forms they open.
const recordActions = useProp<RecordActionsData | undefined>("recordActions");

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

/** The component of a dialog the page declares; an action that names any other is a mistake of the page. */
function dialogNamed(name: string | null): Component {
    const named = props.frame.dialogs.find((dialog) => dialog.name === name);

    if (named === undefined) throw UndeclaredDialog.named(name);

    return pageComponent(named.component);
}

// The parts of the layout the template draws, each by its own name.
const listSearch = computed(() => props.filters.search);
const searchWords = ref(listSearch.value?.words ?? "");
watch(
    () => listSearch.value?.words,
    (words) => (searchWords.value = words ?? ""),
);
const isSearched = computed(() => listSearch.value !== null && listSearch.value.words !== "");
const start = computed(() => props.frame.start);
const primary = computed(() => props.frame.actions.primary);
const FILTERING_ONLY = ["results", "filters"];
// The child page's component the backend names for the reader slot, drawn with the page's own props.
const slotComponent = computed(() => {
    const named = props.frame.slotComponent;

    return named === undefined ? null : pageComponent(named);
});
// The way back to the list, which its record shows itself while the list is hidden.
const back = computed(() => ({ href: props.filters.listHref, label: props.frame.title }));
// Whether a record or another page of its own fills the place beside the list.
const isReaderShown = computed(() => slotComponent.value !== null);
// A page whose record needs the width, such as an editor, hides the list while a record is open.
const isListHidden = computed(() => props.frame.isListHidden && isReaderShown.value);
const hasReader = computed(() => isReaderShown.value || start.value !== undefined);
/** Reads the list again with the words searched for, from its first page. */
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
