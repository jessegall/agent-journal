<script setup lang="ts">
/**
 * The number a tab shows beside its label, in a round badge; the alert look is a red badge for what waits unread.
 */
withDefaults(defineProps<{ count: number; hideZero?: boolean; alert?: boolean }>(), { alert: false });
</script>

<template>
    <template v-if="count > 0 || !hideZero">
        <span
            class="inline-grid min-h-4 min-w-4 place-items-center rounded-full px-1 text-badge tabular-nums"
            :class="alert ? 'bg-danger font-semibold text-on-danger' : 'bg-hover'"
            :data-tab-count="alert ? 'alert' : 'quiet'"
            >{{ count }}</span
        >
    </template>
</template>
