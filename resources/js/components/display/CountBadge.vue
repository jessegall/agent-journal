<script setup lang="ts">
import { computed } from "vue";

/**
 * A small count pinned to the corner of the control it sits in, for a slot of that control: nothing at zero, and the
 * count capped as `99+` from a hundred. It is hidden from assistive technology; the control's own label says the count.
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
            class="pointer-events-none absolute -top-1 -right-1 min-w-4 rounded-badge border border-border-3 bg-bg px-1 text-center text-meta leading-4 font-semibold text-text"
            aria-hidden="true"
        >
            {{ text }}
        </span>
    </template>
</template>
