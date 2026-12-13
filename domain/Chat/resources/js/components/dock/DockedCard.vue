<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import PageActionIconButton from "@components/button/PageActionIconButton.vue";
import RecordCard from "@components/display/RecordCard.vue";
import type { DockItemData } from "@generated/types/chat";
import { useFloatingDockItems } from "../../composables/useFloatingDockItems";
import { translate } from "@shared/translate";
import { ref } from "vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { expandable, provideMenuCapability } from "@shared/menuActions";
import { useMenuTarget } from "@shared/useContextMenu";
import { dockWindow } from "../../menuActions";
import type { WindowMenuActionData } from "@generated/types/chat";

/**
 * A card docked above the message box: its record's card with Pin or Unpin, Open and Close.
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

// ----------[ State ]----------

const isFolded = ref(false);

// ----------[ Composables ]----------

const { undock, canUndock } = useFloatingDockItems();

const cardTarget = useMenuTarget(() => ({
    key: "chat.dock-card",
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
    if (operation === "undock") undock(props.item.key);
}
</script>

<template>
    <div :data-context-menu="cardTarget.mark" data-dock-card-frame>
        <RecordCard :card="item.card" :is-folded="isFolded" :data-dock-key="item.key" data-docked-card>
            <template #controls>
                <ItemMenuButton :mark="cardTarget.mark" :subject="item.fromLabel" data-dock-card-menu />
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
                <PageActionIconButton :action="item.close" icon="close" data-dock-close @chosen="emit('closed')" />
            </template>
        </RecordCard>
    </div>
</template>
