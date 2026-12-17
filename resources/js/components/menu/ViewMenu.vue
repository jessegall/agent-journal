<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import { translate } from "@shared/translate";

/**
 * A menu of view options behind an icon: each group a setting with its choices, the chosen one ticked, and below them
 * the menu's own items.
 */

// ----------[ Types ]----------

export type ViewMenuOption = { label: string; choices: readonly { key: string; label: string }[]; chosen: string };

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        options: ViewMenuOption[];
        label?: string;
        icon?: IconName;
    }>(),
    {
        label: translate("core.frontend.menu.view.view_options"),
        icon: "layout",
    },
);

const emit = defineEmits<{
    choose: [index: number, choice: string];
}>();
</script>

<template>
    <Menu :label="label" data-view-menu>
        <template #trigger><Icon :name="icon" :size="14" /></template>
        <template v-for="(option, index) in options" :key="option.label">
            <template v-if="index > 0">
                <MenuSeparator />
            </template>
            <MenuGroup :label="option.label">
                <template v-for="choice in option.choices" :key="choice.key">
                    <MenuItem radio :checked="option.chosen === choice.key" @click="emit('choose', index, choice.key)">
                        {{ choice.label }}
                    </MenuItem>
                </template>
            </MenuGroup>
        </template>
        <template v-if="$slots.default">
            <template v-if="options.length > 0">
                <MenuSeparator />
            </template>
            <slot />
        </template>
    </Menu>
</template>
