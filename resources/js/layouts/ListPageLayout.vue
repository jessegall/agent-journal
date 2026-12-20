<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, shallowRef, watch, type Component } from "vue";
import ListReaderLayout from "@layouts/ListReaderLayout.vue";
import ListPager from "@components/list/ListPager.vue";
import ListPageEmpty from "@components/list/ListPageEmpty.vue";
import ListLanding from "@components/list/ListLanding.vue";
import ListPageHeader from "@components/layout/ListPageHeader.vue";
import ListPageNoMatch, { type ListNoMatch } from "@components/layout/ListPageNoMatch.vue";
import ListPageItems from "@components/layout/ListPageItems.vue";
import type {
    ListFiltersData,
    ListFrameData,
    ListLandingData,
    ListPageItemData,
    ListResultsData,
    PageActionData,
    PageDialogData,
} from "@/generated/types/core";
import { offerPageDialogs, provideActionScope } from "@shared/usePageActions";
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
const PAGING_ONLY = ["results"];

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
const isSearched = computed(() => listSearch.value !== null && listSearch.value.words !== "");
const primary = computed(() => props.frame.actions.primary);

const noMatch = computed<ListNoMatch | null>(() => {
    const { noneHere, removeLabel } = props.filters;

    if (isSearched.value && listSearch.value) {
        return { title: listSearch.value.noMatch, clearLabel: listSearch.value.clearLabel };
    }

    return noneHere ? { title: noneHere.title, text: noneHere.text, clearLabel: removeLabel } : null;
});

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

// ----------[ Lifecycle ]----------

provideActionScope({ forms: () => props.frame.forms, openOther: openDialog });
offerPageDialogs({ declares: declaresDialog, open: openDialog });
provideRecordNavigation(recordNavigation);

// ----------[ Methods ]----------

function recordNavigation(): RecordNavigation {
    if (isListHidden.value) return { back: back.value };

    return { back: back.value, close: { href: props.filters.listHref } };
}

function openDialog(action: PageActionData): void {
    shownDialog.value = shownDialogOf(action);
}

function declaresDialog(action: PageActionData): boolean {
    return dialogOf(action) !== undefined;
}

function closeDialog(): void {
    shownDialog.value = null;
}

function dialogOf(action: PageActionData): PageDialogData | undefined {
    return props.frame.dialogs.find(({ dialog }) => dialog.key === action.dialog?.key);
}

function shownDialogOf(action: PageActionData): ShownDialog {
    const declared = dialogOf(action);

    if (declared === undefined) throw UndeclaredDialog.openedBy(action);

    return { component: pageComponent(declared.component), values: declared.values };
}

function clearNarrowing(): void {
    if (isSearched.value) return search("");

    router.get(props.filters.choices[0].href, {}, { preserveState: true, replace: true, only: FILTERING_ONLY });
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
        :list-hidden="isListHidden"
        v-bind="$attrs"
        data-list-page
        :data-list-page-blank="results.isBlank || undefined"
    >
        <template v-if="phoneTabs.length > 0 && !isListHidden" #phone-tabs>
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
        <template #header>
            <ListPageHeader
                v-model:search-words="searchWords"
                :frame="frame"
                :results="results"
                :list-search="shownSearch"
                :filters="filters"
                :filtering-only="FILTERING_ONLY"
                :menu-mark="pageTarget.mark"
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
                <template v-if="topComponent">
                    <component :is="topComponent" v-bind="pageProps" />
                </template>
                <slot v-if="results.items.length > 0" name="items">
                    <ListPageItems
                        :frame="frame"
                        :results="results"
                        :selected-key="selectedKey"
                        :list-href="filters.listHref"
                    />
                </slot>
                <template v-else-if="noMatch">
                    <ListPageNoMatch :no-match="noMatch" @clear="clearNarrowing" />
                </template>
                <template v-else>
                    <ListPageEmpty
                        :notice="frame.empty"
                        :action="emptyAction"
                        :ways="isBlank ? landing?.ways : undefined"
                        :note="frame.note"
                        :centred="isBlank"
                    />
                </template>
            </div>
        </template>
        <template v-if="results.pager.lastPage > 1" #footer>
            <ListPager v-bind="results.pager" :only="PAGING_ONLY" />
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
