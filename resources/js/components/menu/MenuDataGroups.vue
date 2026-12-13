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

const props = withDefaults(
    defineProps<{
        menu: MenuData;
        drillsDown?: boolean;
    }>(),
    {
        drillsDown: false,
    },
);

const emit = defineEmits<{
    choose: [item: MenuItemData];
    drill: [item: MenuItemData];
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
            <MenuDataItem
                :item="item"
                :aligned="hasIcons"
                :drills-down="drillsDown"
                @choose="emit('choose', $event)"
                @drill="emit('drill', $event)"
            />
        </template>
    </template>
</template>
