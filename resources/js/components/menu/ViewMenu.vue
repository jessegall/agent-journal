<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { translate } from "@shared/translate";

/**
 * A menu of view options behind an icon: each group a question with its choices, the chosen one ticked.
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
            <div class="px-2 py-1.5">
                <MenuGroup :label="option.label">
                    <template v-for="choice in option.choices" :key="choice.key">
                        <MenuItem
                            radio
                            :checked="option.chosen === choice.key"
                            @click="emit('choose', index, choice.key)"
                        >
                            {{ choice.label }}
                        </MenuItem>
                    </template>
                </MenuGroup>
            </div>
        </template>
    </Menu>
</template>
