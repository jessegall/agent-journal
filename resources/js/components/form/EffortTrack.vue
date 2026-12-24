<script setup lang="ts">
import { computed } from "vue";
import SliderTrack from "@components/form/SliderTrack.vue";

/**
 * A track with a dot for each step, filled up to the chosen one, with the word of that step above it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    steps: { key: string; label: string }[];
    disabled?: boolean;
}>();

const chosen = defineModel<string>({ required: true });

// ----------[ Computed ]----------

const stops = computed(() => props.steps.map((_, index) => index));

const position = computed({
    get: () =>
        Math.max(
            0,
            props.steps.findIndex((step) => step.key === chosen.value),
        ),
    set: (index: number) => {
        const step = props.steps[index];

        if (step) chosen.value = step.key;
    },
});

const word = computed(() => props.steps[position.value]?.label ?? "");
</script>

<template>
    <div class="px-2 py-1.5" :class="{ 'opacity-45': disabled }" data-effort-track>
        <div class="flex items-center justify-between text-field">
            <span class="text-text-3">{{ label }}</span>
            <span class="text-text">{{ word }}</span>
        </div>
        <SliderTrack v-model="position" :label="label" :value-text="word" :stops="stops" :disabled="disabled" />
    </div>
</template>
