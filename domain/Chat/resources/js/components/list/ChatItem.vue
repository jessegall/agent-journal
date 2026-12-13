<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import TabCount from "@components/tabs/TabCount.vue";
import type { ChatListItemData } from "@generated/types/chat";

/**
 * One chat in the chats list: its label, and at its right end how many messages you have not read and a chevron to
 * open it. Whether it is selected falls through to the row.
 */

// ----------[ Setup ]----------

defineProps<{
    item: ChatListItemData;
}>();
</script>

<template>
    <ListPageItem :item="item">
        <template #trail>
            <span class="flex items-center gap-2 text-text-3">
                <template v-if="item.count !== null">
                    <TabCount :count="item.count" alert :aria-label="`${item.count}`" data-chat-item-count />
                </template>
                <Icon name="chevron" size="sm" data-chat-item-chevron />
            </span>
        </template>
    </ListPageItem>
</template>
