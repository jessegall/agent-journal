<script setup lang="ts">
import { computed } from "vue";
import MenuDataItem from "@components/menu/MenuDataItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import type { MenuData, MenuItemData } from "@/generated/types/core";

/**
 * The groups of a menu the server sends, inside a Menu: in their order, a line between two groups and no heading, the
 * labels lined up when an item has an icon.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    menu: MenuData;
}>();

const emit = defineEmits<{
    choose: [item: MenuItemData];
}>();

// ----------[ Computed ]----------

const shownGroups = computed(() => props.menu.groups.filter((group) => group.items.length > 0));
const hasIcons = computed(() => shownGroups.value.some((group) => group.items.some((item) => item.icon !== null)));
</script>

<template>
    <template v-for="(group, position) in shownGroups" :key="group.key">
        <template v-if="position > 0">
            <MenuSeparator />
        </template>
        <template v-for="item in group.items" :key="item.key">
            <MenuDataItem :item="item" :aligned="hasIcons" @choose="emit('choose', $event)" />
        </template>
    </template>
</template>
