<script setup lang="ts">
import { vAutoAnimate } from "@formkit/auto-animate/vue";
import { LIST_MOTION } from "@shared/listMotion";
import { computed, type Component } from "vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { ListFrameData, ListPageItemData, ListResultsData } from "@/generated/types/core";

/**
 * The items of a list page, with its note above them, each drawn by the layout's row, the
 * page's own or the default one. The chosen item leads back to the list, so clicking it again closes it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    frame: ListFrameData;
    results: ListResultsData;
    selectedKey: string | null;
    listHref: string;
    rowComponent?: Component;
}>();

// ----------[ Computed ]----------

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
</script>

<template>
    <template v-if="frame.note">
        <p class="px-4 py-2 text-small text-text-3" data-list-page-note>{{ frame.note }}</p>
    </template>
    <ul v-auto-animate="LIST_MOTION" role="list" class="flex flex-col gap-0.5" data-list-page-items>
        <template v-for="row in results.items" :key="row.key">
            <li class="mx-2 first:mt-2 last:mb-2">
                <component :is="itemComponent" :item="shownItemOf(row)" :selected="row.key === selectedKey" />
            </li>
        </template>
    </ul>
</template>
