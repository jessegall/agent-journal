<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import Tab from "@components/tabs/Tab.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { translate } from "@shared/translate";
import type { PanelPlace, PlaceName } from "../../editorLayout";
import type { EditorPanel } from "./editorPanel";
import { PLACE_LABELS } from "./placeLabels";

/**
 * One place of the editor with the panel in front of it, and the others as tabs. Its menu and Fold come under the
 * pointer, or with the focus.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    place: PlaceName;
    content: PanelPlace;
    panels: EditorPanel[];
}>();

defineSlots<{
    default?: (props: { panel: string }) => unknown;
    head?: (props: { panel: string }) => unknown;
}>();

const emit = defineEmits<{
    choose: [panel: string];
    move: [panel: string, to: PlaceName];
    fold: [];
    reset: [];
}>();

// ----------[ Computed ]----------

const shown = computed(() => props.content.panels.flatMap((key) => props.panels.filter((panel) => panel.key === key)));
const front = computed(() => props.panels.find(({ key }) => key === props.content.front));
const otherPlaces = computed(() => PLACE_LABELS.filter(({ place }) => place !== props.place));
</script>

<template>
    <section
        v-if="front"
        class="group/place flex h-full min-h-0 min-w-0 flex-col bg-bg"
        :aria-label="front.label"
        :data-editor-place="place"
    >
        <header class="flex h-9 flex-none items-center gap-1 pr-1.5 pl-3">
            <template v-if="shown.length === 1 && front.hasHead">
                <slot name="head" :panel="front.key" />
            </template>
            <template v-else-if="shown.length === 1">
                <h2 class="m-0 min-w-0 truncate text-field font-medium">{{ front.label }}</h2>
            </template>
            <template v-else>
                <Tabs
                    variant="bare"
                    class="-ml-2 min-w-0"
                    :model-value="front.key"
                    :has-panels="false"
                    :label="translate('code.frontend.panels.label')"
                    @update:model-value="emit('choose', $event)"
                >
                    <template #tabs>
                        <template v-for="panel in shown" :key="panel.key">
                            <Tab bare pill :value="panel.key" :label="panel.label" />
                        </template>
                    </template>
                </Tabs>
                <template v-if="front.hasHead"><slot name="head" :panel="front.key" /></template>
            </template>
            <span class="flex-1" />
            <div
                class="flex items-center opacity-0 group-focus-within/place:opacity-100 group-hover/place:opacity-100 has-aria-expanded:opacity-100 pointer-coarse:opacity-100"
            >
                <Menu :label="translate('code.frontend.panels.actions', { panel: front.label })">
                    <template v-for="other in otherPlaces" :key="other.place">
                        <MenuItem @click="emit('move', front.key, other.place)">
                            {{ translate("code.frontend.panels.move", { place: other.label }) }}
                        </MenuItem>
                    </template>
                    <MenuSeparator />
                    <MenuItem @click="emit('fold')">{{ translate("code.frontend.panels.fold") }}</MenuItem>
                    <MenuItem @click="emit('reset')">{{ translate("code.frontend.panels.reset") }}</MenuItem>
                </Menu>
                <IconButton
                    icon="minimize"
                    :label="translate('code.frontend.panels.fold')"
                    data-editor-fold
                    @click="emit('fold')"
                />
            </div>
        </header>
        <div class="min-h-0 flex-1"><slot :panel="front.key" /></div>
    </section>
</template>
