<script setup lang="ts">
import { computed } from "vue";
import MenuDataItem from "@components/menu/MenuDataItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import { dayTime } from "@shared/format";
import type { MenuData, MenuItemData } from "@/generated/types/core";

/**
 * The groups of a menu the server sends, inside a Menu: the full text of its subject first when it has one, with where it
 * comes from and its moment, in the viewer's own time, then the groups in their order, with a line between two of them.
 * A slot with the key of a group stands before its items, and the slot end at the end of every link.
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
const about = computed(() => [props.menu.source, shownTime.value].filter(Boolean).join(" · "));
const hasIcons = computed(() => shownGroups.value.some((group) => group.items.some((item) => item.icon !== null)));
</script>

<template>
    <template v-if="menu.heading">
        <p class="px-2.5 pt-1.5 text-field text-text [overflow-wrap:anywhere]" data-menu-heading>{{ menu.heading }}</p>
    </template>
    <template v-if="about">
        <p class="px-2.5 pb-1 text-small text-text-3 tabular-nums" :class="{ 'pt-1.5': !menu.heading }" data-menu-time>
            {{ about }}
        </p>
        <MenuSeparator />
    </template>
    <template v-for="(group, position) in shownGroups" :key="group.key">
        <template v-if="position > 0">
            <MenuSeparator />
        </template>
        <slot :name="group.key" />
        <template v-for="item in group.items" :key="item.key">
            <MenuDataItem
                :item="item"
                :aligned="hasIcons"
                :drills-down="drillsDown"
                @choose="emit('choose', $event)"
                @drill="emit('drill', $event)"
            >
                <template v-if="$slots.end" #end><slot name="end" :item="item" /></template>
            </MenuDataItem>
        </template>
    </template>
</template>
