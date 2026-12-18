<script setup lang="ts">
import MenuItem from "@components/menu/MenuItem.vue";
import ViewMenu from "@components/menu/ViewMenu.vue";
import type { ViewOption } from "@shared/useViewOption";
import type { PagePanelData } from "@generated/types/core";

/**
 * The menu of the panel beside a page: the view options of its open tab, and Close when the panel can be closed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: PagePanelData;
    options: ViewOption[];
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ Methods ]----------

function choose(index: number, choice: string): void {
    props.options[index]?.choose(choice);
}
</script>

<template>
    <ViewMenu icon="dots-vertical" :label="panel.label" :options="options" data-panel-menu @choose="choose">
        <template v-if="panel.closeHref">
            <MenuItem data-panel-close @click="emit('close')">{{ panel.closeLabel }}</MenuItem>
        </template>
    </ViewMenu>
</template>
