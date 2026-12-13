<script setup lang="ts">
import { ref, useTemplateRef } from "vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuDataItem from "@components/menu/MenuDataItem.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemIcon from "@components/menu/MenuItemIcon.vue";
import type { MenuItemData } from "@/generated/types/core";

/**
 * An item of a menu with choices: a chevron that opens its choices in a menu beside it on a click, Enter or the right
 * arrow; the left arrow and Escape go back to the item.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: MenuItemData;
    aligned: boolean;
}>();

const emit = defineEmits<{
    choose: [item: MenuItemData];
}>();

// ----------[ State ]----------

const isOpen = ref(false);
const choices = useTemplateRef<InstanceType<typeof Menu>>("choices");

// ----------[ Methods ]----------

function openChoices(event: Event): void {
    const parent = event.currentTarget as HTMLElement;
    const box = parent.getBoundingClientRect();

    isOpen.value = true;
    choices.value?.openAtPoint(box.right, box.top, parent);
}

function closeChoices(): void {
    choices.value?.close();
}
</script>

<template>
    <MenuItem
        aria-haspopup="menu"
        :aria-expanded="isOpen"
        :danger="item.dangerous"
        data-menu-submenu
        @click.stop="openChoices"
        @keydown.right.prevent="openChoices"
    >
        <template v-if="aligned || item.icon" #leading><MenuItemIcon :icon="item.icon" /></template>
        {{ item.label }}
        <template #trailing><Icon name="chevron" :size="12" /></template>
    </MenuItem>
    <Menu ref="choices" external align="left" :label="item.label" data-menu-choices @closed="isOpen = false">
        <div class="contents" @keydown.left.stop.prevent="closeChoices">
            <MenuDataItem
                v-for="child in props.item.items"
                :key="child.key"
                :item="child"
                :aligned="false"
                :drills-down="false"
                @choose="emit('choose', $event)"
            />
        </div>
    </Menu>
</template>
