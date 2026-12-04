<script setup lang="ts">
import type { LayoutMenuItemData, MenuRouteData } from "@shared/CoreTypes";
import Icon from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemLabel from "./MenuItemLabel.vue";

/**
 * One item of a record's menu: a page its route opens is a link, an action its route sends is a button.
 */
const props = defineProps<{ item: LayoutMenuItemData }>();

const emit = defineEmits<{ send: [route: MenuRouteData] }>();

const route = props.item.operation.type === "route" ? props.item.operation : null;
const pageHref = route?.method === "GET" ? route.href : undefined;

function choose(): void {
    if (route !== null && pageHref === undefined) {
        emit("send", route);
    }
}
</script>

<template>
    <MenuItem :href="pageHref" @click="choose">
        <template v-if="item.icon !== undefined" #leading>
            <Icon :name="item.icon" :size="14" />
        </template>
        <MenuItemLabel>{{ item.label }}</MenuItemLabel>
    </MenuItem>
</template>
