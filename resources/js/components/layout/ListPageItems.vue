<script setup lang="ts">
import { computed } from "vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import { pageComponent } from "@layouts/pageComponents";
import ListPager from "@components/list/ListPager.vue";
import ContextMenu from "@components/menu/ContextMenu.vue";
import type { ListFrameData, ListResultsData } from "@/generated/types/core";

/**
 * The items of a list page, with its note above them and its pager under them.
 */
const props = defineProps<{ frame: ListFrameData; results: ListResultsData; selectedKey: string | null }>();

// Paging and filtering read only what they change; the frame and the selected row stay as they are.
const PAGING_ONLY = ["results"];

const pager = computed(() => props.results.pager);

const itemComponent = computed(() => {
    const named = props.frame.itemComponent;

    return named === undefined ? ListPageItem : pageComponent(named);
});
</script>

<template>
    <template v-if="frame.note">
        <p class="px-4 py-2 text-small text-text-3" data-list-page-note>{{ frame.note }}</p>
    </template>
    <ul role="list" data-list-page-items>
        <template v-for="row in results.items" :key="row.key">
            <li>
                <component :is="itemComponent" :item="row" :selected="row.key === selectedKey" />
            </li>
        </template>
    </ul>
    <template v-if="pager.lastPage > 1">
        <ListPager v-bind="pager" :only="PAGING_ONLY" />
    </template>
    <ContextMenu />
</template>
