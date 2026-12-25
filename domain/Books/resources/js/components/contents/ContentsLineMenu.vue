<script setup lang="ts">
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemIcon from "@components/menu/MenuItemIcon.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import { translate } from "@shared/translate";

/**
 * What can be done with a chapter or a page in the contents.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    canMoveUp: boolean;
    canMoveDown: boolean;
}>();

const emit = defineEmits<{
    rename: [];
    move: [step: -1 | 1];
    addPage: [];
    remove: [];
}>();
</script>

<template>
    <Menu :label="title" :width="172" :keeps-mounted="false" sheet-on-phone data-contents-menu>
        <template #header>
            <b class="hidden truncate px-4.5 pt-4.5 text-[15px] font-semibold max-[760px]:block">{{ title }}</b>
        </template>
        <MenuItem @click="emit('rename')">
            <template #leading><MenuItemIcon icon="pencil" /></template>
            {{ translate("books.frontend.contents.rename") }}
        </MenuItem>
        <MenuItem :disabled="!canMoveUp" @click="emit('move', -1)">
            <template #leading><MenuItemIcon icon="chevron" class="-rotate-90" /></template>
            {{ translate("books.frontend.contents.move_up") }}
        </MenuItem>
        <MenuItem :disabled="!canMoveDown" @click="emit('move', 1)">
            <template #leading><MenuItemIcon icon="chevron" class="rotate-90" /></template>
            {{ translate("books.frontend.contents.move_down") }}
        </MenuItem>
        <MenuSeparator />
        <MenuItem @click="emit('addPage')">
            <template #leading><MenuItemIcon icon="plus" /></template>
            {{ translate("books.frontend.contents.add_page") }}
        </MenuItem>
        <MenuSeparator />
        <MenuItem danger @click="emit('remove')">
            <template #leading><MenuItemIcon icon="trash" /></template>
            {{ translate("books.frontend.contents.delete") }}
        </MenuItem>
    </Menu>
</template>
