<script setup lang="ts">
import { computed } from "vue";
import Spinner from "@components/feedback/Spinner.vue";
import { SHAPES, STATE_SHAPES, STRIKE, type IconName as ShapeName } from "@components/icon/iconShapes";
import type { IconStatus } from "@/generated/types/core";

/**
 * One of the journal's icons, which shows its record's state by its form; a spinner stands in its place while the
 * record is loading.
 */

// ----------[ Types ]----------

export type IconName = ShapeName;
export type IconSize = "sm" | "md" | "lg" | number;

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        name: IconName;
        size?: IconSize;
        bold?: boolean;
        state?: IconStatus | null;
    }>(),
    {
        size: "lg",
        bold: false,
        state: null,
    },
);

const COLOURS: Record<IconStatus, string> = {
    open: "",
    waiting: "",
    resting: "",
    failed: "",
    loading: "",
    working: "text-tone-work",
    testing: "text-tone-work",
    checking: "text-tone-work",
    done: "text-text-3",
    cancelled: "text-text-4",
    faint: "text-text-4 opacity-65",
};

const FILLS: Partial<Record<IconStatus, string>> = {
    working: "fill-current [fill-opacity:.25]",
    done: "fill-current",
};

// ----------[ Computed ]----------

const side = computed(() => (typeof props.size === "number" ? `${props.size}px` : `var(--icon-${props.size})`));
const stateShape = computed(() => (props.state ? STATE_SHAPES[props.name]?.[props.state] : undefined));

const shape = computed(() => {
    if (stateShape.value) return stateShape.value;

    return props.state === "cancelled" ? SHAPES[props.name] + STRIKE : SHAPES[props.name];
});

const look = computed(() => {
    if (!props.state) return undefined;

    return stateShape.value ? COLOURS[props.state] : [COLOURS[props.state], FILLS[props.state]];
});
</script>

<template>
    <template v-if="state === 'loading'">
        <Spinner />
    </template>
    <template v-else>
        <svg
            :style="{ width: side, height: side }"
            viewBox="0 0 16 16"
            fill="none"
            stroke="currentColor"
            :stroke-width="bold ? 2 : 1.4"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
            class="shrink-0"
            :class="look"
            :data-icon-state="state ?? undefined"
            v-html="shape"
        />
    </template>
</template>
