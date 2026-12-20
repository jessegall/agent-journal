<script setup lang="ts">
import { computed } from "vue";

/**
 * A track with a dot for each step, filled up to the chosen one, with the word of that step above it. It is a range
 * input under the drawing, so a drag, the arrows, Home and End all choose.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    steps: { key: string; label: string }[];
    disabled?: boolean;
}>();

const chosen = defineModel<string>({ required: true });

// ----------[ Computed ]----------

const last = computed(() => Math.max(props.steps.length - 1, 1));

const position = computed(() =>
    Math.max(
        0,
        props.steps.findIndex((step) => step.key === chosen.value),
    ),
);

const word = computed(() => props.steps[position.value]?.label ?? "");
const filled = computed(() => positionOf(position.value));

// ----------[ Methods ]----------

function positionOf(index: number): string {
    return `${(index / last.value) * 100}%`;
}

function choose(event: Event): void {
    const step = props.steps[Number((event.target as HTMLInputElement).value)];

    if (step) chosen.value = step.key;
}
</script>

<template>
    <div class="px-2 py-1.5" :class="{ 'opacity-45': disabled }" data-effort-track>
        <div class="flex items-center justify-between text-field">
            <span class="text-text-3">{{ label }}</span>
            <span class="text-text">{{ word }}</span>
        </div>
        <div class="relative mx-2 mt-1 h-6 pointer-coarse:h-11">
            <div class="absolute inset-x-0 top-1/2 h-1 -translate-y-1/2 rounded-full bg-line" />
            <div
                class="absolute top-1/2 left-0 h-1 -translate-y-1/2 rounded-full bg-text-3"
                :style="{ width: filled }"
            />
            <template v-for="(step, index) in steps" :key="step.key">
                <span
                    class="absolute top-1/2 size-1.5 -translate-1/2 rounded-full"
                    :class="index <= position ? 'bg-text-2' : 'bg-border-3'"
                    :style="{ left: positionOf(index) }"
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
                :aria-valuetext="word"
                class="peer absolute -inset-x-2 inset-y-0 m-0 cursor-pointer opacity-0"
                @input="choose"
                @keydown.stop
            />
            <span
                class="pointer-events-none absolute top-1/2 size-3.5 -translate-1/2 rounded-full bg-text transition-[left] duration-(--duration-hover) peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-focus motion-reduce:transition-none"
                :style="{ left: filled }"
            />
        </div>
    </div>
</template>
