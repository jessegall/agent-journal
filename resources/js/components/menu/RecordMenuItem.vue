<script setup lang="ts">
import type { LayoutMenuItemData } from "@/generated/types/core";
import Icon from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemLabel from "@components/menu/MenuItemLabel.vue";

/**
 * One item of a record's menu: a page it opens is a link, an action it sends is a button.
 */
const props = defineProps<{ item: LayoutMenuItemData }>();

const emit = defineEmits<{ send: [item: LayoutMenuItemData] }>();

const isPage = props.item.method === "GET";

function choose(): void {
    if (!isPage) {
        emit("send", props.item);
    }
}
</script>

<template>
    <MenuItem :href="isPage ? item.href : undefined" @click="choose">
        <template v-if="item.icon !== undefined" #leading>
            <Icon :name="item.icon" :size="14" />
        </template>
        <MenuItemLabel>{{ item.label }}</MenuItemLabel>
    </MenuItem>
</template>
