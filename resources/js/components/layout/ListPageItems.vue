<script setup lang="ts">
import { computed, type Component } from "vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import { pageComponent } from "@layouts/pageComponents";
import ListPager from "@components/list/ListPager.vue";
import type { ListFrameData, ListPageItemData, ListResultsData } from "@/generated/types/core";

/**
 * The items of a list page, with its note above them and its pager under them, each drawn by the layout's row, the
 * page's own or the default one, and under a heading where a section of the list begins. The chosen item leads back to the list, so clicking it again closes it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    frame: ListFrameData;
    results: ListResultsData;
    selectedKey: string | null;
    listHref: string;
    rowComponent?: Component;
}>();

const PAGING_ONLY = ["results"];

// ----------[ Computed ]----------

const pager = computed(() => props.results.pager);

const itemComponent = computed(() => {
    const named = props.frame.itemComponent;

    if (props.rowComponent) return props.rowComponent;

    return named === undefined ? ListPageItem : pageComponent(named);
});

// ----------[ Methods ]----------

function shownItemOf(item: ListPageItemData): ListPageItemData {
    if (item.key !== props.selectedKey || item.href === null) return item;

    return { ...item, href: props.listHref };
}

function headingAt(index: number): string | null {
    const section = props.results.items[index]?.section ?? null;
    const before = props.results.items[index - 1]?.section ?? null;

    return section === before ? null : section;
}
</script>

<template>
    <template v-if="frame.note">
        <p class="px-4 py-2 text-small text-text-3" data-list-page-note>{{ frame.note }}</p>
    </template>
    <ul role="list" data-list-page-items>
        <template v-for="(row, index) in results.items" :key="row.key">
            <template v-if="headingAt(index)">
                <li class="border-b border-line px-4 pt-5 pb-2" data-list-section>
                    <GroupLabel>{{ headingAt(index) }}</GroupLabel>
                </li>
            </template>
            <li>
                <component :is="itemComponent" :item="shownItemOf(row)" :selected="row.key === selectedKey" />
            </li>
        </template>
    </ul>
    <template v-if="pager.lastPage > 1">
        <ListPager v-bind="pager" :only="PAGING_ONLY" />
    </template>
</template>
