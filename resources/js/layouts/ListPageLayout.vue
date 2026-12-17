<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, shallowRef, watch, type Component } from "vue";
import ListReaderLayout from "@layouts/ListReaderLayout.vue";
import PageFilters from "@components/list/PageFilters.vue";
import ListPageEmpty from "@components/list/ListPageEmpty.vue";
import ListLanding from "@components/list/ListLanding.vue";
import ListPageHeader from "@components/layout/ListPageHeader.vue";
import ListPageNoMatch from "@components/layout/ListPageNoMatch.vue";
import ListPageItems from "@components/layout/ListPageItems.vue";
import type {
    ListFiltersData,
    ListFrameData,
    ListLandingData,
    ListPageItemData,
    ListResultsData,
    PageActionData,
} from "@/generated/types/core";
import { offerPageDialogs, provideActionScope } from "@/composables/usePageActions";
import { useMenuTarget } from "@shared/useContextMenu";
import { usePageVisit } from "@shared/usePageVisit";
import Tabs from "@components/tabs/Tabs.vue";
import LoadingFade from "@components/feedback/LoadingFade.vue";
import { provideRecordNavigation, type RecordNavigation } from "@components/reader/recordNavigation";
import { pageComponent, UndeclaredDialog } from "./pageComponents";

/**
 * A list page drawn from the layout its page object sends: header, actions, filters, rows, empty state, pager and the
 * reader or the start panel beside the list, also while the list holds nothing at all. A layout built on it draws its
 * own items in `items` and adds header actions in `header-actions`.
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
    pageProps?: Record<string, unknown>;
    pendingAction?: PageActionData | null;
    landing?: ListLandingData | null;
    openedDialog?: string | null;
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
const phoneTab = ref("reader");

// ----------[ Composables ]----------

const isVisiting = usePageVisit();

const pageTarget = useMenuTarget(() => ({
    key: "page",
    subject: props.frame.menu?.subject ?? "",
    menu: props.frame.menu,
}));

// ----------[ Computed ]----------

const listSearch = computed(() => props.filters.search);
const shownSearch = computed(() => (props.results.isBlank ? null : listSearch.value));
const hasFilters = computed(() => props.filters.choices.length > 0 && !props.results.isBlank);
const isSearched = computed(() => listSearch.value !== null && listSearch.value.words !== "");
const primary = computed(() => props.frame.actions.primary);

const slotComponent = computed(() => {
    const named = props.frame.slotComponent;

    return named === undefined ? null : pageComponent(named);
});

const back = computed(() => ({ href: props.filters.listHref, label: props.frame.title }));
const isReaderShown = computed(() => slotComponent.value !== null);

const phoneTabs = computed(() => {
    const named = props.frame.phoneTabs;

    return named
        ? [
              { key: "reader", label: named.beside },
              { key: "list", label: named.list },
          ]
        : [];
});

const phoneShows = computed(() => {
    if (!isReaderShown.value) return "list";

    return phoneTabs.value.length > 0 && phoneTab.value === "list" ? "list" : "reader";
});

const topComponent = computed(() => (props.frame.topComponent ? pageComponent(props.frame.topComponent) : null));
const isListHidden = computed(() => props.frame.isListHidden && isReaderShown.value);
const isBlank = computed(() => props.results.isBlank && !isReaderShown.value);
const hasReader = computed(() => isReaderShown.value || (Boolean(props.landing) && !isBlank.value));
const emptyAction = computed(() => (hasReader.value ? undefined : primary.value));

// ----------[ Watchers ]----------

watch(
    () => listSearch.value?.words,
    (words) => (searchWords.value = words ?? ""),
);

watch(() => props.openedDialog, showOpenedDialog, { immediate: true });

// ----------[ Lifecycle ]----------

provideActionScope({ forms: () => props.frame.forms, openOther: openDialog });
offerPageDialogs({ declares: declaresDialog, open: openDialog });
provideRecordNavigation(recordNavigation);

// ----------[ Methods ]----------

function recordNavigation(): RecordNavigation {
    if (isListHidden.value) return { back: back.value };

    return { close: { href: props.filters.listHref } };
}

function openDialog(action: PageActionData): void {
    shownDialog.value = dialogNamed(action.dialog);
}

function declaresDialog(action: PageActionData): boolean {
    return props.frame.dialogs.some((dialog) => dialog.name === action.dialog);
}

function showOpenedDialog(name: string | null | undefined): void {
    if (name) shownDialog.value = dialogNamed(name);
}

function closeDialog(): void {
    shownDialog.value = null;

    if (props.openedDialog) router.visit(props.filters.listHref, { preserveScroll: true });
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
    <ListReaderLayout
        :narrow-shows="phoneShows"
        :back="phoneTabs.length > 0 ? undefined : back"
        :list-hidden="isListHidden"
        v-bind="$attrs"
        data-list-page
        :data-list-page-blank="results.isBlank || undefined"
    >
        <template v-if="!isListHidden && !isBlank" #top>
            <ListPageHeader
                v-model:search-words="searchWords"
                :frame="frame"
                :results="results"
                :list-search="shownSearch"
                :pending-action="pendingAction"
                :is-list-hidden-on-phone="phoneShows === 'reader'"
                @search="search"
            >
                <template v-if="$slots['header-actions']" #actions>
                    <slot name="header-actions" />
                </template>
            </ListPageHeader>
            <template v-if="phoneTabs.length > 0">
                <Tabs
                    v-model="phoneTab"
                    variant="even"
                    :has-panels="false"
                    :tabs="phoneTabs"
                    :label="frame.phoneTabs?.label"
                    class="flex-none @2xl:hidden"
                    data-phone-tabs
                />
            </template>
        </template>
        <template #list>
            <div class="flex min-h-full flex-col" :data-context-menu="frame.menu ? pageTarget.mark : undefined">
                <template v-if="hasFilters">
                    <PageFilters :filters="filters.choices" :only="FILTERING_ONLY" class="sticky top-0 z-10 bg-bg" />
                </template>
                <template v-if="topComponent">
                    <component :is="topComponent" v-bind="pageProps" />
                </template>
                <template v-if="results.items.length === 0 && isSearched && listSearch">
                    <ListPageNoMatch :list-search="listSearch" @search="search" />
                </template>
                <template v-else-if="results.items.length === 0">
                    <ListPageEmpty
                        :notice="frame.empty"
                        :action="emptyAction"
                        :ways="isBlank ? landing?.ways : undefined"
                        :note="frame.note"
                        :centred="isBlank"
                    />
                </template>
                <slot v-else name="items">
                    <ListPageItems
                        :frame="frame"
                        :results="results"
                        :selected-key="selectedKey"
                        :list-href="filters.listHref"
                    />
                </slot>
            </div>
        </template>
        <template v-if="hasReader" #reader>
            <LoadingFade :loading="isVisiting">
                <template v-if="slotComponent">
                    <component :is="slotComponent" v-bind="pageProps" />
                </template>
                <template v-else-if="landing">
                    <ListLanding :landing="landing" />
                </template>
            </LoadingFade>
        </template>
    </ListReaderLayout>
    <template v-if="shownDialog">
        <component :is="shownDialog.component" v-bind="{ ...pageProps, ...shownDialog.values }" @close="closeDialog" />
    </template>
</template>
