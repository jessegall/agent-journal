<script setup lang="ts">
import ListPager from "@components/list/ListPager.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { ListPagePagerData } from "@generated/types/core";

/**
 * One page of files in the view the viewer chose: the tiles it is given with their pager, or the list.
 */

// ----------[ Setup ]----------

defineProps<{
    pager: ListPagePagerData;
    view: "grid" | "list";
}>();

const PAGING_ONLY = ["results"];
</script>

<template>
    <SwitchCase :value="view">
        <template #grid>
            <slot name="tiles" />
            <template v-if="pager.lastPage > 1">
                <ListPager v-bind="pager" :only="PAGING_ONLY" />
            </template>
        </template>
        <template #list>
            <slot name="items" />
        </template>
    </SwitchCase>
</template>
