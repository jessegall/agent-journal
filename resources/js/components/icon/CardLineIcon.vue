<script setup lang="ts">
import { computed } from "vue";
import Tooltip from "@components/display/Tooltip.vue";
import Icon from "@components/icon/Icon.vue";
import { CORNER_MARKS } from "@components/icon/cornerMarks";
import IconCornerMark from "@components/icon/IconCornerMark.vue";
import type { Icon as IconName, IconStatus } from "@/generated/types/core";

/**
 * The icon on the line of a card, with its record's state as the mark on its corner and in words on hover and focus. One
 * that is always marked has a mark in every state.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    icon: IconName;
    status?: IconStatus | null;
    label: string;
    isAlwaysMarked?: boolean;
}>();

// ----------[ Computed ]----------

const mark = computed(() => {
    const known = props.status ? CORNER_MARKS[props.status] : undefined;

    return known ?? (props.isAlwaysMarked ? "resting" : undefined);
});
</script>

<template>
    <Tooltip :text="label">
        <span
            class="relative size-4 shrink-0 text-text-3 [--icon-ground:var(--card-ground,var(--bg-2))]"
            data-record-card-icon
        >
            <Icon :name="icon" :size="16" />
            <template v-if="mark">
                <IconCornerMark :mark="mark" :label="label" />
            </template>
        </span>
    </Tooltip>
</template>
