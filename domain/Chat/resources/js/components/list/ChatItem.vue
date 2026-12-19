<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import type { ChatListItemData } from "@generated/types/chat";
import UnreadBadge from "../display/UnreadBadge.vue";

/**
 * One chat in the chats list: its label, and at its right end how many messages you have not read. Whether it is
 * selected falls through to the row.
 */

// ----------[ Setup ]----------

defineProps<{
    item: ChatListItemData;
}>();
</script>

<template>
    <ListPageItem :item="item">
        <template #trail>
            <UnreadBadge :count="item.count" />
        </template>
    </ListPageItem>
</template>
