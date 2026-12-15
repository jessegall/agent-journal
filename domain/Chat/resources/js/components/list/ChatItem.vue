<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import TabCount from "@components/tabs/TabCount.vue";
import type { ChatListItemData } from "@generated/types/chat";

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
        <template v-if="item.count !== null" #trail>
            <TabCount :count="item.count" alert :aria-label="`${item.count}`" data-chat-item-count />
        </template>
    </ListPageItem>
</template>
