<script setup lang="ts">
/**
 * Content that fades into the next one on the same spot: both lie in one cell, so neither moves the other.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        swapKey: string;
        delay?: number;
    }>(),
    {
        delay: 0,
    },
);
</script>

<template>
    <div class="grid *:col-start-1 *:row-start-1 *:min-w-0" :style="{ '--fade-delay': `${delay}ms` }">
        <Transition
            enter-active-class="transition-opacity delay-(--fade-delay) duration-(--duration-hover) motion-reduce:transition-none"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity delay-(--fade-delay) duration-(--duration-hover) motion-reduce:transition-none"
            leave-to-class="opacity-0"
        >
            <div :key="swapKey"><slot /></div>
        </Transition>
    </div>
</template>
