<script setup lang="ts">
import { ref, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import RecordCard from "@components/display/RecordCard.vue";
import Select from "@components/form/Select.vue";
import FloatingWindow from "@components/layout/FloatingWindow.vue";
import type { WindowPosition } from "@components/layout/FloatingWindow.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { expandable, provideMenuCapability } from "@shared/menuActions";
import { useMenuTarget } from "@shared/useContextMenu";
import { translate } from "@shared/translate";
import { dockWindow } from "../../menuActions";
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

const isFolded = ref(false);
const window = useTemplateRef<InstanceType<typeof FloatingWindow>>("window");

// ----------[ Composables ]----------

const windowTarget = useMenuTarget(() => ({
    key: "chat.floating-card",
    subject: props.item.key,
    capabilities: [
        provideMenuCapability(dockWindow, { apply }),
        provideMenuCapability(expandable, {
            isExpanded: !isFolded.value,
            toggle: () => (isFolded.value = !isFolded.value),
        }),
    ],
}));

// ----------[ Methods ]----------

function apply(operation: WindowMenuActionData["operation"]): void {
    if (operation === "fold") isFolded.value = true;
    if (operation === "expand") isFolded.value = false;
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
        <RecordCard :card="item.card" :is-folded="isFolded" />
    </FloatingWindow>
</template>
