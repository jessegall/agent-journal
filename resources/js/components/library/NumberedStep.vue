<script setup lang="ts">
/**
 * One step of a StepList: its number in grey, then what the step holds.
 */
defineProps<{ number: number }>();
</script>

<template>
    <li class="flex gap-3 py-2">
        <span class="text-text-3">{{ number }}</span>
        <slot />
    </li>
</template>
