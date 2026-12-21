<script setup lang="ts">
import { computed } from "vue";
import FavoriteButton from "@components/button/FavoriteButton.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import type { ChatListItemData } from "@generated/types/chat";
import UnreadBadge from "../display/UnreadBadge.vue";

/**
 * One chat in the chats list: its agent's mark, its label over what its agent does, how many messages you have not read,
 * and the star that makes it one of your favorites. Whether it is selected falls through to the item.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: ChatListItemData;
}>();

// ----------[ Computed ]----------

const agent = computed(() => props.item.agent);
</script>

<template>
    <ListPageItem :item="item">
        <template v-if="agent" #lead>
            <ListItemIcon><DriverMark :mark="agent.mark" :state="agent.status" /></ListItemIcon>
        </template>
        <template #trail>
            <UnreadBadge :count="item.count" />
        </template>
        <template #button>
            <FavoriteButton :is-favorite="item.isFavorite" :href="item.favoriteHref" :subject="item.label" />
        </template>
    </ListPageItem>
</template>
