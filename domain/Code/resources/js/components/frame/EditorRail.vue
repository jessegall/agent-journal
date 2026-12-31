<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";
import { isPanelShown, type EditorLayout, type PlaceName } from "../../editorLayout";
import type { EditorPanel } from "./editorPanel";

/**
 * The narrow bar with an icon for each panel, in the order of the places: left on top, then right, and bottom at the
 * foot. A press opens the panel and the next one folds it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: EditorLayout;
    panels: EditorPanel[];
}>();

const emit = defineEmits<{
    press: [panel: string];
}>();

const GROUPS: PlaceName[] = ["left", "right", "bottom"];

// ----------[ Computed ]----------

const groups = computed(() =>
    GROUPS.map((place) => ({
        place,
        panels: props.layout[place].panels.flatMap((key) => props.panels.filter((panel) => panel.key === key)),
    })).filter(({ panels }) => panels.length > 0),
);
</script>

<template>
    <nav
        class="flex w-11 flex-none flex-col items-center gap-2 border-r border-line bg-bg-2 py-2"
        :aria-label="translate('code.frontend.panels.label')"
        data-editor-rail
    >
        <template v-for="(group, index) in groups" :key="group.place">
            <div
                class="flex flex-col items-center gap-1"
                :class="{
                    'mt-auto': group.place === 'bottom',
                    'border-t border-line pt-2': index > 0 && group.place !== 'bottom',
                }"
            >
                <template v-for="panel in group.panels" :key="panel.key">
                    <IconButton
                        :icon="panel.icon"
                        size="lg"
                        :label="panel.label"
                        :pressed="isPanelShown(layout, panel.key)"
                        :data-editor-panel="panel.key"
                        @click="emit('press', panel.key)"
                    />
                </template>
            </div>
        </template>
    </nav>
</template>
