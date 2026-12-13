<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import PageActionIconButton from "@components/button/PageActionIconButton.vue";
import RecordCard from "@components/display/RecordCard.vue";
import type { DockItemData } from "@generated/types/chat";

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
</script>

<template>
    <RecordCard :card="item.card" data-docked-card>
        <template #controls>
            <PageActionIconButton :action="item.pin" icon="pin" :pressed="item.isPinned" data-dock-pin />
            <IconButton icon="chevron" size="xs" :label="openLabel" :href="item.card.href" data-dock-open />
            <PageActionIconButton :action="item.close" icon="close" data-dock-close @chosen="$emit('closed')" />
        </template>
    </RecordCard>
</template>
