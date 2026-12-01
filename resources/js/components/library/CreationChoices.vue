<script setup lang="ts">
import Icon from "./Icon.vue";
import MenuGroup from "./MenuGroup.vue";
import MenuItem from "./MenuItem.vue";
import MenuItemLabel from "./MenuItemLabel.vue";
import MenuItemSub from "./MenuItemSub.vue";
import SplitButton from "./SplitButton.vue";

/**
 * The split button that makes a record two ways: written by hand, its main action, or drafted with an agent from its
 * menu.
 */
defineProps<{
    label: string;
    menuLabel: string;
    noun: string;
    plainWay: string;
    guidedWay: string;
}>();

const emit = defineEmits<{ plain: []; guided: [] }>();
</script>

<template>
    <SplitButton :label="label" icon="plus" :hint="plainWay" :noun="noun" @create="emit('plain')">
        <MenuGroup :label="menuLabel">
            <MenuItem @click="emit('plain')">
                <template #leading><Icon name="plus" :size="14" /></template>
                <MenuItemLabel>{{ plainWay }}</MenuItemLabel>
            </MenuItem>
            <MenuItem @click="emit('guided')">
                <template #leading><Icon name="speech" :size="14" /></template>
                <MenuItemLabel>{{ guidedWay }}</MenuItemLabel>
                <MenuItemSub>An agent asks a few questions, then drafts it.</MenuItemSub>
            </MenuItem>
        </MenuGroup>
    </SplitButton>
</template>
