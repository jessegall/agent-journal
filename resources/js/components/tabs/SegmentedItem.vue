<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import { computed, inject } from "vue";
import { segmentedKey } from "@components/display/segmented";

/**
 * One choice of a SegmentedControl: a radio with --text-small in --text-3, padding 2 10 and radius --radius-seg;
 * the chosen one is --sel and --text. Only the chosen item is a tab stop; the ring sits inside (offset -2).
 */

// ----------[ Setup ]----------

const props = defineProps<{
    value: string;
    bare?: boolean;
    disabled?: boolean;
}>();

// ----------[ Composables ]----------

const group = inject(segmentedKey);

// ----------[ Computed ]----------

const isSelected = computed(() => group?.chosen.value === props.value);

const segmentClasses = computed(() => [
    "rounded-seg px-2.5 py-0.5 text-small whitespace-nowrap transition-colors duration-(--duration-hover) focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus",
    isSelected.value ? "bg-sel text-text" : "text-text-3 hover:text-text-2",
]);
</script>

<template>
    <BaseButton
        role="radio"
        :aria-checked="isSelected"
        :tabindex="isSelected ? 0 : -1"
        :data-segment="props.value"
        :disabled="disabled"
        :class="bare ? undefined : segmentClasses"
        @click="group?.choose(props.value)"
    >
        <slot />
    </BaseButton>
</template>
