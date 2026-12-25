<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import type { TagListItemData } from "@generated/types/tags";

/**
 * A tag in the list of tags, with how many records it has at its end.
 */

// ----------[ Setup ]----------

defineProps<{
    item: TagListItemData;
}>();
</script>

<template>
    <ListPageItem :item="item">
        <template #trail>
            <span class="text-small text-text-3 tabular-nums" data-tag-count>{{ item.count }}</span>
        </template>
    </ListPageItem>
</template>
