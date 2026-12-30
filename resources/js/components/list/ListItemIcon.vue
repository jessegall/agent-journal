<script setup lang="ts">
import { computed } from "vue";
import Icon, { type ShownIconName } from "@components/icon/Icon.vue";
import { CORNER_MARKS, type CornerMark } from "@components/icon/cornerMarks";
import IconCornerMark from "@components/icon/IconCornerMark.vue";
import SiteIcon from "@components/icon/SiteIcon.vue";
import type { IconStatus } from "@/generated/types/core";

/**
 * The icon a list item or a card leads with, in its square tile, or the image of its service: its form shows the record's
 * state, and a mark on the corner says that somebody is needed or that it failed; small on a card's line, and bare
 * without the tile.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    name?: ShownIconName;
    image?: string | null;
    state?: IconStatus | null;
    stateLabel?: string;
    tone?: "danger";
    size?: "bare" | "sm" | "lg";
}>();

const SHAPES = {
    bare: "size-3.5 bg-transparent!",
    sm: "size-[22px] rounded-md",
    md: "size-8 rounded-field border",
    lg: "size-9 rounded-field border",
};

const ICON_SIZES = { bare: 14, sm: 13, md: 16, lg: 18 };
const SHOWN_MARKS: CornerMark[] = ["waiting", "failed"];

// ----------[ Computed ]----------

const mark = computed(() => (props.state ? CORNER_MARKS[props.state] : undefined));
</script>

<template>
    <span
        class="picture-tile relative grid shrink-0 place-items-center"
        :class="[
            tone === 'danger' ? 'border-danger-line bg-danger-soft text-danger' : 'border-line bg-chip text-text-2',
            SHAPES[size ?? 'md'],
        ]"
    >
        <slot>
            <template v-if="image"><SiteIcon :address="image" :size="ICON_SIZES[size ?? 'md']" /></template>
            <template v-else-if="name">
                <Icon :name="name" :size="ICON_SIZES[size ?? 'md']" :state="state" />
            </template>
        </slot>
        <template v-if="mark && SHOWN_MARKS.includes(mark)">
            <IconCornerMark :mark="mark" :label="stateLabel" />
        </template>
    </span>
</template>
