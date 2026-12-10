<script setup lang="ts">
import { computed, ref, useSlots, watch } from "vue";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import ListPager from "@components/list/ListPager.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import ListReaderLayout from "@layouts/ListReaderLayout.vue";
import SearchField from "@components/form/SearchField.vue";
import PageFilters from "@components/list/PageFilters.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import PageViews from "@components/list/PageViews.vue";
import ReaderStart from "@components/reader/ReaderStart.vue";
import { useListQuery } from "@/composables/useListQuery";
import CreationDialog from "@components/dialog/CreationDialog.vue";
import type { CreationDialogHandle } from "@/components/creation/guidedCreation";
import type {
    ListFiltersData,
    ListFrameData,
    ListPageItemData,
    ListResultsData,
    PageActionData,
} from "@/generated/types/core";
import { pageComponent } from "./pageComponents";

/**
 * A list page, drawn from the layout its page object sends: header, search, actions, views, filters, rows (default or
 * the page's own row component), empty state, pager, and the reader beside the list. A page fills only its reader,
 * and opens the dialog an action names.
 */
// The page's own attributes, such as its data marker, go on the list, not on the creation dialogs beside it.
defineOptions({ inheritAttrs: false });

const props = defineProps<{
    results: ListResultsData;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
    isReaderShown?: boolean;
    readerWidth?: "settings" | "unrestricted";
    /** The page's own props, handed to the component the page names for its slot. */
    pageProps?: Record<string, unknown>;
}>();
const emit = defineEmits<{ dialog: [action: PageActionData] }>();

defineSlots<{ reader?: () => unknown; row?: (props: { item: ListPageItemData; selected: boolean }) => unknown }>();

const slots = useSlots();
const { visit } = useListQuery();


// The parts of the layout the template draws, each by its own name.
const listSearch = computed(() => props.filters.search);
const searchWords = ref(listSearch.value?.words ?? "");
watch(() => listSearch.value?.words, (words) => (searchWords.value = words ?? ""));
const itemGroups = computed(() => {
    const groups = new Map<string | undefined, ListPageItemData[]>();

    for (const item of props.results.items) {
        const items = groups.get(item.groupLabel) ?? [];
        items.push(item);
        groups.set(item.groupLabel, items);
    }

    return [...groups];
});
const pager = computed(() => props.results.pager);
const start = computed(() => props.frame.start);
const primary = computed(() => props.frame.actions.primary);
// Paging and filtering read only what they change; the frame and the selected row stay as they are.
const PAGING_ONLY = ["results"];
const FILTERING_ONLY = ["results", "filters"];

const itemComponent = computed(() => {
    const named = props.frame.itemComponent;

    return named === undefined ? ListPageItem : pageComponent(named);
});
const isSearched = computed(() => (listSearch.value?.words ?? "").trim() !== "");
// The child page's component the backend names for the reader slot, drawn with the page's own props.
const slotComponent = computed(() => {
    const named = props.frame.slotComponent;

    return named === undefined ? null : pageComponent(named);
});
// Slots are not reactive, so whether the page fills the reader is asked on each render.
function hasReader(): boolean {
    return slotComponent.value !== null || start.value !== undefined || slots.reader !== undefined;
}
/**
 * The empty state's one call to action: the primary action alone, as a single button without its options, led by a
 * plus when the action brings no icon of its own.
 */
const primaryOnly = computed(() => ({ primary: callToAction(primary.value), secondary: [], menu: [], menuLabel: "" }));

function callToAction(action: PageActionData | null | undefined): PageActionData | undefined {
    return action ? { ...action, icon: action.icon ?? "plus", options: [], optionsLabel: null } : undefined;
}

const forms = ref<Record<string, CreationDialogHandle | null>>({});

/**
 * Opens the creation form an action names, filled in by hand or drafted by an agent; an action naming a dialog the
 * layout does not hold is handed to the page.
 */
function openDialog(action: PageActionData): void {
    const form = action.dialog === null ? undefined : forms.value[action.dialog];

    if (form === undefined || form === null) emit("dialog", action);
    else if (action.isDrafted) form.startGuided();
    else form.open();
}

/** Reads the list again with the words searched for, clearing the page and what a new search clears. */
function search(words: string | null): void {
    const query = listSearch.value;

    if (query === undefined) return;

    const cleared = Object.fromEntries(query.clears.map((parameter) => [parameter, null]));
    visit({ ...cleared, [query.parameter]: words }, FILTERING_ONLY);
}
</script>

<template>
    <template v-if="results.isBlank && !isReaderShown">
        <div class="relative h-full" v-bind="$attrs" data-list-page data-list-page-blank>
            <EmptyState v-bind="frame.empty" fill data-list-page-empty>
                <template v-if="primary">
                    <HeaderActions :actions="primaryOnly" is-call-to-action @dialog="openDialog" />
                </template>
            </EmptyState>
        </div>
    </template>
    <template v-else>
    <ListReaderLayout :narrow-shows="isReaderShown ? 'reader' : 'list'" :back="{ href: filters.listHref, label: frame.title }"
        :reader-width="readerWidth" v-bind="$attrs" data-list-page>
        <template #top>
            <PageHeader :title="frame.title" :count="results.total">
                <template #actions>
                    <template v-if="listSearch?.label">
                        <SearchField
                            v-model="searchWords"
                            inset
                            :label="listSearch.label"
                            :search-delay="300"
                            class="w-50"
                            data-list-search
                            @search="search"
                        />
                    </template>
                    <HeaderActions :actions="frame.actions" @dialog="openDialog" />
                </template>
            </PageHeader>
            <template v-if="frame.views.length > 0"><PageViews :views="frame.views" /></template>
        </template>
        <template #list>
            <!-- The filters belong to the list: they stay above its rows and never push the reader beside it down. -->
            <template v-if="filters.choices.length > 0">
                <PageFilters :filters="filters.choices" :only="FILTERING_ONLY" class="sticky top-0 z-10 bg-bg" />
            </template>
            <template v-if="results.items.length === 0 && isSearched && listSearch">
                <EmptyState :title="listSearch.noMatch" data-list-page-no-match>
                    <Button size="small" @click="search(null)">{{ listSearch.clearLabel }}</Button>
                </EmptyState>
            </template>
            <template v-else-if="results.items.length === 0">
                <EmptyState v-bind="frame.empty" data-list-page-empty>
                    <template v-if="primary">
                        <HeaderActions :actions="primaryOnly" is-call-to-action @dialog="openDialog" />
                    </template>
                </EmptyState>
            </template>
            <template v-else>
                <template v-if="frame.note">
                    <p class="px-4 py-2 text-small text-text-3" data-list-page-note>{{ frame.note }}</p>
                </template>
                <template v-for="[label, rows] in itemGroups" :key="label">
                    <template v-if="label">
                        <GroupLabel class="px-3 pt-3 pb-1">{{ label }}</GroupLabel>
                    </template>
                    <ul role="list" data-list-page-items>
                        <template v-for="row in rows" :key="row.key">
                            <li>
                                <slot name="row" :item="row" :selected="row.key === selectedKey">
                                    <component :is="itemComponent" :item="row" :selected="row.key === selectedKey" />
                                </slot>
                            </li>
                        </template>
                    </ul>
                </template>
                <template v-if="pager.lastPage > 1">
                    <ListPager v-bind="pager" :only="PAGING_ONLY" />
                </template>
            </template>
        </template>
        <template v-if="hasReader()" #reader>
            <slot name="reader">
                <template v-if="slotComponent">
                    <component :is="slotComponent" v-bind="pageProps" />
                </template>
                <template v-else-if="start">
                    <ReaderStart v-bind="start">
                        <template v-if="primary">
                            <HeaderActions :actions="primaryOnly" is-call-to-action @dialog="openDialog" />
                        </template>
                    </ReaderStart>
                </template>
            </slot>
        </template>
    </ListReaderLayout>
    </template>
    <template v-for="form in frame.forms" :key="form.name">
        <CreationDialog :ref="(dialog) => (forms[form.name] = dialog as CreationDialogHandle | null)" :form="form" />
    </template>
</template>
