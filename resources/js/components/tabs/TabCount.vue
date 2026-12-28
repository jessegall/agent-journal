<script setup lang="ts">
/**
 * The number a tab or a row of the sidebar shows beside its label, in a quiet round badge.
 */

// ----------[ Setup ]----------

defineProps<{
    count: number;
}>();
</script>

<template>
    <span
        class="inline-grid min-h-4 min-w-4 place-items-center rounded-full bg-hover px-1 text-badge tabular-nums"
        data-tab-count
    >
        {{ count }}
    </span>
</template>
