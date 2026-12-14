<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, shallowRef, watch, type Component } from "vue";
import ListReaderLayout from "@layouts/ListReaderLayout.vue";
import PageFilters from "@components/list/PageFilters.vue";
import ListPageEmpty from "@components/list/ListPageEmpty.vue";
import ReaderStart from "@components/reader/ReaderStart.vue";
import ListPageHeader from "@components/layout/ListPageHeader.vue";
import ListPageNoMatch from "@components/layout/ListPageNoMatch.vue";
import ListPageItems from "@components/layout/ListPageItems.vue";
import type {
    ListFiltersData,
    ListFrameData,
    ListPageItemData,
    ListResultsData,
    PageActionData,
} from "@/generated/types/core";
import { offerPageDialogs, provideActionScope } from "@/composables/usePageActions";
import { useMenuTarget } from "@shared/useContextMenu";
import { pageComponent, UndeclaredDialog } from "./pageComponents";

/**
 * A list page drawn from the layout its page object sends: header, actions, filters, rows, empty state, pager and the
 * reader beside the list. A layout built on it draws its own items in `items` and adds header actions in
 * `header-actions`.
 */

// ----------[ Types ]----------

type ShownDialog = {
    component: Component;
    values: Record<string, string>;
};

// ----------[ Setup ]----------

const props = defineProps<{
    results: ListResultsData;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
    readerWidth?: "settings" | "unrestricted";
    listWidth?: number;
    pageProps?: Record<string, unknown>;
    pendingAction?: PageActionData | null;
}>();

defineOptions({
    inheritAttrs: false,
});

defineSlots<{
    row?: (props: { item: ListPageItemData; selected: boolean }) => unknown;
    items?: () => unknown;
    "header-actions"?: () => unknown;
}>();

const FILTERING_ONLY = ["results", "filters"];

// ----------[ State ]----------

const shownDialog = shallowRef<ShownDialog | null>(null);
const searchWords = ref(props.filters.search?.words ?? "");

// ----------[ Composables ]----------

const pageTarget = useMenuTarget(() => ({
    key: "page",
    subject: props.frame.menu?.subject ?? "",
    menu: props.frame.menu,
}));

// ----------[ Computed ]----------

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
const topComponent = computed(() => (props.frame.topComponent ? pageComponent(props.frame.topComponent) : null));
const isListHidden = computed(() => props.frame.isListHidden && isReaderShown.value);
const hasReader = computed(() => isReaderShown.value || start.value !== undefined);

// ----------[ Watchers ]----------

watch(
    () => listSearch.value?.words,
    (words) => (searchWords.value = words ?? ""),
);

// ----------[ Lifecycle ]----------

provideActionScope({ forms: () => props.frame.forms, openOther: openDialog });
offerPageDialogs({ declares: declaresDialog, open: openDialog });

// ----------[ Methods ]----------

function openDialog(action: PageActionData): void {
    shownDialog.value = dialogNamed(action.dialog);
}

function declaresDialog(action: PageActionData): boolean {
    return props.frame.dialogs.some((dialog) => dialog.name === action.dialog);
}

function closeDialog(): void {
    shownDialog.value = null;
}

function dialogNamed(name: string | null): ShownDialog {
    const named = props.frame.dialogs.find((dialog) => dialog.name === name);

    if (named === undefined) throw UndeclaredDialog.named(name);

    return { component: pageComponent(named.component), values: named.values };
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
    <template v-if="results.isBlank && !isReaderShown">
        <div
            class="h-full"
            v-bind="$attrs"
            :data-context-menu="frame.menu ? pageTarget.mark : undefined"
            data-list-page
            data-list-page-blank
        >
            <ListPageEmpty class="h-full" :notice="frame.empty" :action="primary" :note="frame.note" />
        </div>
    </template>
    <template v-else>
        <ListReaderLayout
            :narrow-shows="isReaderShown ? 'reader' : 'list'"
            :back="back"
            :reader-width="readerWidth"
            :list-width="listWidth"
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
                    :pending-action="pendingAction"
                    @search="search"
                >
                    <template v-if="$slots['header-actions']" #actions>
                        <slot name="header-actions" />
                    </template>
                </ListPageHeader>
            </template>
            <template #list>
                <div class="flex min-h-full flex-col" :data-context-menu="frame.menu ? pageTarget.mark : undefined">
                    <template v-if="filters.choices.length > 0">
                        <PageFilters
                            :filters="filters.choices"
                            :only="FILTERING_ONLY"
                            class="sticky top-0 z-10 bg-bg"
                        />
                    </template>
                    <template v-if="topComponent">
                        <component :is="topComponent" v-bind="pageProps" />
                    </template>
                    <template v-if="results.items.length === 0 && isSearched && listSearch">
                        <ListPageNoMatch :list-search="listSearch" @search="search" />
                    </template>
                    <template v-else-if="results.items.length === 0">
                        <ListPageEmpty :notice="frame.empty" :action="primary" :note="frame.note" />
                    </template>
                    <slot v-else name="items">
                        <ListPageItems :frame="frame" :results="results" :selected-key="selectedKey" />
                    </slot>
                </div>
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
    <template v-if="shownDialog">
        <component :is="shownDialog.component" v-bind="{ ...pageProps, ...shownDialog.values }" @close="closeDialog" />
    </template>
</template>
