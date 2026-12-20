<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import LoadedList from "@components/list/LoadedList.vue";
import type { ListPageItemData, PageNoticeData } from "@generated/types/core";

/**
 * The panel beside a chat that lists the records of one domain it used, each opening in the panel.
 */

// ----------[ Setup ]----------

defineProps<{
    panel: { emptyNotice: PageNoticeData };
    items?: ListPageItemData[];
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <LoadedList v-slot="{ items: loaded }" :items="items" :empty="panel.emptyNotice">
        <template v-for="item in loaded" :key="item.key"><ListPageItem :item="item" /></template>
    </LoadedList>
</template>
