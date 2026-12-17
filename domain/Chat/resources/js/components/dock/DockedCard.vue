<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import PageActionIconButton from "@components/button/PageActionIconButton.vue";
import CollapsibleRecordCard from "@components/display/CollapsibleRecordCard.vue";
import type { DockItemData } from "@generated/types/chat";
import { useDockCardOpen } from "../../composables/useDockFolds";
import { useFloatingDockItems } from "../../composables/useFloatingDockItems";
import { translate } from "@shared/translate";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { expandable, provideMenuCapability } from "@shared/menuActions";
import { useMenuTarget } from "@shared/useContextMenu";
import { dockWindow } from "../../menuActions";
import type { WindowMenuActionData } from "@generated/types/chat";

/**
 * A card docked above the message box: its record's card, collapsed as this browser left it, with its menu and Close,
 * and Pin or Unpin, Open and Undock while it is open.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: DockItemData;
    openLabel: string;
}>();

const emit = defineEmits<{
    closed: [];
}>();

const UNDOCK_LABEL = translate("chat.frontend.dock.undock");

// ----------[ Composables ]----------

const { undock, canUndock } = useFloatingDockItems();
const isOpen = useDockCardOpen(() => props.item.key);

const cardTarget = useMenuTarget(() => ({
    key: "chat.dock-card",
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
    if (operation === "undock") undock(props.item.key);
}
</script>

<template>
    <div :data-context-menu="cardTarget.mark" data-dock-card-frame>
        <CollapsibleRecordCard v-model:open="isOpen" :card="item.card" :data-dock-key="item.key" data-docked-card>
            <template #openControls>
                <PageActionIconButton :action="item.pin" icon="pin" :pressed="item.isPinned" data-dock-pin />
                <IconButton icon="chevron" size="xs" :label="openLabel" :href="item.card.href" data-dock-open />
                <IconButton
                    icon="chevron-back"
                    size="xs"
                    :label="UNDOCK_LABEL"
                    :disabled="!canUndock()"
                    data-dock-undock
                    @click="undock(item.key)"
                />
            </template>
            <template #controls>
                <template v-if="item.isPinned && !isOpen">
                    <PageActionIconButton :action="item.pin" icon="pin" :pressed="true" data-dock-pin />
                </template>
                <ItemMenuButton :mark="cardTarget.mark" :subject="item.fromLabel" data-dock-card-menu />
                <PageActionIconButton :action="item.close" icon="close" data-dock-close @chosen="emit('closed')" />
            </template>
        </CollapsibleRecordCard>
    </div>
</template>
