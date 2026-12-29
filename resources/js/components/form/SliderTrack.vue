<script setup lang="ts">
import { computed } from "vue";

/**
 * The track of a slider: a dot for each stop, filled up to the chosen one, on a scale that may be wider than what can be
 * chosen. It is a range input under the drawing, so a drag, the arrows, Home and End all choose. A mark shows a stop to
 * go back to, and past the warning point the fill turns yellow. The choice follows the drag, and its end is a release.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label: string;
        valueText: string;
        stops: number[];
        scale?: [least: number, most: number] | null;
        mark?: number | null;
        warnFrom?: number | null;
        disabled?: boolean;
    }>(),
    {
        scale: null,
        mark: null,
        warnFrom: null,
        disabled: false,
    },
);

const emit = defineEmits<{
    release: [];
}>();

const chosen = defineModel<number>({ required: true });

// ----------[ Computed ]----------

const least = computed(() => props.stops[0] ?? 0);
const most = computed(() => props.stops[props.stops.length - 1] ?? 0);
const span = computed(() => props.scale ?? [least.value, most.value]);
const last = computed(() => Math.max(props.stops.length - 1, 1));

const position = computed(() => {
    const passed = props.stops.findLastIndex((stop) => stop <= chosen.value);

    return Math.max(0, passed);
});

const filled = computed(() => placeOf(chosen.value));
const over = computed(() => (props.warnFrom === null || chosen.value <= props.warnFrom ? null : props.warnFrom));

const inputPlace = computed(() => {
    const start = shareOf(least.value);
    const end = shareOf(most.value);

    return { left: `calc(${start}% - 8px)`, width: `calc(${end - start}% + 16px)` };
});

// ----------[ Methods ]----------

function shareOf(value: number): number {
    const [from, to] = span.value;

    return to === from ? 0 : Math.min(100, Math.max(0, ((value - from) / (to - from)) * 100));
}

function placeOf(value: number): string {
    return `${shareOf(value)}%`;
}

function choose(event: Event): void {
    const stop = props.stops[Number((event.target as HTMLInputElement).value)];

    if (stop !== undefined) chosen.value = stop;
}
</script>

<template>
    <div class="relative mx-2 mt-1 h-6 pointer-coarse:h-11" data-slider-track>
        <div class="absolute inset-x-0 top-1/2 h-1 -translate-y-1/2 rounded-full bg-line" />
        <div class="absolute top-1/2 left-0 h-1 -translate-y-1/2 rounded-full bg-text-3" :style="{ width: filled }" />
        <template v-if="over !== null">
            <div
                class="absolute top-1/2 h-1 -translate-y-1/2 rounded-full bg-tone-warn"
                :style="{ left: placeOf(over), width: `${shareOf(chosen) - shareOf(over)}%` }"
                data-slider-over
            />
        </template>
        <template v-for="stop in stops" :key="stop">
            <span
                class="absolute top-1/2 size-1.5 -translate-1/2 rounded-full"
                :class="stop <= chosen ? 'bg-text-2' : 'bg-border-3'"
                :style="{ left: placeOf(stop) }"
            />
        </template>
        <template v-if="mark !== null">
            <span
                class="absolute top-1/2 h-3.5 w-0.5 -translate-1/2 rounded-full bg-text-2 ring-2 ring-bg"
                :style="{ left: placeOf(mark) }"
                data-slider-mark
            />
        </template>
        <input
            type="range"
            min="0"
            :max="last"
            step="1"
            :value="position"
            :disabled="disabled"
            :aria-label="label"
            :aria-valuetext="valueText"
            class="peer absolute inset-y-0 m-0 cursor-pointer opacity-0"
            :style="inputPlace"
            @input="choose"
            @change="emit('release')"
            @keydown.stop
        />
        <span
            class="pointer-events-none absolute top-1/2 size-3.5 -translate-1/2 rounded-full bg-text transition-[left] duration-(--duration-hover) peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-focus motion-reduce:transition-none"
            :style="{ left: filled }"
        />
    </div>
</template>
