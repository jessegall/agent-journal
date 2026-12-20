<script setup lang="ts">
import Tooltip from "@components/display/Tooltip.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import type { RecordCardData } from "@generated/types/chat";

/**
 * A card's icon in its small tile, with its record's state as the mark on its corner and the state's words on hover and
 * focus.
 */

// ----------[ Setup ]----------

defineProps<{
    card: RecordCardData;
}>();
</script>

<template>
    <Tooltip :text="card.badge.label">
        <ListItemIcon
            :name="card.icon"
            :state="card.iconStatus"
            :state-label="card.badge.label"
            size="sm"
            data-record-card-icon
        />
    </Tooltip>
</template>
