<script setup lang="ts" generic="T">
import { setLayoutProps } from "@inertiajs/vue3";
import { computed, useSlots } from "vue";
import EmptyState from "@/components/library/EmptyState.vue";
import ListPageRow from "@/components/library/ListPageRow.vue";
import ListReaderLayout from "@/components/library/ListReaderLayout.vue";
import HeaderActions from "@/components/library/HeaderActions.vue";
import PageHeader from "@/components/library/PageHeader.vue";
import ReaderStart from "@/components/library/ReaderStart.vue";
import ListPager from "@/components/library/ListPager.vue";
import Button from "@/components/library/Button.vue";
import ListSearch from "@/components/library/ListSearch.vue";
import PageFilters from "@/components/library/PageFilters.vue";
import PageViews from "@/components/library/PageViews.vue";
import type {
    ListPageItem,
    ListPagePager,
    ListPageSearch,
    PageAction,
    PageActionSet,
    PageFilter,
    PageNotice,
    PageView,
} from "@/components/library/listPage";

/**
 * A list page, configured: its header with the title, the count and the actions, its items drawn as a list of rows,
 * its empty state, and the reader beside the list. A page passes its items, what a row shows of each, and its
 * actions; each part has a slot whose default draws that configuration, so a page draws its own actions, row or list
 * only where it must. A page with a reader start or a reader shows the list beside the reader; one without shows the
 * list alone. The content has no padding of the page's.
 */
const props = withDefaults(
    defineProps<{
        title: string;
        items: T[];
        rowOf: (item: T) => ListPageItem;
        selectedKey?: string | null;
        listHref?: string;
        isReaderShown?: boolean;
        actions?: PageActionSet;
        pager?: ListPagePager | null;
        views?: PageView[];
        filters?: PageFilter[];
        search?: ListPageSearch | null;
        more?: PageAction | null;
        // The words the list is narrowed to by a search outside the page, offered to clear when nothing matches.
        matching?: ListPageSearch | null;
        // How many there are in all, when the list shows only some of them.
        total?: number | null;
        note?: string | null;
        empty: PageNotice;
        start?: PageNotice;
    }>(),
    { selectedKey: null, listHref: "", isReaderShown: false, actions: () => ({}), pager: null, start: undefined, views: () => [], filters: () => [], search: null, note: null, more: null, matching: null, total: null },
);

defineSlots<{
    actions?: (scope: { actions: PageActionSet }) => unknown;
    list?: (scope: { items: T[] }) => unknown;
    item?: (scope: { item: T; row: ListPageItem; selected: boolean }) => unknown;
    reader?: () => unknown;
}>();

setLayoutProps({ title: props.title });

const slots = useSlots();
const narrowing = computed(() => props.search ?? props.matching);
const isSearched = computed(() => (narrowing.value?.words ?? "").trim() !== "");
const hasReader = computed(() => props.start !== undefined || slots.reader !== undefined);

function isSelected(item: T): boolean {
    return props.selectedKey !== null && props.rowOf(item).key === props.selectedKey;
}
</script>

<template>
    <ListReaderLayout :narrow-shows="isReaderShown ? 'reader' : 'list'" :back="{ href: listHref, label: title }"
        data-list-page>
        <template #top>
            <PageHeader :title="title" :count="total ?? items.length">
                <template #actions>
                    <template v-if="search">
                        <ListSearch :label="search.label" :words="search.words" @search="search.run" />
                    </template>
                    <slot name="actions" :actions="actions"><HeaderActions :actions="actions" /></slot>
                </template>
            </PageHeader>
            <template v-if="views.length > 0"><PageViews :views="views" /></template>
            <template v-if="filters.length > 0"><PageFilters :filters="filters" /></template>
        </template>
        <template #list>
            <slot name="list" :items="items">
                <template v-if="items.length === 0 && isSearched">
                    <EmptyState :title="`Nothing matches &quot;${narrowing?.words}&quot;.`" data-list-page-no-match>
                        <Button size="small" @click="narrowing?.run(null)">Clear search</Button>
                    </EmptyState>
                </template>
                <template v-else-if="items.length === 0">
                    <EmptyState :icon="empty.icon" :title="empty.title" :text="empty.text" data-list-page-empty>
                        <template v-if="actions.primary"><HeaderActions :actions="{ primary: actions.primary }" /></template>
                    </EmptyState>
                </template>
                <template v-else>
                    <template v-if="note"><p class="px-4 py-2 text-small text-text-3" data-list-page-note>{{ note }}</p></template>
                    <ul role="list" data-list-page-items>
                        <template v-for="item in items" :key="rowOf(item).key">
                            <li>
                                <slot name="item" :item="item" :row="rowOf(item)" :selected="isSelected(item)">
                                    <ListPageRow :item="rowOf(item)" :selected="isSelected(item)" />
                                </slot>
                            </li>
                        </template>
                    </ul>
                    <template v-if="pager">
                        <ListPager :page="pager.page" :last-page="pager.lastPage" :parameter="pager.parameter" />
                    </template>
                    <template v-if="more">
                        <div class="px-4 py-3">
                            <Button size="small" data-list-page-more @click="more.run?.()">{{ more.label }}</Button>
                        </div>
                    </template>
                </template>
            </slot>
        </template>
        <template v-if="hasReader" #reader>
            <slot name="reader">
                <template v-if="start">
                    <ReaderStart :icon="start.icon" :title="start.title" :text="start.text">
                        <template v-if="actions.primary"><HeaderActions :actions="{ primary: actions.primary }" /></template>
                    </ReaderStart>
                </template>
            </slot>
        </template>
    </ListReaderLayout>
</template>
