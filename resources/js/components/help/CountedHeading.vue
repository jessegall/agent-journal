<script setup lang="ts">
/**
 * The heading of a list in the help, with how much the list holds.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    count: number;
}>();
</script>

<template>
    <h2 class="m-0 flex items-center gap-1.5 text-text">
        {{ title }}
        <span class="text-body font-normal text-text-3 tabular-nums">{{ count }}</span>
    </h2>
</template>
