<script setup lang="ts">
import { useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import CollapsibleRecordCard from "@components/display/CollapsibleRecordCard.vue";
import Select from "@components/form/Select.vue";
import FloatingWindow from "@components/layout/FloatingWindow.vue";
import type { WindowPosition } from "@components/layout/FloatingWindow.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { expandable, provideMenuCapability } from "@shared/menuActions";
import { useMenuTarget } from "@shared/useContextMenu";
import { translate } from "@shared/translate";
import { dockWindow } from "../../menuActions";
import { useDockCardOpen } from "../../composables/useDockFolds";
import type { DockItemData, WindowMenuActionData } from "@generated/types/chat";

/**
 * One docked card floating as a window: where it comes from, its menu and Dock back, and the card under them.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: DockItemData;
    position: WindowPosition;
    isAtBottom: boolean;
    switchOptions: { value: string; label: string }[];
}>();

const emit = defineEmits<{
    move: [position: WindowPosition];
    dockBack: [];
}>();

const chosenKey = defineModel<string | null>("chosenKey", { required: true });

const DOCK_BACK_LABEL = translate("chat.frontend.dock.dock_back");
const RESIZE_LABEL = translate("chat.frontend.dock.resize");

// ----------[ State ]----------

const window = useTemplateRef<InstanceType<typeof FloatingWindow>>("window");

// ----------[ Composables ]----------

const isOpen = useDockCardOpen(() => props.item.key);

const windowTarget = useMenuTarget(() => ({
    key: "chat.floating-card",
    subject: props.item.key,
    capabilities: [
        provideMenuCapability(dockWindow, { apply }),
        provideMenuCapability(expandable, {
            isExpanded: isOpen.value,
            toggle: () => (isOpen.value = !isOpen.value),
        }),
    ],
}));

// ----------[ Methods ]----------

function apply(operation: WindowMenuActionData["operation"]): void {
    if (operation === "fold") isOpen.value = false;
    if (operation === "expand") isOpen.value = true;
    if (operation === "dock-back") emit("dockBack");
    if (operation === "move" || operation === "resize") focusTitle();
}

function focusTitle(): void {
    window.value?.focusTitle();
}

// ----------[ Exports ]----------

defineExpose({
    focusTitle,
});
</script>

<template>
    <FloatingWindow
        ref="window"
        :title="item.fromLabel"
        :is-at-bottom="isAtBottom"
        :resize-label="RESIZE_LABEL"
        :position="position"
        :data-context-menu="windowTarget.mark"
        data-floating-dock-card
        @update:position="emit('move', $event)"
    >
        <template #controls>
            <template v-if="isAtBottom && switchOptions.length > 1">
                <Select v-model="chosenKey" :options="switchOptions" data-floating-switch />
            </template>
            <ItemMenuButton :mark="windowTarget.mark" :subject="item.fromLabel" />
            <IconButton
                icon="chevron-down"
                size="xs"
                :label="DOCK_BACK_LABEL"
                data-dock-back
                @click="emit('dockBack')"
            />
        </template>
        <CollapsibleRecordCard v-model:open="isOpen" :card="item.card" />
    </FloatingWindow>
</template>
