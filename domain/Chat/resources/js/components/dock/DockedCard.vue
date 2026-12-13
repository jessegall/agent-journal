<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import PageActionIconButton from "@components/button/PageActionIconButton.vue";
import RecordCard from "@components/display/RecordCard.vue";
import type { DockItemData } from "@generated/types/chat";
import { useFloatingDockItems } from "../../composables/useFloatingDockItems";
import { translate } from "@shared/translate";

/**
 * A card docked above the message box: its record's card with Pin or Unpin, Open and Close.
 */

// ----------[ Setup ]----------

defineProps<{
    item: DockItemData;
    openLabel: string;
}>();

defineEmits<{
    closed: [];
}>();

const UNDOCK_LABEL = translate("chat.frontend.dock.undock");

// ----------[ Composables ]----------

const { undock, canUndock } = useFloatingDockItems();
</script>

<template>
    <RecordCard :card="item.card" :data-dock-key="item.key" data-docked-card>
        <template #controls>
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
            <PageActionIconButton :action="item.close" icon="close" data-dock-close @chosen="$emit('closed')" />
        </template>
    </RecordCard>
</template>
