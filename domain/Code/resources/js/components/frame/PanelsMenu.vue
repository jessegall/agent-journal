<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import { translate } from "@shared/translate";
import { isPanelShown, type EditorLayout } from "../../editorLayout";
import type { EditorPanel } from "./editorPanel";

/**
 * The menu that shows or folds each panel, and puts them all back where they started.
 */

// ----------[ Setup ]----------

defineProps<{
    layout: EditorLayout;
    panels: EditorPanel[];
}>();

const emit = defineEmits<{
    press: [panel: string];
    reset: [];
}>();
</script>

<template>
    <Menu :label="translate('code.frontend.panels.label')">
        <template #trigger><Icon name="columns" :size="16" /></template>
        <template v-for="panel in panels" :key="panel.key">
            <MenuItem :checked="isPanelShown(layout, panel.key)" @click="emit('press', panel.key)">
                {{ panel.label }}
            </MenuItem>
        </template>
        <MenuSeparator />
        <MenuItem @click="emit('reset')">{{ translate("code.frontend.panels.reset") }}</MenuItem>
    </Menu>
</template>
