<script setup lang="ts">
import { computed } from "vue";

/**
 * How many items wait for you, white on red: nothing at zero, and `99+` from a hundred. The label of what it stands on
 * says the count to a screen reader.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        count: number;
        max?: number;
    }>(),
    {
        max: 99,
    },
);

// ----------[ Computed ]----------

const text = computed(() => (props.count > props.max ? `${props.max}+` : String(props.count)));
</script>

<template>
    <template v-if="count > 0">
        <span
            class="inline-block h-4 min-w-4 shrink-0 rounded-full bg-danger-fill px-1 text-center text-[10px] leading-4 font-semibold text-on-danger tabular-nums"
            aria-hidden="true"
        >
            {{ text }}
        </span>
    </template>
</template>
