<script setup lang="ts">
import DriverIcon from "@components/icon/DriverIcon.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * The icon or picture at the start of a list page's row, with the state of the item on it.
 */

// ----------[ Setup ]----------

defineProps<{
    item: ListPageItemData;
}>();
</script>

<template>
    <ListItemIcon
        :name="item.icon!"
        :image="item.image"
        :state="item.iconStatus"
        :state-label="item.iconStatusLabel ?? undefined"
    >
        <template v-if="item.driverMark" #default>
            <DriverIcon :mark="item.driverMark" :size="16" />
        </template>
    </ListItemIcon>
</template>
