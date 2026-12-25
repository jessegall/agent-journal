<script setup lang="ts">
import FilterChoiceItems from "@components/list/FilterChoiceItems.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { ListFilterGroupData } from "@/generated/types/core";

/**
 * The choices of one more property a list is limited by: under its title, or in a menu of their own when they can be
 * searched.
 */

// ----------[ Setup ]----------

defineProps<{
    group: ListFilterGroupData;
}>();

defineEmits<{
    choose: [href: string];
}>();
</script>

<template>
    <template v-if="group.searchHint">
        <FilterChoiceItems :group="group" :search-label="group.searchHint" @choose="$emit('choose', $event)" />
    </template>
    <template v-else>
        <MenuGroup :label="group.title">
            <template v-for="filter in group.choices" :key="filter.href">
                <MenuItem radio :checked="filter.isCurrent" @click="$emit('choose', filter.href)">
                    {{ filter.label }}
                </MenuItem>
            </template>
        </MenuGroup>
    </template>
</template>
