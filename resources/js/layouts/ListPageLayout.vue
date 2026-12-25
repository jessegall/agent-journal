<script setup lang="ts">
import { pageComponent } from "@layouts/pageComponents";
import { computed, ref, shallowRef, watch, type Component } from "vue";
import ListReaderLayout from "@layouts/ListReaderLayout.vue";
import ListPager from "@components/list/ListPager.vue";
import ListPageEmpty from "@components/list/ListPageEmpty.vue";
import ListLanding from "@components/list/ListLanding.vue";
import ListPageHeader from "@components/layout/ListPageHeader.vue";
import ListPageNoMatch, { type ListNoMatch } from "@components/layout/ListPageNoMatch.vue";
import ListPageItems from "@components/layout/ListPageItems.vue";
import type {
    ListDetailData,
    ListFiltersData,
    ListFrameData,
    ListLandingData,
    ListPageItemData,
    ListResultsData,
    PageActionData,
} from "@/generated/types/core";
import { listPageMenu } from "@shared/listPageMenu";
import { provideActionScope } from "@shared/usePageActions";
import { useMenuTarget } from "@shared/useContextMenu";
import { addressOf, usePageVisit, usePageVisitAddress } from "@shared/usePageVisit";
import { isBeingDeleted } from "@shared/askedActions";
import { readPropsAt } from "@shared/partialReloads";
import Tabs from "@components/tabs/Tabs.vue";
import LoadingFade from "@components/feedback/LoadingFade.vue";
import { provideRecordNavigation, type RecordNavigation } from "@components/reader/recordNavigation";

/**
 * A list page drawn from the layout its page object sends: header, actions, filters, rows, empty state, pager and the
 * reader or the start panel beside the list, also while the list holds nothing at all. A layout built on it draws its
 * own items in `items`, its own empty state in `empty`, and adds header actions in `header-actions`.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    results: ListResultsData;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
    detail?: ListDetailData | null;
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
    empty?: () => unknown;
    "header-actions"?: () => unknown;
}>();

const FILTERING_ONLY = ["results", "filters"];
const PAGING_ONLY = ["results"];

// ----------[ State ]----------

const searchWords = ref(props.filters.search?.words ?? "");
const phoneTab = ref("reader");
/** The landing page as last sent: a page with a record open comes without it. */
const lastLanding = shallowRef(props.landing ?? null);

// ----------[ Composables ]----------

const isVisiting = usePageVisit();
const visitAddress = usePageVisitAddress();

const pageTarget = useMenuTarget(() => ({
    key: "page",
    subject: props.frame.menu?.subject ?? "",
    menu: listPageMenu(props.frame),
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

const slotComponent = computed(() => (props.detail ? pageComponent(props.detail.component) : null));

const back = computed(() => ({ href: props.filters.listHref, label: props.frame.title }));
/** Whether the reader closes at once: the visit goes back to the list alone, or its record is being deleted. */
const isClosingReader = computed(
    () =>
        (visitAddress.value !== null && visitAddress.value === addressOf(props.filters.listHref)) ||
        (props.selectedKey !== null && isBeingDeleted(props.selectedKey)),
);
const isReaderOpen = computed(() => slotComponent.value !== null && !isClosingReader.value);
/** Whether the reader is drawn: a closing one stays beside the list until a landing page can take its place. */
const isReaderShown = computed(
    () => isReaderOpen.value || (slotComponent.value !== null && lastLanding.value === null),
);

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
    if (!isReaderOpen.value) return "list";

    return phoneTabs.value.length > 0 && phoneTab.value === "list" ? "list" : "reader";
});

const topComponent = computed(() => (props.frame.topComponent ? pageComponent(props.frame.topComponent) : null));
const isListHidden = computed(() => Boolean(props.detail?.isListHidden) && isReaderOpen.value);
const isBlank = computed(() => props.results.isBlank && !isReaderShown.value);
const hasReader = computed(() => isReaderShown.value || (lastLanding.value !== null && !isBlank.value));
const emptyAction = computed(() => (hasReader.value ? undefined : primary.value));

// ----------[ Watchers ]----------

watch(
    () => props.landing,
    (landing) => (lastLanding.value = landing ?? (slotComponent.value ? lastLanding.value : null)),
);

watch(
    () => listSearch.value?.words,
    (words) => (searchWords.value = words ?? ""),
);

// ----------[ Lifecycle ]----------

provideActionScope(() => props.frame.forms);
provideRecordNavigation(recordNavigation);

// ----------[ Methods ]----------

function recordNavigation(): RecordNavigation {
    if (isListHidden.value) return { back: back.value };

    return { back: back.value, close: { href: props.filters.listHref } };
}

function clearNarrowing(): void {
    if (isSearched.value) return search("");

    readPropsAt(props.filters.clearHref, {}, { only: FILTERING_ONLY });
}

function search(words: string): void {
    const query = listSearch.value;

    if (query === null) return;

    const searched = words === "" ? {} : { [query.parameter]: words };

    readPropsAt(query.href, searched, { only: FILTERING_ONLY, preserveScroll: true });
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
                <template v-if="results.items.length > 0">
                    <slot name="items">
                        <ListPageItems
                            :frame="frame"
                            :results="results"
                            :selected-key="selectedKey"
                            :list-href="filters.listHref"
                        />
                    </slot>
                </template>
                <template v-else-if="noMatch">
                    <ListPageNoMatch :no-match="noMatch" @clear="clearNarrowing" />
                </template>
                <template v-else>
                    <slot name="empty">
                        <ListPageEmpty
                            :notice="frame.empty"
                            :action="emptyAction"
                            :ways="isBlank ? lastLanding?.ways : undefined"
                            :note="frame.note"
                            :centred="isBlank"
                        />
                    </slot>
                </template>
            </div>
        </template>
        <template v-if="results.pager.lastPage > 1" #footer>
            <ListPager v-bind="results.pager" :only="PAGING_ONLY" />
        </template>
        <template v-if="hasReader" #reader>
            <LoadingFade :loading="isVisiting">
                <template v-if="isReaderShown && slotComponent">
                    <component :is="slotComponent" v-bind="pageProps" />
                </template>
                <template v-else-if="lastLanding">
                    <ListLanding :landing="lastLanding" />
                </template>
            </LoadingFade>
        </template>
    </ListReaderLayout>
</template>
