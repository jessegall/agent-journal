<script setup lang="ts">
import { ref } from "vue";
import ComposerButton from "@components/button/ComposerButton.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuPanel from "@components/menu/MenuPanel.vue";
import Popover from "@components/menu/Popover.vue";
import type { AutomationStartPlaceData } from "@generated/types/automation";
import { translate } from "@shared/translate";

/**
 * The chat a new automation will stand in, with the mark of its agent, chosen from the ones opened last.
 */

// ----------[ Setup ]----------

defineProps<{
    places: AutomationStartPlaceData[];
    chosen: AutomationStartPlaceData;
}>();

const emit = defineEmits<{
    choose: [place: string];
}>();

const WIDTH = 240;

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Methods ]----------

function choose(place: string): void {
    isOpen.value = false;
    emit("choose", place);
}
</script>

<template>
    <Popover v-model:open="isOpen" :label="translate('automation.frontend.draft.chat')" :width="WIDTH" sheet-on-phone>
        <template #trigger="{ open, toggle, panelId }">
            <ComposerButton :label="chosen.label" :expanded="open" :panel-id="panelId" data-start-chat @click="toggle">
                <template #leading><DriverIcon :mark="chosen.mark" :size="14" /></template>
            </ComposerButton>
        </template>
        <MenuPanel :label="translate('automation.frontend.draft.chat')">
            <template v-for="one in places" :key="one.place">
                <MenuItem radio :checked="one.place === chosen.place" @click="choose(one.place)">
                    <template #leading><DriverIcon :mark="one.mark" :size="14" /></template>
                    {{ one.label }}
                </MenuItem>
            </template>
        </MenuPanel>
    </Popover>
</template>
