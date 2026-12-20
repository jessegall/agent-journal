<script setup lang="ts">
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemIcon from "@components/menu/MenuItemIcon.vue";
import type { CreationOptionData, Icon } from "@generated/types/core";

/**
 * One option of the project menu: its icon and its name. Attributes land on the item, such as whether it is chosen.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        option: CreationOptionData;
        fallbackIcon?: Icon;
    }>(),
    {
        fallbackIcon: "folder",
    },
);
</script>

<template>
    <MenuItem>
        <template #leading><MenuItemIcon :icon="option.icon ?? fallbackIcon" /></template>
        {{ option.label }}
    </MenuItem>
</template>
