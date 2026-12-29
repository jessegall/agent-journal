<script setup lang="ts">
import { computed, ref, watch } from "vue";
import SliderTrack from "@components/form/SliderTrack.vue";

/**
 * A track with a dot for each step, filled up to the chosen one, with the word of that step above it. A drag shows the
 * step it passes, and chooses the one it is released on.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    steps: { key: string; label: string }[];
    disabled?: boolean;
}>();

const chosen = defineModel<string>({ required: true });

// ----------[ State ]----------

const dragged = ref<number | null>(null);

// ----------[ Computed ]----------

const stops = computed(() => props.steps.map((_, index) => index));
const chosenIndex = computed(() => props.steps.findIndex((step) => step.key === chosen.value));

const position = computed({
    get: () => dragged.value ?? Math.max(0, chosenIndex.value),
    set: (index: number) => {
        dragged.value = index;
    },
});

const word = computed(() => props.steps[position.value]?.label ?? "");

// ----------[ Watchers ]----------

watch(chosen, endDrag);

// ----------[ Methods ]----------

function endDrag(): void {
    dragged.value = null;
}

function release(): void {
    const step = props.steps[position.value];

    if (step) chosen.value = step.key;

    endDrag();
}
</script>

<template>
    <div class="px-2 py-1.5" :class="{ 'opacity-45': disabled }" data-effort-track>
        <div class="flex items-center justify-between text-field">
            <span class="text-text-3">{{ label }}</span>
            <span class="text-text">{{ word }}</span>
        </div>
        <SliderTrack
            v-model="position"
            :label="label"
            :value-text="word"
            :stops="stops"
            :disabled="disabled"
            @release="release"
        />
    </div>
</template>
