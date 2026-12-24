<script setup lang="ts">
import { computed } from "vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import { CORNER_MARKS } from "@components/icon/cornerMarks";
import IconCornerMark from "@components/icon/IconCornerMark.vue";
import type { IconStatus, PanelItemMarkData } from "@/generated/types/core";
import type { PanelListSize } from "@shared/usePanelListView";

/**
 * The product mark an item of a panel leads with, in a ring that stands still. The ring has the colour of the item's
 * status, and is broken for work that did not begin yet or broke off; a mark on its corner says how it ended, that it
 * needs somebody or that it waits by itself, so the status never shows by colour alone. Work under way has the ring
 * alone.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    mark: PanelItemMarkData;
    status: IconStatus | null;
    size: PanelListSize;
}>();

const SHAPES = {
    compact: {
        ring: "size-5.5 stroke-2",
        icon: 12,
        corner: "right-0.75 bottom-0.75 size-4.5",
        resting: "data-[icon-corner=resting]:scale-90",
    },
    normal: {
        ring: "size-9 stroke-[1.5]",
        icon: 18,
        corner: "right-1 bottom-1 size-6.5",
        resting: "data-[icon-corner=resting]:border-2",
    },
    large: {
        ring: "size-10 stroke-[1.5]",
        icon: 18,
        corner: "right-1 bottom-1 size-6.5",
        resting: "data-[icon-corner=resting]:border-2",
    },
} as const;

const COLOURS: Partial<Record<IconStatus, string>> = {
    open: "stroke-text-4",
    working: "stroke-tone-work",
    waiting: "stroke-tone-warn",
    testing: "stroke-tone-warn",
    resting: "stroke-text-4",
    failed: "stroke-danger",
};

// ----------[ Computed ]----------

const shape = computed(() => SHAPES[props.size]);
const colour = computed(() => (props.status && COLOURS[props.status]) ?? "stroke-border-3");
const isWorking = computed(() => props.status === "working");
const corner = computed(() => (props.status && !isWorking.value ? CORNER_MARKS[props.status] : undefined));
const isBrokenOff = computed(() => props.mark.isDashed && props.status === "failed");
</script>

<template>
    <span
        class="relative grid flex-none place-items-center text-text"
        :class="shape.ring"
        role="img"
        :aria-label="mark.driver.label"
        :data-item-mark="status ?? 'none'"
    >
        <svg class="absolute inset-0 overflow-visible" viewBox="0 0 36 36" aria-hidden="true">
            <circle
                class="fill-none transition-[stroke] duration-(--duration-view) motion-reduce:transition-none"
                :class="colour"
                cx="18"
                cy="18"
                r="16.5"
                pathLength="100"
                :stroke-dasharray="mark.isDashed ? '3 3.25' : undefined"
            />
        </svg>
        <span :class="{ 'opacity-60 grayscale': isBrokenOff }">
            <DriverIcon :mark="mark.driver" :size="shape.icon" />
        </span>
        <Transition
            enter-active-class="transition-[opacity,scale] duration-(--duration-pop) ease-journal motion-reduce:transition-none"
            enter-from-class="scale-40 opacity-0"
            leave-active-class="hidden"
        >
            <template v-if="corner">
                <span :key="corner" class="absolute" :class="shape.corner" aria-hidden="true">
                    <IconCornerMark :class="shape.resting" :mark="corner" />
                </span>
            </template>
        </Transition>
    </span>
</template>
