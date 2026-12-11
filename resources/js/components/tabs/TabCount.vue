<script setup lang="ts">
defineProps<{ count: number; hideZero?: boolean }>();
</script>

<template>
    <template v-if="count > 0 || !hideZero">
        <span
            class="inline-grid min-h-4 min-w-4 place-items-center rounded-full bg-hover px-1 text-badge tabular-nums"
            >{{ count }}</span
        >
    </template>
</template>
