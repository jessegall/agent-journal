<script setup lang="ts">
import { computed } from "vue";
import Tooltip from "@components/display/Tooltip.vue";
import Icon from "@components/icon/Icon.vue";
import { CORNER_MARKS } from "@components/icon/cornerMarks";
import IconCornerMark from "@components/icon/IconCornerMark.vue";
import type { RecordCardData } from "@generated/types/chat";

/**
 * The icon on the line of a card, with its record's state as the mark on its corner and in words on hover and focus. A
 * card that stands in the chat itself has a mark in every state.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: RecordCardData;
}>();

// ----------[ Computed ]----------

const mark = computed(() => {
    const known = props.card.iconStatus ? CORNER_MARKS[props.card.iconStatus] : undefined;

    return known ?? (props.card.standsInChat ? "resting" : undefined);
});
</script>

<template>
    <Tooltip :text="card.badge.label">
        <span
            class="relative size-4 shrink-0 text-text-3 [--icon-ground:var(--card-ground,var(--bg-2))]"
            data-record-card-icon
        >
            <Icon :name="card.icon" :size="16" />
            <template v-if="mark">
                <IconCornerMark :mark="mark" :label="card.badge.label" />
            </template>
        </span>
    </Tooltip>
</template>
