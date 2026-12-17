<script setup lang="ts">
import { computed } from "vue";
import MenuDataItem from "@components/menu/MenuDataItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import { dayTime } from "@shared/format";
import type { MenuData, MenuItemData } from "@/generated/types/core";

/**
 * The groups of a menu the server sends, inside a Menu: the moment of its subject first when it has one, in the viewer's
 * own time, then the groups in their order, a line between two groups and no heading, the labels lined up when an item
 * has an icon.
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
const shownTime = computed(() => (props.menu.at ? dayTime(props.menu.at, new Date()) : null));
const hasIcons = computed(() => shownGroups.value.some((group) => group.items.some((item) => item.icon !== null)));
</script>

<template>
    <template v-if="shownTime">
        <p class="px-2.5 pt-1.5 pb-1 text-small text-text-3 tabular-nums" data-menu-time>{{ shownTime }}</p>
        <MenuSeparator />
    </template>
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
