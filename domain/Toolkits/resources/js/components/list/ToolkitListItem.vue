<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import ToolkitListMark from "./ToolkitListMark.vue";
import type { ToolkitEntryListItemData } from "@/generated/types/toolkits";

/**
 * A toolkit or a tool in its tab, with in how many images or toolkits it is at the end of its row.
 */

// ----------[ Setup ]----------

defineProps<{
    item: ToolkitEntryListItemData;
    selected?: boolean;
}>();
</script>

<template>
    <ListPageItem v-bind="$props">
        <template #trail>
            <ToolkitListMark :item="item" />
        </template>
    </ListPageItem>
</template>
