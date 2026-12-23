<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import type { ListPageItemData } from "@generated/types/core";

/** An automation's trigger, action, and state beside its chat's other automations. */

// ----------[ Setup ]----------

defineProps<{
    item: ListPageItemData;
    selected: boolean;
}>();
</script>

<template>
    <ListPageItem :item="item" :selected="selected">
        <template v-if="item.iconStatusLabel" #trail>
            <span
                class="text-meta whitespace-nowrap text-text-3"
                :class="{ 'text-tone-warn': item.iconStatus === 'waiting' }"
            >
                {{ item.iconStatusLabel }}
            </span>
        </template>
    </ListPageItem>
</template>
