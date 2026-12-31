<script setup lang="ts">
import FilterGroupItems from "@components/list/FilterGroupItems.vue";
import OwnerFilterItems from "@components/list/OwnerFilterItems.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import type { ListFiltersData } from "@/generated/types/core";

/**
 * The choices in a list's filter menu: the filters with their counts, then each group and the owners.
 */

// ----------[ Setup ]----------

defineProps<{
    filters: ListFiltersData;
}>();

const emit = defineEmits<{
    choose: [href: string];
}>();
</script>

<template>
    <template v-for="filter in filters.choices" :key="filter.label">
        <MenuItem radio :checked="filter.isCurrent" @click="emit('choose', filter.href)">
            {{ filter.label }}
            <template v-if="filter.count !== undefined" #trailing>
                <span class="tabular-nums" data-filter-count>{{ filter.count }}</span>
            </template>
        </MenuItem>
    </template>
    <template v-for="(group, index) in filters.groups" :key="group.title">
        <template v-if="index > 0 || filters.choices.length > 0">
            <MenuSeparator />
        </template>
        <FilterGroupItems :group="group" @choose="emit('choose', $event)" />
    </template>
    <template v-if="filters.owners">
        <template v-if="filters.choices.length > 0 || filters.groups.length > 0"><MenuSeparator /></template>
        <OwnerFilterItems :filter="filters.owners" @choose="emit('choose', $event)" />
    </template>
</template>
