<script setup lang="ts">
/**
 * The number a tab shows beside its label, in a round badge; the alert look is a red badge for what waits unread.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        count: number;
        hideZero?: boolean;
        alert?: boolean;
    }>(),
    {
        alert: false,
    },
);
</script>

<template>
    <template v-if="count > 0 || !hideZero">
        <span
            class="inline-grid place-items-center rounded-full tabular-nums"
            :class="
                alert
                    ? 'min-h-3.5 min-w-3.5 bg-danger px-[3px] text-[10px] leading-none font-semibold text-on-danger'
                    : 'min-h-4 min-w-4 bg-hover px-1 text-badge'
            "
            :data-tab-count="alert ? 'alert' : 'quiet'"
        >
            {{ count }}
        </span>
    </template>
</template>
